<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\BillingSync;
use App\Services\EmployeeUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class BillingTest extends TestCase {
 use RefreshDatabase;
 public function test_monthly_usage_counts_each_employee_once_and_carries_active_employees_to_new_month(): void {
  $this->travelTo(now()->setDate(2026,12,15));
  $admin=User::factory()->create(); $admin->forceFill(['role'=>'admin'])->save(); $admin=$admin->fresh();
  $employee=User::factory()->create()->fresh();
  EmployeeUsage::recordCurrent(); EmployeeUsage::record($employee);
  $this->assertDatabaseCount('monthly_employee_usage',1);
  $this->actingAs($admin);
  DB::table('company_settings')->updateOrInsert(['id'=>1],['allow_employee_deactivation'=>true]);
  $this->putJson("/api/employees/{$employee->id}/activation",['is_active'=>false])->assertOk();
  $this->putJson("/api/employees/{$employee->id}/activation",['is_active'=>true])->assertOk();
  $this->assertDatabaseCount('monthly_employee_usage',1);
  $this->travelTo(now()->addMonth()); EmployeeUsage::recordCurrent();
  $this->assertDatabaseHas('monthly_employee_usage',['month'=>'2027-01','user_id'=>$employee->id]);
 }
 public function test_inactive_months_are_not_counted_and_continuous_active_months_are_recovered(): void {
  $this->travelTo(now()->setDate(2026,1,15));
  $admin=User::factory()->create(); $admin->forceFill(['role'=>'admin'])->save();
  $employee=User::factory()->create()->fresh();
  DB::table('company_settings')->updateOrInsert(['id'=>1],['allow_employee_deactivation'=>true]);
  EmployeeUsage::recordCurrent();
  $this->travelTo(now()->setDate(2026,4,15));
  $this->actingAs($admin)->putJson("/api/employees/{$employee->id}/activation",['is_active'=>false])->assertOk();
  foreach (['2026-01','2026-02','2026-03','2026-04'] as $month) $this->assertDatabaseHas('monthly_employee_usage',['user_id'=>$employee->id,'month'=>$month]);
  $this->travelTo(now()->setDate(2026,7,15));
  $this->putJson("/api/employees/{$employee->id}/activation",['is_active'=>true])->assertOk();
  EmployeeUsage::recordCurrent();
  $this->assertDatabaseMissing('monthly_employee_usage',['user_id'=>$employee->id,'month'=>'2026-05']);
  $this->assertDatabaseMissing('monthly_employee_usage',['user_id'=>$employee->id,'month'=>'2026-06']);
  $this->assertDatabaseHas('monthly_employee_usage',['user_id'=>$employee->id,'month'=>'2026-07']);
 }
 public function test_visit_sync_is_throttled_and_failure_does_not_break_state(): void {
  config(['billing.client_enabled'=>true,'billing.central_url'=>'https://central.example','billing.client_token'=>str_repeat('a',64)]);
  Http::fake(['central.example/*'=>Http::response([],503)]);
  $user=User::factory()->create()->fresh();
  $this->actingAs($user)->getJson('/api/state')->assertOk();
  $this->getJson('/api/state')->assertOk();
  Http::assertSentCount(1);
 }
 public function test_private_central_sync_and_current_month_price(): void {
  config(['billing.central_enabled'=>true]);
  $this->getJson('/superadmin/clients?month=2026-12')->assertUnauthorized();
  $employee=User::factory()->create()->fresh();
  $this->actingAs($employee)->getJson('/superadmin/clients?month=2026-12')->assertForbidden();
  $admin=User::factory()->create(); $admin->forceFill(['role'=>'admin'])->save(); $this->actingAs($admin);
  $body=['name'=>'Marel','source'=>'Marel','included_employees'=>5,'base_cents'=>10000,'extra_cents'=>250];
  $token=$this->postJson('/superadmin/clients',$body)->assertOk()->json('token');
  $id=DB::table('billing_clients')->value('id');
  $this->postJson('/billing-sync',['months'=>[]])->assertUnauthorized();
  $month=now()->format('Y-m');
  $this->withToken($token)->postJson('/billing-sync',['months'=>[['month'=>$month,'employees'=>8]]])->assertOk();
  $body['base_cents']=20000;
  $this->putJson('/superadmin/clients/'.$id,$body)->assertOk();
  $this->withToken($token)->postJson('/billing-sync',['months'=>[['month'=>$month,'employees'=>3]]])->assertOk();
  $this->assertDatabaseHas('billing_client_months',['client_id'=>$id,'month'=>$month,'employees'=>8,'base_cents'=>20000]);
 }
 public function test_preconfigured_marel_is_created_only_once_and_can_sync(): void {
  $token=str_repeat('b',64);
  config(['billing.central_enabled'=>true,'billing.marel_token_hash'=>hash('sha256',$token)]);
  $this->withToken($token)->postJson('/billing-sync',['months'=>[['month'=>now()->format('Y-m'),'employees'=>2]]])->assertOk();
  $this->withToken($token)->postJson('/billing-sync',['months'=>[['month'=>now()->format('Y-m'),'employees'=>3]]])->assertOk();
  $this->assertDatabaseCount('billing_clients',1);
  $this->assertDatabaseHas('billing_client_months',['employees'=>3]);
 }
 public function test_client_sends_only_counts_and_stores_returned_plan(): void {
  config(['billing.client_enabled'=>true,'billing.central_url'=>'https://central.example','billing.client_token'=>str_repeat('a',64)]);
  User::factory()->create();
  Http::fake(['central.example/*'=>Http::response(['plan'=>['included_employees'=>5,'base_cents'=>10000,'extra_cents'=>200], 'months'=>[['month'=>now()->format('Y-m'),'included_employees'=>5,'base_cents'=>10000,'extra_cents'=>200]]])]);
  BillingSync::run();
  Http::assertSent(fn($r)=>$r->url()==='https://central.example/billing-sync' && $r->hasHeader('Authorization','Bearer '.str_repeat('a',64)) && count($r['months'])===1 && (array)$r['months'][0] === ['month'=>now()->format('Y-m'),'employees'=>1] && count((array)$r['months'][0])===2);
  $this->assertDatabaseHas('billing_local_months',['month'=>now()->format('Y-m'),'base_cents'=>10000]);
 }
}
