<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class EmployeeActivationTest extends TestCase {
 use RefreshDatabase;
 public function test_activation_requires_enabled_setting_and_admin_and_blocks_existing_sessions(): void {
  $admin=tap(User::factory()->create(), fn($user) => $user->forceFill(['role'=>'admin'])->save())->fresh();
  $employee=User::factory()->create(['role'=>'employee','password'=>'password'])->fresh();
  $other=User::factory()->create(['role'=>'employee'])->fresh();
  $url="/api/employees/{$employee->id}/activation";
  $this->actingAs($admin)->putJson($url,['is_active'=>false])->assertForbidden();
  DB::table('company_settings')->updateOrInsert(['id'=>1],['allow_employee_deactivation'=>true]);
  $this->actingAs($other)->putJson($url,['is_active'=>false])->assertForbidden();
  $this->actingAs($admin)->putJson("/api/employees/{$admin->id}/activation",['is_active'=>false])->assertStatus(422);
  $this->actingAs($admin)->putJson($url,['is_active'=>false])->assertOk();
  $this->actingAs($employee->fresh())->getJson('/api/state')->assertForbidden()->assertJsonFragment(['message'=>'Tu cuenta está desactivada. Contacta con el administrador.']);
  $this->postJson('/login',['email'=>$employee->email,'password'=>'wrong'])->assertStatus(422);
  $this->postJson('/login',['email'=>$employee->email,'password'=>'password'])->assertForbidden()->assertJsonFragment(['message'=>'Tu cuenta está desactivada. Contacta con el administrador.']);
  DB::table('company_settings')->where('id',1)->update(['allow_employee_deactivation'=>false]);
  $this->postJson('/login',['email'=>$employee->email,'password'=>'password'])->assertForbidden();
  DB::table('company_settings')->where('id',1)->update(['allow_employee_deactivation'=>true]);
  $this->actingAs($admin)->putJson($url,['is_active'=>true])->assertOk();
  $this->postJson('/login',['email'=>$employee->email,'password'=>'password'])->assertOk();
 }
 public function test_setting_is_saved_and_exposed(): void {
  $admin=tap(User::factory()->create(), fn($user) => $user->forceFill(['role'=>'admin'])->save())->fresh();
  $this->actingAs($admin)->postJson('/api/company-settings',['allow_employee_deactivation'=>true])->assertOk()->assertJsonPath('allow_employee_deactivation',true);
  $this->getJson('/api/state')->assertJsonPath('allowEmployeeDeactivation',true);
 }
}
