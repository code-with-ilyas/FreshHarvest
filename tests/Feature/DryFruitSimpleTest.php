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
    foreach (['POS Sale','Sales','Categories','Products','Customers','Expenses','Employees','Users','Reports','Backup','Settings','Homepage'] as $label) {
        expect($html)->toContain($label);
    }
    foreach (['>Suppliers<','>Purchases<','>Inventory<','>Wastage<','>Cashbook<','>Activity Log<'] as $label) {
        expect($html)->not->toContain($label);
    }
    $this->actingAs($admin)->get('/admin/backup')->assertOk()->assertSee('Download Backup');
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
    $html = $this->actingAs($admin)->get('/admin/reports')->assertOk()
        ->assertSee('Main Report')->assertSee('Category-wise Daily Sale Report')
        ->assertSee('Open Report')->assertSee('Daily Sale Report')->getContent();
    expect(strpos($html, 'Category-wise Daily Sale Report'))->toBeLessThan(strpos($html, 'Daily Sales'));
    $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('Welcome back')->assertSee('Kaju')->assertSee('Pista')
        ->assertDontSee('Every figure below comes from real records')
        ->assertDontSee('KajuPistaBadamKhajoor');
});
