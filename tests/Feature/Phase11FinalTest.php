<?php
use App\Models\{ActivityLog,Employee,User};
use Database\Seeders\RolePermissionSeeder;

function finalUser(string $role='Super Admin'): User {
    test()->seed(RolePermissionSeeder::class);
    $u=User::factory()->create(['is_active'=>true]); $u->syncRoles([$role]); return $u;
}
test('activity log records settings and salary actions and page loads', function(){
    $admin=finalUser();
    $this->actingAs($admin)->put('/admin/settings',['shop_name'=>'FreshHarvest'])->assertSessionHas('success');
    $e=Employee::create(['name'=>'Ali','salary'=>40000,'is_active'=>true]);
    $this->actingAs($admin)->post("/admin/employees/{$e->id}/salaries",[
        'month'=>now()->format('Y-m'),'payment_date'=>today()->toDateString(),'method'=>'cash',
    ])->assertSessionHas('success');
    expect(ActivityLog::where('action','settings.updated')->exists())->toBeTrue()
        ->and(ActivityLog::where('action','employee.salary')->exists())->toBeTrue();
    $this->actingAs($admin)->get('/admin/activity-log')->assertOk()->assertSee('employee.salary');
    $this->actingAs($admin)->get('/admin/activity-log?search=salary')->assertOk()->assertSee('Ali');
    $cashier=finalUser('Cashier');
    $this->actingAs($cashier)->get('/admin/activity-log')->assertForbidden();
});
test('security headers present and registration closed', function(){
    $this->get('/')->assertOk()
        ->assertHeader('X-Content-Type-Options','nosniff')
        ->assertHeader('X-Frame-Options','SAMEORIGIN');
    $this->get('/register')->assertNotFound();
});
