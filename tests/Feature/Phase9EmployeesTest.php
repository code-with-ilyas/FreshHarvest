<?php
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;

function employeeUser(string $role='Manager'): User {
    test()->seed(RolePermissionSeeder::class);
    $u=User::factory()->create(['is_active'=>true]); $u->syncRoles([$role]); return $u;
}
test('employee CRUD with photo, search and delete block', function(){
    $manager=employeeUser();
    $this->actingAs($manager)->post('/admin/employees',[
        'name'=>'Ali Raza','phone'=>'03001234567','cnic'=>'35202-1234567-1','designation'=>'Cashier',
        'joining_date'=>today()->toDateString(),'salary'=>45000,'is_active'=>1,
        'photo'=>UploadedFile::fake()->image('ali.jpg',100,100),
    ])->assertRedirect('/admin/employees');
    $e=Employee::where('name','Ali Raza')->firstOrFail();
    expect($e->photo)->not->toBeNull()->and((float)$e->salary)->toBe(45000.0);
    $this->actingAs($manager)->get('/admin/employees?search=Ali')->assertOk()->assertSee('Ali Raza');
    $this->actingAs($manager)->put("/admin/employees/{$e->id}",['name'=>'Ali Raza','salary'=>50000,'is_active'=>1])->assertSessionHas('success');
    expect((float)$e->fresh()->salary)->toBe(50000.0);
    Attendance::create(['employee_id'=>$e->id,'attendance_date'=>today(),'status'=>'present']);
    $admin=employeeUser('Super Admin');
    $this->actingAs($admin)->delete("/admin/employees/{$e->id}")->assertSessionHas('error');
    expect(Employee::find($e->id))->not->toBeNull();
});
test('attendance bulk mark, update same day and monthly summary', function(){
    $manager=employeeUser();
    $a=Employee::create(['name'=>'A','salary'=>30000,'is_active'=>true]);
    $b=Employee::create(['name'=>'B','salary'=>30000,'is_active'=>true]);
    $this->actingAs($manager)->post('/admin/employees/attendance',[
        'attendance_date'=>today()->toDateString(),'status'=>[$a->id=>'present',$b->id=>'half_day'],
    ])->assertSessionHas('success');
    $this->actingAs($manager)->post('/admin/employees/attendance',[
        'attendance_date'=>today()->toDateString(),'status'=>[$a->id=>'leave',$b->id=>'half_day'],
    ])->assertSessionHas('success');
    expect(Attendance::count())->toBe(2)
        ->and(Attendance::where('employee_id',$a->id)->value('status'))->toBe('leave');
    $this->actingAs($manager)->get('/admin/employees/attendance')->assertOk()->assertSee('Monthly Summary');
    $this->actingAs($manager)->get("/admin/employees/{$a->id}")->assertOk()->assertSee('Leave');
});
test('advance then salary deducts advance exactly and duplicate month blocked', function(){
    $manager=employeeUser();
    $e=Employee::create(['name'=>'Bilal','salary'=>60000,'is_active'=>true]);
    $this->actingAs($manager)->post("/admin/employees/{$e->id}/advances",[
        'amount'=>10000,'payment_date'=>today()->toDateString(),'method'=>'cash',
    ])->assertSessionHas('success');
    expect($e->outstandingAdvance())->toBe(10000.0);
    $this->actingAs($manager)->post("/admin/employees/{$e->id}/salaries",[
        'month'=>now()->format('Y-m'),'gross'=>60000,'deduction_amount'=>2000,
        'payment_date'=>today()->toDateString(),'method'=>'bank',
    ])->assertSessionHas('success');
    $salary=SalaryPayment::where('type','salary')->firstOrFail();
    expect((float)$salary->advance_amount)->toBe(10000.0)
        ->and((float)$salary->net_paid)->toBe(48000.0)
        ->and($e->outstandingAdvance())->toBe(0.0);
    $this->actingAs($manager)->post("/admin/employees/{$e->id}/salaries",[
        'month'=>now()->format('Y-m'),'payment_date'=>today()->toDateString(),'method'=>'cash',
    ])->assertSessionHas('error');
    expect(SalaryPayment::where('type','salary')->count())->toBe(1);
});
test('cashier cannot manage employees', function(){
    $cashier=employeeUser('Cashier');
    $this->actingAs($cashier)->get('/admin/employees')->assertForbidden();
    $this->actingAs($cashier)->post('/admin/employees',['name'=>'X'])->assertForbidden();
});
