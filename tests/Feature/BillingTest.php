<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\AttendanceRecord;
use App\Services\BillingSync;
use App\Services\EmployeeUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class BillingTest extends TestCase {
 use RefreshDatabase;
 public function test_counts_monthly_completed_hours_per_employee_regardless_of_activation(): void {
  $this->travelTo(\Carbon\Carbon::parse('2026-12-15 18:00'));
  $employee=User::factory()->create(['daily_hours'=>8,'is_active'=>false]);
  $other=User::factory()->create(['daily_hours'=>8]);
  $admin=User::factory()->create(['role'=>'admin','daily_hours'=>8]);
  foreach ([[$employee,'2026-12-02 09:00','2026-12-02 13:00'],[$employee,'2026-12-03 09:00','2026-12-03 13:00'],[$other,'2026-12-02 09:00','2026-12-02 16:00'],[$admin,'2026-12-02 09:00','2026-12-02 18:00']] as [$user,$start,$end]) AttendanceRecord::create(['user_id'=>$user->id,'started_at'=>$start,'ended_at'=>$end]);
  AttendanceRecord::create(['user_id'=>$other->id,'started_at'=>'2026-12-15 09:00']);
  $this->assertSame(1,EmployeeUsage::countForMonth('2026-12'));
  $this->assertSame(0,EmployeeUsage::countForMonth('2027-01'));
  $employee->forceFill(['daily_hours'=>9])->save();
  $this->assertSame(0,EmployeeUsage::countForMonth('2026-12'));
 }
 public function test_splits_completed_records_at_month_boundaries_and_recalculates_corrections(): void {
  $this->travelTo(\Carbon\Carbon::parse('2026-12-15 18:00'));
  $employee=User::factory()->create(['daily_hours'=>2]);
  $record=AttendanceRecord::create(['user_id'=>$employee->id,'started_at'=>'2026-11-30 22:00','ended_at'=>'2026-12-01 02:00']);
  $this->assertSame(1,EmployeeUsage::countForMonth('2026-11'));
  $this->assertSame(1,EmployeeUsage::countForMonth('2026-12'));
  $record->update(['ended_at'=>'2026-12-01 01:00']);
  $this->assertSame(0,EmployeeUsage::countForMonth('2026-12'));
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
  $this->assertDatabaseHas('billing_client_months',['client_id'=>$id,'month'=>$month,'employees'=>3,'base_cents'=>20000]);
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
  $user=User::factory()->create(['daily_hours'=>8]);
  AttendanceRecord::create(['user_id'=>$user->id,'started_at'=>now()->startOfMonth()->addHours(1),'ended_at'=>now()->startOfMonth()->addHours(9)]);
  Http::fake(['central.example/*'=>Http::response(['plan'=>['included_employees'=>5,'base_cents'=>10000,'extra_cents'=>200], 'months'=>[['month'=>now()->format('Y-m'),'included_employees'=>5,'base_cents'=>10000,'extra_cents'=>200]]])]);
  BillingSync::run();
  Http::assertSent(fn($r)=>$r->url()==='https://central.example/billing-sync' && $r->hasHeader('Authorization','Bearer '.str_repeat('a',64)) && count($r['months'])===1 && (array)$r['months'][0] === ['month'=>now()->format('Y-m'),'employees'=>1] && count((array)$r['months'][0])===2);
  $this->assertDatabaseHas('billing_local_months',['month'=>now()->format('Y-m'),'base_cents'=>10000]);
 }
}
