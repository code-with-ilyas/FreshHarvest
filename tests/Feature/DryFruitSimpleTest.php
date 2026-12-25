<?php
use App\Models\{Category,Product,Sale,SaleItem,User};
use Database\Seeders\RolePermissionSeeder;

function dryAdmin(): User {
    test()->seed(RolePermissionSeeder::class);
    $u = User::factory()->create(['is_active'=>true]);
    $u->syncRoles(['Super Admin']);
    return $u;
}
function drySale($date, float $total, array $lines): Sale {
    $sale = Sale::create(['invoice_no'=>'INV-'.uniqid(),'sale_date'=>$date,'subtotal'=>$total,'discount'=>0,
        'total_amount'=>$total,'paid_amount'=>$total,'due_amount'=>0,'profit_amount'=>0,
        'payment_method'=>'cash','price_type'=>'retail','status'=>'completed']);
    foreach ($lines as [$product,$qty,$rate]) {
        SaleItem::create(['sale_id'=>$sale->id,'product_id'=>$product->id,'quantity'=>$qty,'rate'=>$rate,
            'cost_rate'=>0,'total'=>round($qty*$rate,2),'profit'=>round($qty*$rate,2)]);
    }
    return $sale;
}

test('sidebar is slim with backup and no extra modules', function () {
    $admin = dryAdmin();
    $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();
    foreach (['POS Sale','Sales','Categories','Products','Customers','Expenses','Employees','Users','Reports','Settings'] as $label) {
        expect($html)->toContain($label);
    }
    // Sidebar links tarteeb se: Dashboard ke foran baad POS Sale (Homepage sidebar se removed).
    preg_match('/<nav[^>]*>(.*?)<\/nav>/s', $html, $navMatch);
    $positions = [];
    foreach (['Dashboard','POS Sale','Sales','Categories','Products','Customers','Expenses','Employees','Users','Reports'] as $label) {
        $positions[] = strpos($navMatch[1], $label);
    }
    $sorted = $positions;
    sort($sorted);
    expect($positions)->toBe($sorted)->and($positions)->not->toContain(false);
    expect($navMatch[1])->not->toContain('Homepage')->not->toContain('Settings');
    // Settings sirf top-right dropdown mein hai.
    expect($html)->toContain('data-dropdown-link="settings"');
    foreach (['>Suppliers<','>Purchases<','>Inventory<','>Wastage<','>Cashbook<','>Activity Log<','>Backup<'] as $label) {
        expect($html)->not->toContain($label);
    }
    $this->actingAs($admin)->get('/admin/backup')->assertOk()->assertSee('Download Backup');
    $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertDontSee('Database Backup & Restore')->assertDontSee('Download Backup');
});

test('category wise daily sale report with previous day and A4 print', function () {
    $admin = dryAdmin();
    $nuts = Category::create(['name'=>'Nuts','slug'=>'nuts','is_active'=>true]);
    $dates = Category::create(['name'=>'Dates','slug'=>'dates','is_active'=>true]);
    $kaju = Product::create(['category_id'=>$nuts->id,'name'=>'Kaju','sku'=>'KAJU-1','unit'=>'kg','unit_conversion_factor'=>1,'selling_price'=>3200,'retail_price'=>3200,'is_active'=>true,'current_stock'=>0]);
    $khajoor = Product::create(['category_id'=>$dates->id,'name'=>'Khajoor','sku'=>'KHJ-1','unit'=>'kg','unit_conversion_factor'=>1,'selling_price'=>900,'retail_price'=>900,'is_active'=>true,'current_stock'=>0]);
    drySale(today(), 4100, [[$kaju,1,3200],[$khajoor,1,900]]);
    drySale(today()->subDay(), 3200, [[$kaju,1,3200]]);

    $this->actingAs($admin)->get('/admin/reports/category-daily')->assertOk()
        ->assertSee('Category-wise Daily Sale Report')->assertSee('Nuts')->assertSee('Kaju')
        ->assertSee('Dates')->assertSee('Khajoor')->assertSee('4,100.00')->assertSee('3,200.00');
    $this->actingAs($admin)->get('/admin/reports/category-daily/print')->assertOk()
        ->assertSee('GRAND TOTAL')->assertSee('4,100.00')->assertSee('Previous Day');
    $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('Today Category-wise Sale')->assertSee('Yesterday');
});

test('reports page shows category report first and dashboard banner is pro', function () {
    $admin = dryAdmin();
    // Reports khulte hi category-wise report default, search ke sath; sidebar mein ek hi Reports link.
    $html = $this->actingAs($admin)->get('/admin/reports')->assertOk()
        ->assertSee('Category-wise Daily Sale Report')->assertSee('Search')
        ->assertSee('Other Reports')->getContent();
    expect(substr_count($html, '>Daily Sale Report<'))->toBe(0);
    $this->actingAs($admin)->get('/admin/reports?q=Kaju')->assertOk()->assertSee('Kaju');
    $this->actingAs($admin)->get('/admin/reports?report=daily-sales')->assertOk()->assertSee('Daily Sales');
    $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('Welcome back')->assertSee('Kaju')->assertSee('Pista')
        ->assertDontSee('Every figure below comes from real records')
        ->assertDontSee('KajuPistaBadamKhajoor');
});

test('pos 10 per row, sales print buttons, S.No, logo prints, dry demo data', function () {
    $admin = dryAdmin();
    $cat = Category::create(['name'=>'Kaju Pista','slug'=>'kaju-pista','is_active'=>true]);
    $kaju = Product::create(['category_id'=>$cat->id,'name'=>'Kaju','sku'=>'KAJU-9','unit'=>'kg','unit_conversion_factor'=>1,'selling_price'=>3400,'retail_price'=>3400,'is_active'=>true,'current_stock'=>0]);
    expect($kaju->imageUrl())->toStartWith('data:image/jpeg;base64,');
    $sale = drySale(today(), 3400, [[$kaju,1,3400]]);
    $this->actingAs($admin)->get('/admin/pos')->assertOk()
        ->assertSee('lg:grid-cols-[320px_minmax(0,1fr)_300px]')->assertDontSee('Current Sale — Walk-in Customer (optional)')->assertSee('Today Sale')->assertSee('aria-label="Delete item"', false)->assertSee('Walk-in — search customer…')->assertSee('Select product — search…')->assertSee('All Categories — search category…')->assertSee('filteredCategories', false)->assertSee('filteredCustomers', false)->assertSee('filteredProducts', false)->assertSee('selectProduct(p)', false)->assertSee('Thermal Print')->assertSee('A4 Print')->assertSee('bg-[#FFFDF7]', false)->assertSee('title="Clear cart"', false)->assertDontSee('x-show="cart.length" @click="clearCart()"', false)->assertSee('rounded-l-lg rounded-r-none', false)
        ->assertDontSee('flex flex-wrap gap-1.5 py-2')->assertDontSee('fmt(received || total)', false)
        ->assertDontSee('Sale Completed');
    $this->actingAs($admin)->get('/admin/sales')->assertOk()
        ->assertSee('S.No')->assertSee('Thermal')->assertSee('A4');
    $this->actingAs($admin)->get('/admin/products')->assertOk()->assertSee('S.No');
    $this->actingAs($admin)->get("/admin/sales/{$sale->id}/print?format=thermal")->assertOk()
        ->assertSee('dry-fruit-logo.svg')->assertSee('Kaju')->assertSee('S.No')->assertSee('Qty')->assertSee('Rate')->assertSee('Amount')->assertSee('GRAND TOTAL')->assertSee('Walk-in Customer');
    $this->actingAs($admin)->get("/admin/sales/{$sale->id}/print?format=a4")->assertOk()
        ->assertSee('dry-fruit-logo.svg')->assertSee('S.No')->assertSee('Dry Fruit');
    // Fixed sidebar, aligned links
    $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('data-fixed-sidebar')->assertSee('h-[100dvh]');
});


test('walk-in sale saves without customer and without payment entry', function () {
    $admin = dryAdmin();
    $cat = Category::create(['name'=>'Kaju Pista','slug'=>'kaju-pista-w','is_active'=>true]);
    $kaju = Product::create(['category_id'=>$cat->id,'name'=>'Kaju','sku'=>'KAJU-W','unit'=>'kg','unit_conversion_factor'=>1,'selling_price'=>3400,'retail_price'=>3400,'is_active'=>true,'current_stock'=>0]);
    $this->actingAs($admin)->postJson('/admin/pos/sales', [
        'customer_id' => null, 'price_type' => 'retail', 'discount' => 0,
        'items' => [['product_id'=>$kaju->id,'quantity'=>0.5,'rate'=>3400]],
        'payments' => [],
    ])->assertCreated()->assertJsonPath('sale.due_amount', 0)->assertJsonPath('sale.paid_amount', 1700);
    $sale = Sale::latest('id')->first();
    expect($sale->customer_id)->toBeNull()
        ->and((float) $sale->paid_amount)->toBe(1700.0)
        ->and($sale->payment_method)->toBe('cash');
});

test('sidebar is truly fixed and reports show only dry fruits', function () {
    $admin = dryAdmin();
    $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();
    expect($html)->toContain('data-fixed-sidebar')->toContain('h-[100dvh]')->toContain('lg:ml-64')
        ->not->toContain('lg:sticky');

    // Purana fruit data: Seasonal > Grapes (inactive after conversion)
    $seasonal = Category::create(['name'=>'Seasonal','slug'=>'seasonal','is_active'=>false]);
    $grapes = Product::create(['category_id'=>$seasonal->id,'name'=>'Grapes','sku'=>'GRP-1','unit'=>'kg','unit_conversion_factor'=>1,'selling_price'=>450,'retail_price'=>450,'is_active'=>false,'current_stock'=>0]);
    $nuts = Category::create(['name'=>'Kaju Pista','slug'=>'kaju-pista','is_active'=>true]);
    $kaju = Product::create(['category_id'=>$nuts->id,'name'=>'Kaju','sku'=>'KAJU-9','unit'=>'kg','unit_conversion_factor'=>1,'selling_price'=>3400,'retail_price'=>3400,'is_active'=>true,'current_stock'=>0]);
    drySale(today(), 4750, [[$grapes,3,450],[$kaju,1,3400]]);

    $this->actingAs($admin)->get('/admin/reports')->assertOk()
        ->assertSee('Kaju Pista')->assertSee('Kaju')->assertSee('4,750.00')
        ->assertDontSee('Seasonal')->assertDontSee('Grapes');
    $this->actingAs($admin)->get('/admin/reports/category-daily/print')->assertOk()
        ->assertSee('Kaju')->assertDontSee('Grapes')->assertSee('4,750.00');
});

test('pos top header has no search and pro sales dashboard buttons', function () {
    $admin = dryAdmin();
    $html = $this->actingAs($admin)->get('/admin/pos')->assertOk()->getContent();
    expect($html)->not->toContain('placeholder="Search product…"')
        ->and($html)->not->toContain('☀ Today')
        ->and($html)->toContain('Search dry fruit, SKU or barcode')
        ->and($html)->toContain('>Today</h2>');
});

test('sidebar footer design 2 dark premium with profile phone and date', function () {
    $admin = dryAdmin();
    $admin->update(['name' => 'Super Admin', 'phone' => '0300 5998277']);
    \App\Models\Setting::set('shop_phone', '0321 0000000');

    $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

    expect($html)->toContain('data-sidebar-footer')
        ->and($html)->toContain('Super Admin')
        ->and($html)->toContain('Online')
        ->and($html)->toContain('My Profile')
        ->and($html)->toContain('0300 5998277')
        ->and($html)->toContain(now()->format('d-m-Y'))
        ->and($html)->toContain('Logout');
});

test('sidebar design 1 classic dark brown exact order and footer design 2', function () {
    $admin = dryAdmin();
    $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

    expect($html)->toContain('data-sidebar-design1')
        ->toContain('bg-[#2B1607]')
        ->toContain('data-fixed-sidebar')
        ->toContain('h-[100dvh]')
        ->toContain('data-sidebar-footer');

    $labels = ['Dashboard', 'POS Sale', 'Sales', 'Categories', 'Products', 'Customers', 'Expenses', 'Employees', 'Users', 'Reports'];
    $positions = array_map(fn ($label) => strpos($html, "\n                            {$label}") ?: strpos($html, $label), $labels);
    $sorted = $positions;
    sort($sorted);
    expect($positions)->toBe($sorted);
});

test('scrollbar line hidden whole software simple scroll remains', function () {
    $css = file_get_contents(__DIR__.'/../../resources/css/app.css');
    expect($css)->toContain('scrollbar-width:none')
        ->toContain('-ms-overflow-style:none')
        ->toContain('*::-webkit-scrollbar')
        ->toContain('display:none!important')
        // scroll band nahi hua: overflow hidden sirf horizontal par hai
        ->not->toContain('overflow-y:hidden')
        ->not->toContain('overflow:hidden}');
});

test('dashboard design 1 classic gold real records chart and category bars', function () {
    $admin = dryAdmin();
    $cat = Category::create(['name'=>'Kaju Pista','slug'=>'kaju-pista-dash','is_active'=>true]);
    $kaju = Product::create(['category_id'=>$cat->id,'name'=>'Kaju','sku'=>'KAJU-DASH','unit'=>'kg','unit_conversion_factor'=>1,'selling_price'=>3400,'retail_price'=>3400,'is_active'=>true,'current_stock'=>0]);
    drySale(today(), 3400, [[$kaju,1,3400]]);
    drySale(today()->subDay(), 1700, [[$kaju,0.5,3400]]);
    $html = $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('data-dashboard-clean', false)->assertSee('Dashboard &mdash; Welcome back', false)
        ->assertDontSee('Design 1 — Classic Gold')->assertDontSee('Homepage →')
        ->assertDontSee('Purchase vs Sales')->assertDontSee('Wastage Summary')->assertDontSee('Modules')
        ->assertDontSee('#15803D')->assertDontSee('text-emerald-600')->assertSee('Today Sale')->assertSee('Yesterday Sale')
        ->assertSee('Expenses (Today)')->assertSee('Profit (Today)')
        ->assertSee('Last 7 Days Sale')->assertSee('Today Category-wise Sale')
        ->assertSee('Daily Sale Report')->assertSee('A4 Print')
        ->assertSee('Rs 3,400.00')->assertSee('Rs 1,700.00')->getContent();
    expect(substr_count($html, 'Today Category-wise Sale'))->toBe(1)
        ->and(substr_count($html, 'Dashboard &mdash; Welcome back'))->toBe(1);
});
