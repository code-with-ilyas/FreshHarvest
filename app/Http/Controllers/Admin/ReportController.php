<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Customer,Expense,Payment,Product,Purchase,PurchaseBatch,Sale,SaleItem,Setting,StockMovement,Supplier,Wastage};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\Category;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reports (Phase 10): one page, date range reloads, print + CSV export. */
class ReportController extends Controller
{
    public const REPORTS = [
        'daily-sales'=>'Daily Sales','weekly-sales'=>'Weekly Sales','monthly-sales'=>'Monthly Sales','annual-sales'=>'Annual Sales',
        'purchases'=>'Purchase Report','profit-loss'=>'Profit & Loss','expenses'=>'Expense Report','wastage'=>'Wastage Report',
        'stock-valuation'=>'Stock Valuation','stock-movement'=>'Stock Movement','customer-ledger'=>'Customer Ledger Summary',
        'supplier-ledger'=>'Supplier Ledger Summary','cashbook'=>'Cashbook Summary','payments'=>'Payment History',
        'best-selling'=>'Best Selling Dry Fruits','slow-moving'=>'Slow Moving Products',
    ];
    public function index(Request $request): View
    {
        // Reports khulte hi category-wise daily sale report (main report).
        if (! $request->has('report')) {
            return $this->categoryDaily($request);
        }
        [$type,$from,$to]=$this->params($request);
        $report=$this->build($type,$from,$to);
        return view('admin.reports.index',compact('type','from','to','report')+['reports'=>self::REPORTS]);
    }
    public function print(Request $request): View
    {
        [$type,$from,$to]=$this->params($request);
        return view('admin.reports.print',[
            'title'=>self::REPORTS[$type],'from'=>$from,'to'=>$to,'report'=>$this->build($type,$from,$to),
            'shopName'=>Setting::shopName(),'logoUrl'=>Setting::logoUrl(),
        ]);
    }
    public function export(Request $request): StreamedResponse
    {
        [$type,$from,$to]=$this->params($request);
        $report=$this->build($type,$from,$to);
        return response()->streamDownload(function() use($report){
            $out=fopen('php://output','w');
            fputcsv($out,$report['columns']);
            foreach($report['rows'] as $row) fputcsv($out,$row);
            if(!empty($report['totals'])){ fputcsv($out,[]); foreach($report['totals'] as $k=>$v) fputcsv($out,[$k,$v]); }
            fclose($out);
        }, $type.'-'.$from.'-to-'.$to.'.csv', ['Content-Type'=>'text/csv']);
    }

    /** Category-wise daily sale report (Dry Fruit Shop main report). */
    public function categoryDaily(Request $request): View
    {
        $data = $this->categoryDailyData($request->query('date'), $request->query('q'));
        return view('admin.reports.category-daily', $data + ['reports' => self::REPORTS]);
    }
    public function categoryDailyPrint(Request $request): View
    {
        $data = $this->categoryDailyData($request->query('date'));
        return view('admin.reports.category-daily-print', $data + [
            'shopName' => Setting::shopName(), 'logoUrl' => Setting::logoUrl(),
            'phone' => Setting::get('shop_phone'), 'address' => Setting::get('shop_address'),
        ]);
    }
    public static function categoryDailyData(?string $dateInput, ?string $search = null): array
    {
        try { $date = $dateInput ? Carbon::parse($dateInput) : today(); }
        catch (\Throwable) { $date = today(); }
        $dateStr = $date->toDateString();
        $prevStr = $date->copy()->subDay()->toDateString();

        $items = SaleItem::with(['product.category', 'sale'])
            ->whereHas('sale', fn ($q) => $q->whereDate('sale_date', $dateStr))
            ->get();

        $categories = [];
        foreach ($items as $item) {
            // Sirf active dry-fruit catalogue report mein naam se ayega.
            // Purani fruit sales (Seasonal/Imported, Grapes/Mango...) ka amount
            // neeche "Other Sale" mein jata hai taake total match rahe, lekin
            // purane fruit naam report mein nazar nahi aate.
            if (! $item->product?->is_active || ! $item->product?->category?->is_active) continue;
            $catName = $item->product->category->name;
            $prodName = $item->product?->name ?? 'Deleted product';
            $unit = strtoupper($item->product?->baseUnit() ?? $item->product?->unit ?? '');
            $qty = max(0, (float) $item->quantity - (float) $item->returned_quantity);
            if ($qty <= 0) continue;
            // Net amount: item total scaled by sale discount ratio, less returns.
            $ratio = $item->sale && (float) $item->sale->subtotal > 0
                ? (float) $item->sale->total_amount / (float) $item->sale->subtotal : 1;
            $amount = round($qty * (float) $item->rate * $ratio, 2);
            $categories[$catName]['items'][$prodName] ??= ['name' => $prodName, 'unit' => $unit, 'qty' => 0, 'amount' => 0];
            $categories[$catName]['items'][$prodName]['qty'] = round($categories[$catName]['items'][$prodName]['qty'] + $qty, 3);
            $categories[$catName]['items'][$prodName]['amount'] = round($categories[$catName]['items'][$prodName]['amount'] + $amount, 2);
        }
        foreach ($categories as $name => &$cat) {
            $cat['name'] = $name;
            $cat['items'] = array_values($cat['items']);
            usort($cat['items'], fn ($a, $b) => $b['amount'] <=> $a['amount']);
            $cat['qty'] = round(array_sum(array_column($cat['items'], 'qty')), 3);
            $cat['amount'] = round(array_sum(array_column($cat['items'], 'amount')), 2);
        }
        unset($cat);
        $categories = array_values($categories);
        usort($categories, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        $grandTotal = round((float) Sale::whereDate('sale_date', $dateStr)->sum('total_amount')
            - (float) Sale::whereDate('sale_date', $dateStr)->sum('returned_amount'), 2);
        // Purani sales jin ke items record nahi, un ka amount bhi report mein shamil ho
        // taake category total hamesha grand total se match kare.
        $categorized = round(array_sum(array_column($categories, 'amount')), 2);
        $uncategorized = round($grandTotal - $categorized, 2);
        if (abs($uncategorized) >= 0.01) {
            $categories[] = ['name' => 'Other Sale', 'qty' => 0, 'amount' => $uncategorized,
                'items' => [['name' => 'Sale without item detail', 'unit' => '', 'qty' => 0, 'amount' => $uncategorized]]];
        }
        $prevTotal = round((float) Sale::whereDate('sale_date', $prevStr)->sum('total_amount')
            - (float) Sale::whereDate('sale_date', $prevStr)->sum('returned_amount'), 2);

        $search = trim((string) $search);
        $matchedSales = collect();
        if ($search !== '') {
            $q = strtolower($search);
            $categories = array_values(array_filter(array_map(function ($cat) use ($q) {
                if (str_contains(strtolower($cat['name']), $q)) return $cat;
                $cat['items'] = array_values(array_filter($cat['items'],
                    fn ($i) => str_contains(strtolower($i['name']), $q)));
                $cat['qty'] = round(array_sum(array_column($cat['items'], 'qty')), 3);
                $cat['amount'] = round(array_sum(array_column($cat['items'], 'amount')), 2);
                return $cat;
            }, $categories), fn ($cat) => ! empty($cat['items'])));
            $matchedSales = Sale::with('customer')->whereDate('sale_date', $dateStr)
                ->where(fn ($w) => $w->where('invoice_no', 'like', '%'.$search.'%')
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')))
                ->latest('id')->limit(10)->get();
        }
        return [
            'search' => $search, 'matchedSales' => $matchedSales,
            'date' => $dateStr, 'prevDate' => $prevStr, 'categories' => $categories,
            'grandTotal' => $grandTotal, 'prevTotal' => $prevTotal,
            'difference' => round($grandTotal - $prevTotal, 2),
            'invoices' => Sale::whereDate('sale_date', $dateStr)->count(),
            'expenses' => round((float) Expense::whereDate('expense_date', $dateStr)->sum('amount'), 2),
        ];
    }
    private function params(Request $request): array
    {
        $type=$request->query('report','daily-sales');
        if(!isset(self::REPORTS[$type])) $type='daily-sales';
        $from=$request->query('from',now()->startOfMonth()->toDateString());
        $to=$request->query('to',today()->toDateString());
        try{ Carbon::parse($from); Carbon::parse($to);}catch(\Throwable){$from=now()->startOfMonth()->toDateString();$to=today()->toDateString();}
        if($from>$to) [$from,$to]=[$to,$from];
        return [$type,$from,$to];
    }
    private function money($v): string { return number_format((float)$v,2); }
    private function build(string $type,string $from,string $to): array
    {
        $sales=fn()=>Sale::whereBetween(DB::raw('date(sale_date)'),[$from,$to]);
        switch($type){
            case 'daily-sales': case 'weekly-sales': case 'monthly-sales': case 'annual-sales':
                $fmt = $type==='daily-sales' ? '%Y-%m-%d' : ($type==='weekly-sales' ? '%Y-W%W' : ($type==='monthly-sales' ? '%Y-%m' : '%Y'));
                // Portable grouping in PHP (SQLite + MySQL identical results).
                $groups=$sales()->get()->groupBy(fn($s)=>match($type){
                    'daily-sales'=>$s->sale_date->format('Y-m-d'),
                    'weekly-sales'=>$s->sale_date->format('o-\WW'),
                    'monthly-sales'=>$s->sale_date->format('Y-m'),
                    default=>$s->sale_date->format('Y')});
                $rows=$groups->map(fn($g,$k)=>[$k,$g->count(),$this->money($g->sum('total_amount')),$this->money($g->sum('paid_amount')),$this->money($g->sum('due_amount')),$this->money($g->sum('profit_amount'))])->values()->all();
                return $this->result(['Period','Invoices','Sales (Rs)','Paid (Rs)','Due (Rs)','Gross Profit (Rs)'],$rows,['Total Sales'=>'Rs '.$this->money($sales()->sum('total_amount'))]);
            case 'purchases':
                $q=Purchase::with('supplier')->whereDate('purchase_date','>=',$from)->whereDate('purchase_date','<=',$to)->orderBy('purchase_date')->get();
                $rows=$q->map(fn($p)=>[$p->purchase_date->format('d-m-Y'),$p->invoice_no,$p->supplier?->name,$this->money($p->total_amount),$this->money($p->paid_amount),$this->money($p->due_amount)])->all();
                return $this->result(['Date','Invoice','Supplier','Total (Rs)','Paid (Rs)','Due (Rs)'],$rows,['Total Purchases'=>'Rs '.$this->money($q->sum('total_amount'))]);
            case 'profit-loss':
                $revenue=(float)$sales()->sum('total_amount'); $gross=(float)$sales()->sum('profit_amount');
                $cogs=round($revenue-$gross,2);
                $expenses=(float)Expense::whereDate('expense_date','>=',$from)->whereDate('expense_date','<=',$to)->sum('amount');
                $wastage=(float)Wastage::whereDate('wastage_date','>=',$from)->whereDate('wastage_date','<=',$to)->sum('cost_amount');
                $net=round($gross-$expenses-$wastage,2);
                $rows=[['Sales Revenue',$this->money($revenue)],['Cost of Goods Sold (FIFO)','('.$this->money($cogs).')'],['Gross Profit',$this->money($gross)],['Operating Expenses','('.$this->money($expenses).')'],['Wastage Cost (counted once)','('.$this->money($wastage).')'],['Net Profit',$this->money($net)]];
                return $this->result(['Item','Amount (Rs)'],$rows,['Net Profit'=>'Rs '.$this->money($net)]);
            case 'expenses':
                $q=Expense::with('category')->whereDate('expense_date','>=',$from)->whereDate('expense_date','<=',$to)->orderBy('expense_date')->get();
                $rows=$q->map(fn($e)=>[$e->expense_date->format('d-m-Y'),$e->category?->name,$e->title,ucfirst($e->payment_method),$this->money($e->amount)])->all();
                return $this->result(['Date','Category','Title','Method','Amount (Rs)'],$rows,['Total Expenses'=>'Rs '.$this->money($q->sum('amount'))]);
            case 'wastage':
                $q=Wastage::with('product')->whereDate('wastage_date','>=',$from)->whereDate('wastage_date','<=',$to)->orderBy('wastage_date')->get();
                $rows=$q->map(fn($w)=>[$w->wastage_date->format('d-m-Y'),$w->product?->name,ucfirst($w->type ?? $w->reason ?? ''),rtrim(rtrim(number_format($w->quantity,3),'0'),'.'),$this->money($w->cost_amount)])->all();
                return $this->result(['Date','Product','Type','Quantity','Cost (Rs)'],$rows,['Total Wastage Cost'=>'Rs '.$this->money($q->sum('cost_amount'))]);
            case 'stock-valuation':
                $rows=[];$total=0;
                foreach(Product::where('is_active',true)->orderBy('name')->get() as $p){
                    $value=(float)PurchaseBatch::where('product_id',$p->id)->where('quantity_remaining','>',0)->get()->sum(fn($b)=>$b->quantity_remaining*$b->unit_cost);
                    if($value==0 && $p->current_stock>0) $value=$p->current_stock*(float)$p->purchase_price;
                    $total+=$value;
                    $rows[]=[$p->name,$p->sku,rtrim(rtrim(number_format($p->current_stock,3),'0'),'.').' '.$p->unit,$this->money($value)];
                }
                return $this->result(['Product','SKU','Current Stock','Value at FIFO Cost (Rs)'],$rows,['Total Stock Value'=>'Rs '.$this->money($total)]);
            case 'stock-movement':
                $q=StockMovement::with('product')->whereBetween(DB::raw('date(movement_date)'),[$from,$to])->orderBy('movement_date')->get();
                $rows=$q->map(fn($m)=>[$m->movement_date->format('d-m-Y'),$m->product?->name,ucfirst(str_replace('_',' ',$m->type)),rtrim(rtrim(number_format(max(0,$m->quantity),3),'0'),'.'),rtrim(rtrim(number_format(abs(min(0,$m->quantity)),3),'0'),'.'),rtrim(rtrim(number_format($m->balance_after,3),'0'),'.')])->all();
                return $this->result(['Date','Product','Type','In','Out','Balance After'],$rows);
            case 'customer-ledger':
                $q=Customer::orderBy('name')->get();
                $rows=$q->map(fn($c)=>[$c->name,$c->phone,$this->money($c->opening_balance),$this->money($c->current_balance)])->all();
                return $this->result(['Customer','Phone','Opening (Rs)','Current Balance (Rs)'],$rows,['Total Receivable'=>'Rs '.$this->money($q->where('current_balance','>',0)->sum('current_balance'))]);
            case 'supplier-ledger':
                $q=Supplier::orderBy('name')->get();
                $rows=$q->map(fn($s)=>[$s->name,$s->phone,$this->money($s->opening_balance),$this->money($s->current_balance)])->all();
                return $this->result(['Supplier','Phone','Opening (Rs)','Current Balance (Rs)'],$rows,['Total Payable'=>'Rs '.$this->money($q->where('current_balance','>',0)->sum('current_balance'))]);
            case 'cashbook':
                $in=(float)Payment::where('method','cash')->whereIn('type',['customer_receipt','customer_payment'])->whereDate('payment_date','>=',$from)->whereDate('payment_date','<=',$to)->sum('amount');
                $out=(float)Payment::where('method','cash')->whereIn('type',['supplier_payment','customer_refund'])->whereDate('payment_date','>=',$from)->whereDate('payment_date','<=',$to)->sum('amount')
                    +(float)Expense::where('payment_method','cash')->whereDate('expense_date','>=',$from)->whereDate('expense_date','<=',$to)->sum('amount');
                $rows=[['Cash In (sales + customer payments)',$this->money($in)],['Cash Out (supplier payments + refunds + cash expenses)','('.$this->money($out).')'],['Net Cash Movement',$this->money($in-$out)]];
                return $this->result(['Item','Amount (Rs)'],$rows,['Net Cash Movement'=>'Rs '.$this->money($in-$out)]);
            case 'payments':
                $q=Payment::with(['customer','supplier'])->whereDate('payment_date','>=',$from)->whereDate('payment_date','<=',$to)->orderBy('payment_date')->get();
                $rows=$q->map(fn($p)=>[$p->payment_date->format('d-m-Y'),ucfirst(str_replace('_',' ',$p->type)),$p->customer?->name ?? $p->supplier?->name ?? '—',ucfirst($p->method),$this->money($p->amount)])->all();
                return $this->result(['Date','Type','Party','Method','Amount (Rs)'],$rows,['Total Payments'=>'Rs '.$this->money($q->sum('amount'))]);
            case 'best-selling': case 'slow-moving':
                $items=SaleItem::with('product')->whereHas('product',fn($q)=>$q->where('is_active',true))->whereHas('sale',fn($q)=>$q->whereBetween(DB::raw('date(sale_date)'),[$from,$to]))->get();
                $grouped=$items->groupBy('product_id')->map(fn($g)=>[
                    'name'=>$g->first()->product?->name,'qty'=>$g->sum('quantity'),'revenue'=>$g->sum('total'),'profit'=>$g->sum('profit')]);
                if($type==='slow-moving'){
                    $soldIds=$grouped->keys();
                    foreach(Product::where('is_active',true)->whereNotIn('id',$soldIds)->get() as $p)
                        $grouped->put($p->id,['name'=>$p->name,'qty'=>0,'revenue'=>0,'profit'=>0]);
                    $grouped=$grouped->sortBy('qty');
                } else $grouped=$grouped->sortByDesc('qty');
                $rows=$grouped->map(fn($g)=>[$g['name'],rtrim(rtrim(number_format($g['qty'],3),'0'),'.'),$this->money($g['revenue']),$this->money($g['profit'])])->values()->all();
                return $this->result(['Product','Quantity Sold','Revenue (Rs)','Profit (Rs)'],$rows);
        }
        return $this->result([],[]);
    }
    private function result(array $columns,array $rows,array $totals=[]): array
    { return ['columns'=>$columns,'rows'=>array_values($rows),'totals'=>$totals]; }
}
