<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\PublicImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Fruit products (Phase 3): prices, units with conversion factor,
 * SKU/barcode, image, minimum stock, active/inactive.
 * Delete rule: soft delete only when no stock and no history —
 * otherwise deactivate so records stay intact.
 */
class ProductController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $products = Product::query()
            ->with('category')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(100)->withQueryString();

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.products._table', compact('products'))->render()]);
        }

        return view('admin.products.index', compact('products', 'search'));
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'unit' => 'kg', 'unit_conversion_factor' => 1]),
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image'] = PublicImage::store($request->file('image'), 'products', $data['name'], 'image');
        }
        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);
        if ($request->boolean('remove_image') && $product->image) {
            PublicImage::delete($product->image);
            $data['image'] = null;
        }
        if ($request->hasFile('image')) {
            $new = PublicImage::store($request->file('image'), 'products', $data['name'], 'image');
            PublicImage::delete($product->image);
            $data['image'] = $new;
        }
        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->is_active ? 'Product activated.' : 'Product deactivated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $hasHistory = $product->saleItems()->exists() || $product->purchaseItems()->exists()
            || $product->batches()->exists() || $product->stockMovements()->exists()
            || $product->wastages()->exists();

        if ((float) $product->current_stock > 0 || $hasHistory) {
            return back()->with('error', 'This product has stock or history. Deactivate it instead of deleting.');
        }

        PublicImage::delete($product->image);
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($product?->id)->whereNull('deleted_at')],
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('products', 'barcode')->ignore($product?->id)->whereNull('deleted_at')],
            'unit' => ['required', Rule::in(Product::UNITS)],
            'unit_conversion_factor' => ['nullable', 'numeric', 'min:0.0001', 'max:999999'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'retail_price' => ['nullable', 'numeric', 'min:0'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        unset($data['image']);
        $data['sku'] = $data['sku'] ?? null ?: null;
        $data['barcode'] = $data['barcode'] ?? null ?: null;
        $data['is_active'] = $request->boolean('is_active');
        $data['unit_conversion_factor'] = $data['unit_conversion_factor'] ?? 1;
        foreach (['purchase_price', 'selling_price', 'wholesale_price', 'retail_price', 'minimum_stock'] as $f) {
            $data[$f] = $data[$f] ?? 0;
        }

        return $data;
    }
}
