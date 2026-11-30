<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
class BillingSync {
 public static function tryOnVisit(): void {
  if (!config('billing.client_enabled')) return;
  DB::table('billing_local_plan')->insertOrIgnore(['id'=>1]);
  $claimed=DB::table('billing_local_plan')->where('id',1)->where(function ($q) {
   $q->whereNull('last_attempt_at')->orWhere('last_attempt_at','<',now()->subMinutes(5));
  })->update(['last_attempt_at'=>now()]);
  if (!$claimed) return;
  try { self::run(); } catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('No se pudo sincronizar la facturación: '.$e->getMessage()); }
 }
 public static function run(): void {
  if (!config('billing.client_enabled')) return;
  $url=rtrim(config('billing.central_url'), '/'); $token=config('billing.client_token');
  if (!str_starts_with($url,'https://') || !$token) throw new RuntimeException('Configura la URL HTTPS y el token de facturación.');
  EmployeeUsage::recordCurrent();
  $months=DB::table('monthly_employee_usage')->selectRaw('month, count(*) as employees')->groupBy('month')->orderBy('month')->get()->toArray();
  if (!collect($months)->contains(fn($m) => $m->month === now()->format('Y-m'))) $months[]=(object)['month'=>now()->format('Y-m'),'employees'=>0];
  $response=Http::connectTimeout(2)->timeout(3)->acceptJson()->withToken($token)->post($url.'/billing-sync', ['months'=>$months]);
  $response->throw();
  $plan=$response->json('plan');
  if (!is_array($plan) || !isset($plan['included_employees'],$plan['base_cents'],$plan['extra_cents'])) throw new RuntimeException('Respuesta de facturación inválida.');
  foreach ($response->json('months', []) as $month) {
   DB::table('billing_local_months')->updateOrInsert(['month'=>$month['month']], ['included_employees'=>$month['included_employees'],'base_cents'=>$month['base_cents'],'extra_cents'=>$month['extra_cents'],'updated_at'=>now()]);
  }
  DB::table('billing_local_plan')->updateOrInsert(['id'=>1], ['included_employees'=>$plan['included_employees'],'base_cents'=>$plan['base_cents'],'extra_cents'=>$plan['extra_cents'],'synced_at'=>now(),'updated_at'=>now()]);
 }
}
