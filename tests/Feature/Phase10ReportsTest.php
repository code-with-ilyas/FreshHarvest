<?php
use App\Models\{Category,Customer,Expense,ExpenseCategory,Payment,Product,Sale,Setting,Supplier,User,Wastage};
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

function reportUser(string $role='Manager'): User {
    test()->seed(RolePermissionSeeder::class);
    $u=User::factory()->create(['is_active'=>true,'password'=>Hash::make('secret123')]);
    $u->syncRoles([$role]); return $u;
}
function seedReportData(): void {
    $cat=Category::create(['name'=>'Fruits','slug'=>'fruits','is_active'=>true]);
    $apple=Product::create(['category_id'=>$cat->id,'name'=>'Apple','sku'=>'APL-1','unit'=>'kg','purchase_price'=>200,'selling_price'=>300,'retail_price'=>300,'current_stock'=>10,'is_active'=>true]);
    Product::create(['category_id'=>$cat->id,'name'=>'Mango','sku'=>'MNG-1','unit'=>'kg','purchase_price'=>150,'selling_price'=>250,'retail_price'=>250,'current_stock'=>5,'is_active'=>true]);
    Sale::create(['invoice_no'=>'INV-1','sale_date'=>now(),'subtotal'=>3000,'discount'=>0,'tax_amount'=>0,'total_amount'=>3000,'paid_amount'=>3000,'due_amount'=>0,'profit_amount'=>1000,'payment_method'=>'cash','status'=>'completed']);
    $ec=ExpenseCategory::create(['name'=>'Electricity','is_active'=>true]);
    Expense::create(['expense_category_id'=>$ec->id,'title'=>'Bill','amount'=>400,'expense_date'=>today(),'payment_method'=>'cash']);
    Wastage::create(['product_id'=>$apple->id,'quantity'=>1,'reason'=>'rotten','cost_amount'=>200,'wastage_date'=>today()]);
    Customer::create(['name'=>'Cust','opening_balance'=>500,'current_balance'=>500,'is_active'=>true]);
    Supplier::create(['name'=>'Supp','opening_balance'=>700,'current_balance'=>700,'is_active'=>true]);
    Payment::create(['type'=>'customer_receipt','amount'=>3000,'payment_date'=>today(),'method'=>'cash']);
}
test('all reports load and profit loss counts wastage once', function(){
    $manager=reportUser(); seedReportData();
    foreach(array_keys(\App\Http\Controllers\Admin\ReportController::REPORTS) as $report){
        $this->actingAs($manager)->get('/admin/reports?report='.$report)->assertOk();
    }
    // Net = gross 1000 - expenses 400 - wastage 200 = 400
    $this->actingAs($manager)->get('/admin/reports?report=profit-loss')->assertSee('400.00');
    $this->actingAs($manager)->get('/admin/reports/print?report=daily-sales')->assertOk()->assertSee('Daily Sales');
    $csv=$this->actingAs($manager)->get('/admin/reports/export?report=daily-sales')->assertOk();
    expect($csv->headers->get('content-type'))->toContain('text/csv');
});
test('settings tax payment printer backup options save', function(){
    $admin=reportUser('Super Admin');
    $this->actingAs($admin)->put('/admin/settings',[
        'shop_name'=>'FreshHarvest','tax_enabled'=>1,'tax_percent'=>5,
        'pay_cash'=>1,'pay_jazzcash'=>1,'printer_thermal_width'=>58,'backup_keep_days'=>14,
    ])->assertSessionHas('success');
    expect(Setting::get('tax_enabled'))->toBe('1')
        ->and(Setting::get('tax_percent'))->toBe('5')
        ->and(Setting::get('pay_bank'))->toBe('0')
        ->and(Setting::get('printer_thermal_width'))->toBe('58');
    $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertDontSee('Database Backup');
});
test('backup download and guarded restore round trip', function(){
    $admin=reportUser('Super Admin'); seedReportData();
    $download=$this->actingAs($admin)->get('/admin/backup/download')->assertOk();
    $json=$download->streamedContent();
    expect(json_decode($json,true)['app'])->toBe('FreshHarvest');
    // Wrong password blocked
    $file=UploadedFile::fake()->createWithContent('backup.json',$json);
    $this->actingAs($admin)->post('/admin/backup/restore',['backup_file'=>$file,'confirm'=>'RESTORE','password'=>'wrong'])
        ->assertSessionHas('error');
    // Delete a customer, restore brings it back
    Customer::query()->delete();
    expect(Customer::count())->toBe(0);
    $file2=UploadedFile::fake()->createWithContent('backup.json',$json);
    $this->actingAs($admin)->post('/admin/backup/restore',['backup_file'=>$file2,'confirm'=>'RESTORE','password'=>'secret123'])
        ->assertSessionHas('success');
    expect(Customer::where('name','Cust')->exists())->toBeTrue();
    // Manager cannot backup
    $manager=reportUser();
    $this->actingAs($manager)->get('/admin/backup/download')->assertForbidden();
});
