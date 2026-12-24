<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PurchaseBatch;
use App\Models\StockMovement;
use App\Models\Wastage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Single place for batch-aware stock changes (Phase 5).
 *
 * Quantities are always in the product BASE unit (kg / piece), matching
 * purchases. Stock-out consumes the oldest remaining batch first (FIFO)
 * unless a specific batch is chosen. Every allocation writes a signed
 * stock movement with the running balance, so the product ledger always
 * ends exactly at products.current_stock. Wastage cost comes from the
 * consumed batches' landed cost and is recorded once on the wastage
 * record(s); the dashboard subtracts it once from net profit.
 */
class StockService
{
    /**
     * Signed adjustment (stock in / out) or physical-count variance.
     *
     * @return array{product: Product, variance: float, cost: float}
     */
    public function adjust(int $productId, float $signedQuantity, string $type, string $reason, ?int $batchId, int $userId): array
    {
        $signedQuantity = round($signedQuantity, 3);

        return DB::transaction(function () use ($productId, $signedQuantity, $type, $reason, $batchId, $userId) {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();

            if ($signedQuantity > 0) {
                $cost = $this->stockIn($product, $signedQuantity, $type, $reason, $batchId, $userId);
            } elseif ($signedQuantity < 0) {
                $cost = $this->stockOut($product, abs($signedQuantity), $type, $reason, $batchId, $userId);
            } else {
                // Physical count matched the system: keep an audit movement.
                StockMovement::create([
                    'product_id' => $product->id,
                    'purchase_batch_id' => $batchId,
                    'type' => $type,
                    'quantity' => 0,
                    'balance_after' => $product->current_stock,
                    'unit_cost' => $this->fallbackUnitCost($product),
                    'movement_date' => now(),
                    'notes' => $reason,
                    'created_by' => $userId,
                ]);
                $cost = 0.0;
            }

            return ['product' => $product->fresh(), 'variance' => $signedQuantity, 'cost' => $cost];
        });
    }

    /** Physical counting: counted quantity (base unit) vs system stock. */
    public function count(int $productId, float $countedQuantity, string $reason, ?int $batchId, int $userId): array
    {
        $countedQuantity = round($countedQuantity, 3);
        if ($countedQuantity < 0) {
            throw ValidationException::withMessages(['counted_quantity' => 'Counted quantity cannot be negative.']);
        }

        return DB::transaction(function () use ($productId, $countedQuantity, $reason, $batchId, $userId) {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
            $variance = round($countedQuantity - (float) $product->current_stock, 3);

            // Reuse adjust() logic inline (already inside a transaction;
            // nested DB::transaction is a savepoint, locks already held).
            $result = $this->adjust($productId, $variance, 'stock_count', $reason, $batchId, $userId);
            $result['counted'] = $countedQuantity;

            return $result;
        });
    }

    /**
     * Record wastage. FIFO across batches when no batch is chosen; one
     * wastage record per consumed batch so each keeps its batch reference
     * and exact landed cost.
     *
     * @return array{product: Product, quantity: float, cost: float, records: int}
     */
    public function recordWastage(int $productId, float $quantity, string $reason, ?string $notes, string $date, ?int $batchId, int $userId): array
    {
        $quantity = round($quantity, 3);
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Wastage quantity must be greater than zero.']);
        }

        return DB::transaction(function () use ($productId, $quantity, $reason, $notes, $date, $batchId, $userId) {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
            $allocations = $this->planStockOut($product, $quantity, $batchId);

            $totalCost = 0.0;
            $records = 0;
            $balance = (float) $product->current_stock;

            foreach ($allocations as $allocation) {
                $batch = $allocation['batch'];
                $qty = $allocation['quantity'];
                $unitCost = $batch ? (float) $batch->unit_cost : $this->fallbackUnitCost($product);
                $cost = round($qty * $unitCost, 2);
                $totalCost = round($totalCost + $cost, 2);

                if ($batch) {
                    $batch->update(['quantity_remaining' => round((float) $batch->quantity_remaining - $qty, 3)]);
                }
                $balance = round($balance - $qty, 3);

                $wastage = Wastage::create([
                    'product_id' => $product->id,
                    'purchase_batch_id' => $batch?->id,
                    'quantity' => $qty,
                    'reason' => $reason,
                    'cost_amount' => $cost,
                    'wastage_date' => $date,
                    'notes' => $notes,
                    'created_by' => $userId,
                ]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'purchase_batch_id' => $batch?->id,
                    'type' => 'wastage',
                    'quantity' => -$qty,
                    'balance_after' => $balance,
                    'unit_cost' => $unitCost,
                    'reference_type' => Wastage::class,
                    'reference_id' => $wastage->id,
                    'movement_date' => now(),
                    'notes' => ucfirst($reason).($notes ? ' — '.$notes : ''),
                    'created_by' => $userId,
                ]);
                $records++;
            }

            $product->update(['current_stock' => $balance]);

            return ['product' => $product->fresh(), 'quantity' => $quantity, 'cost' => $totalCost, 'records' => $records];
        });
    }

    /**
     * Sell stock FIFO (Phase 6 POS). Caller must hold product lock inside
     * a transaction. Returns allocations with exact COGS per batch.
     *
     * @return array<int, array{batch: ?PurchaseBatch, quantity: float, unit_cost: float, cogs: float}>
     */
    public function sell(Product $product, float $quantity, int $saleId, string $invoiceNo, int $userId): array
    {
        $quantity = round($quantity, 3);
        $allocations = $this->planStockOut($product, $quantity, null, allowBeyondStock: true);
        $balance = (float) $product->current_stock;
        $result = [];

        foreach ($allocations as $allocation) {
            $batch = $allocation['batch'];
            $qty = $allocation['quantity'];
            $unitCost = $batch ? (float) $batch->unit_cost : $this->fallbackUnitCost($product);
            if ($batch) {
                $batch->update(['quantity_remaining' => round((float) $batch->quantity_remaining - $qty, 3)]);
            }
            // Dry Fruit Shop: stock entry nahi hoti, sale kabhi block nahi; balance 0 se neeche nahi.
            $balance = max(0, round($balance - $qty, 3));
            StockMovement::create([
                'product_id' => $product->id,
                'purchase_batch_id' => $batch?->id,
                'type' => 'sale',
                'quantity' => -$qty,
                'balance_after' => $balance,
                'unit_cost' => $unitCost,
                'reference_type' => \App\Models\Sale::class,
                'reference_id' => $saleId,
                'movement_date' => now(),
                'notes' => 'Sale '.$invoiceNo,
                'created_by' => $userId,
            ]);
            $result[] = ['batch' => $batch, 'quantity' => $qty, 'unit_cost' => $unitCost,
                'cogs' => round($qty * $unitCost, 2)];
        }
        $product->update(['current_stock' => $balance]);

        return $result;
    }

    /** Return sold stock to its original batch (Phase 6 sale return). */
    public function returnSaleStock(Product $product, ?PurchaseBatch $batch, float $quantity, float $unitCost, int $saleId, string $invoiceNo, int $userId): void
    {
        if ($batch) {
            $batch = PurchaseBatch::whereKey($batch->id)->lockForUpdate()->first();
            $batch?->update(['quantity_remaining' => round((float) $batch->quantity_remaining + $quantity, 3)]);
        }
        $balance = round((float) $product->current_stock + $quantity, 3);
        $product->update(['current_stock' => $balance]);
        StockMovement::create([
            'product_id' => $product->id,
            'purchase_batch_id' => $batch?->id,
            'type' => 'sale_return',
            'quantity' => $quantity,
            'balance_after' => $balance,
            'unit_cost' => $unitCost,
            'reference_type' => \App\Models\Sale::class,
            'reference_id' => $saleId,
            'movement_date' => now(),
            'notes' => 'Sale return '.$invoiceNo,
            'created_by' => $userId,
        ]);
    }

    /** Stock value at remaining FIFO batch landed cost, per product. */
    public static function stockValueFor(Product $product): float
    {
        $batchValue = (float) $product->batches()
            ->where('quantity_remaining', '>', 0)
            ->selectRaw('COALESCE(SUM(quantity_remaining * unit_cost), 0) as v')
            ->value('v');

        if ($batchValue > 0 || (float) $product->current_stock <= 0) {
            return round($batchValue, 2);
        }

        // Opening stock with no batches yet: purchase price per base unit.
        return round((float) $product->current_stock * self::basePurchaseCost($product), 2);
    }

    /** Purchase price is per selling unit; convert to per base unit. */
    public static function basePurchaseCost(Product $product): float
    {
        $factor = (float) ($product->unit_conversion_factor ?: 1);

        return $factor > 0 ? round((float) $product->purchase_price / $factor, 4) : (float) $product->purchase_price;
    }

    private function fallbackUnitCost(Product $product): float
    {
        return self::basePurchaseCost($product);
    }

    private function stockIn(Product $product, float $quantity, string $type, string $reason, ?int $batchId, int $userId): float
    {
        if ($batchId) {
            $batch = $this->lockedBatch($product, $batchId);
            $batch->update([
                'quantity_in' => round((float) $batch->quantity_in + $quantity, 3),
                'quantity_remaining' => round((float) $batch->quantity_remaining + $quantity, 3),
            ]);
            $unitCost = (float) $batch->unit_cost;
        } else {
            $unitCost = $this->fallbackUnitCost($product);
            $batch = PurchaseBatch::create([
                'product_id' => $product->id,
                'batch_no' => 'ADJ-'.now()->format('YmdHis').'-'.$product->id,
                'purchase_date' => now()->toDateString(),
                'quantity_in' => $quantity,
                'quantity_remaining' => $quantity,
                'unit_cost' => $unitCost,
            ]);
        }

        $balance = round((float) $product->current_stock + $quantity, 3);
        $product->update(['current_stock' => $balance]);

        StockMovement::create([
            'product_id' => $product->id,
            'purchase_batch_id' => $batch->id,
            'type' => $type,
            'quantity' => $quantity,
            'balance_after' => $balance,
            'unit_cost' => $unitCost,
            'movement_date' => now(),
            'notes' => $reason,
            'created_by' => $userId,
        ]);

        return round($quantity * $unitCost, 2);
    }

    private function stockOut(Product $product, float $quantity, string $type, string $reason, ?int $batchId, int $userId): float
    {
        $allocations = $this->planStockOut($product, $quantity, $batchId);
        $balance = (float) $product->current_stock;
        $totalCost = 0.0;

        foreach ($allocations as $allocation) {
            $batch = $allocation['batch'];
            $qty = $allocation['quantity'];
            $unitCost = $batch ? (float) $batch->unit_cost : $this->fallbackUnitCost($product);
            $totalCost = round($totalCost + ($qty * $unitCost), 2);

            if ($batch) {
                $batch->update(['quantity_remaining' => round((float) $batch->quantity_remaining - $qty, 3)]);
            }
            $balance = round($balance - $qty, 3);

            StockMovement::create([
                'product_id' => $product->id,
                'purchase_batch_id' => $batch?->id,
                'type' => $type,
                'quantity' => -$qty,
                'balance_after' => $balance,
                'unit_cost' => $unitCost,
                'movement_date' => now(),
                'notes' => $reason,
                'created_by' => $userId,
            ]);
        }

        $product->update(['current_stock' => $balance]);

        return $totalCost;
    }

    /**
     * FIFO allocation plan for taking stock out. Blocks beyond available
     * stock (or beyond the chosen batch). Any unbatched opening stock is
     * consumed last with a null batch.
     *
     * @return array<int, array{batch: ?PurchaseBatch, quantity: float}>
     */
    private function planStockOut(Product $product, float $quantity, ?int $batchId, bool $allowBeyondStock = false): array
    {
        $available = round((float) $product->current_stock, 3);
        if (! $allowBeyondStock && $quantity > $available + 0.0005) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$available} ".strtoupper($product->baseUnit())." of {$product->name} is in stock.",
            ]);
        }

        if ($batchId) {
            $batch = $this->lockedBatch($product, $batchId);
            if ($quantity > (float) $batch->quantity_remaining + 0.0005) {
                throw ValidationException::withMessages([
                    'quantity' => "Selected batch {$batch->batch_no} has only {$batch->quantity_remaining} "
                        .strtoupper($product->baseUnit()).' remaining.',
                ]);
            }

            return [['batch' => $batch, 'quantity' => $quantity]];
        }

        $batches = PurchaseBatch::where('product_id', $product->id)
            ->where('quantity_remaining', '>', 0)
            ->orderBy('purchase_date')->orderBy('id')
            ->lockForUpdate()->get();

        $allocations = [];
        $left = $quantity;
        foreach ($batches as $batch) {
            if ($left <= 0.0005) {
                break;
            }
            $take = round(min($left, (float) $batch->quantity_remaining), 3);
            if ($take > 0) {
                $allocations[] = ['batch' => $batch, 'quantity' => $take];
                $left = round($left - $take, 3);
            }
        }

        if ($left > 0.0005) {
            // Opening stock entered on the product before batches existed.
            $allocations[] = ['batch' => null, 'quantity' => $left];
        }

        return $allocations;
    }

    private function lockedBatch(Product $product, int $batchId): PurchaseBatch
    {
        $batch = PurchaseBatch::whereKey($batchId)
            ->where('product_id', $product->id)
            ->lockForUpdate()->first();

        if (! $batch) {
            throw ValidationException::withMessages([
                'purchase_batch_id' => 'Selected batch does not belong to this product.',
            ]);
        }

        return $batch;
    }
}
