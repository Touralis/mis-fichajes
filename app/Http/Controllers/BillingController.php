<?php
namespace App\Http\Controllers;
use App\Services\EmployeeUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class BillingController extends Controller {
 private function central(): void { abort_unless(config('billing.central_enabled'),404); }
 private function authorized(Request $r): void { $this->central(); abort_unless($r->user() && $r->user()->role === 'admin',403); }
 public function page(Request $r) { $this->authorized($r); return view('app'); }
 private function provisionMarel(): void {
  $hash=config('billing.marel_token_hash');
  if (preg_match('/^[a-f0-9]{64}$/', $hash ?? '')) DB::table('billing_clients')->insertOrIgnore(['name'=>'Marel Eventos','source'=>null,'token_hash'=>$hash,'included_employees'=>0,'base_cents'=>0,'extra_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
 }
 public function clients(Request $r) {
  $this->authorized($r); $this->provisionMarel(); $month=$r->validate(['month'=>'required|date_format:Y-m'])['month'];
  $clients=DB::table('billing_clients')->leftJoin('billing_client_months',fn($q)=>$q->on('billing_clients.id','=','billing_client_months.client_id')->where('billing_client_months.month',$month))->select('billing_clients.id','billing_clients.name','billing_clients.source','billing_clients.included_employees','billing_clients.base_cents','billing_clients.extra_cents','billing_clients.last_sync_at','billing_client_months.employees','billing_client_months.included_employees as month_included','billing_client_months.base_cents as month_base','billing_client_months.extra_cents as month_extra')->orderBy('billing_clients.name')->get();
  return response()->json($clients);
 }
 public function saveClient(Request $r, ?int $id=null) {
  $this->authorized($r); $d=$r->validate(['name'=>'required|string|max:255','source'=>'nullable|string|max:255','included_employees'=>'required|integer|min:0|max:1000000','base_cents'=>'required|integer|min:0|max:100000000','extra_cents'=>'required|integer|min:0|max:100000000']);
  if ($id) { abort_unless(DB::table('billing_clients')->where('id',$id)->exists(),404); DB::transaction(function () use ($id,$d) { DB::table('billing_clients')->where('id',$id)->lockForUpdate()->first(); DB::table('billing_clients')->where('id',$id)->update($d+['updated_at'=>now()]); DB::table('billing_client_months')->where('client_id',$id)->where('month',now()->format('Y-m'))->update(['included_employees'=>$d['included_employees'],'base_cents'=>$d['base_cents'],'extra_cents'=>$d['extra_cents'],'updated_at'=>now()]); }); return response()->json(['ok'=>true]); }
  $token=Str::random(64); DB::table('billing_clients')->insert($d+['token_hash'=>hash('sha256',$token),'created_at'=>now(),'updated_at'=>now()]); return response()->json(['token'=>$token]);
 }
 public function sync(Request $r) {
  $this->central(); $this->provisionMarel(); $token=$r->bearerToken(); abort_unless($token && strlen($token)===64,401);
  $client=DB::table('billing_clients')->where('token_hash',hash('sha256',$token))->first(); abort_unless($client,401);
  $data=$r->validate(['months'=>'required|array|max:600','months.*.month'=>'required|date_format:Y-m|distinct','months.*.employees'=>'required|integer|min:0|max:1000000']);
  $client=DB::transaction(function () use ($client,$data) {
   $client=DB::table('billing_clients')->where('id',$client->id)->lockForUpdate()->first();
   foreach ($data['months'] as $month) {
    if ($month['month'] > now()->format('Y-m')) abort(422);
    $old=DB::table('billing_client_months')->where('client_id',$client->id)->where('month',$month['month'])->first();
    if ($old) DB::table('billing_client_months')->where('id',$old->id)->update(['employees'=>max($old->employees,$month['employees']),'updated_at'=>now()]);
    else DB::table('billing_client_months')->insert(['client_id'=>$client->id,'month'=>$month['month'],'employees'=>$month['employees'],'included_employees'=>$client->included_employees,'base_cents'=>$client->base_cents,'extra_cents'=>$client->extra_cents,'created_at'=>now(),'updated_at'=>now()]);
   }
   DB::table('billing_clients')->where('id',$client->id)->update(['last_sync_at'=>now()]);
   return $client;
  });
  return response()->json(['months'=>DB::table('billing_client_months')->where('client_id',$client->id)->get(['month','included_employees','base_cents','extra_cents']), 'plan'=>['included_employees'=>$client->included_employees,'base_cents'=>$client->base_cents,'extra_cents'=>$client->extra_cents]]);
 }
 public function local(Request $r) {
  abort_unless(config('billing.client_enabled') && $r->user()->role==='admin',403);
  $month=$r->validate(['month'=>'required|date_format:Y-m'])['month']; EmployeeUsage::recordCurrent();
  $count=DB::table('monthly_employee_usage')->where('month',$month)->count();
  return response()->json(['month'=>$month,'employees'=>$count,'plan'=>DB::table('billing_local_months')->where('month',$month)->first(), 'synced_at'=>DB::table('billing_local_plan')->where('id',1)->value('synced_at')]);
 }
}
