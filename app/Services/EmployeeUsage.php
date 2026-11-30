<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
class EmployeeUsage {
 public static function record(User $user): void {
  if ($user->role !== 'employee' || !$user->is_active) return;
  $now=now();
  DB::table('monthly_employee_usage')->insertOrIgnore(['month'=>$now->format('Y-m'),'user_id'=>$user->id,'first_active_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
 }
 public static function recordContinuous(User $user): void {
  if ($user->role !== 'employee' || !$user->is_active) return;
  $last=DB::table('monthly_employee_usage')->where('user_id',$user->id)->max('month');
  if ($last) {
   $month=\Carbon\Carbon::createFromFormat('!Y-m', $last, config('app.timezone'))->addMonth();
   $current=now()->startOfMonth();
   while ($month->lessThanOrEqualTo($current)) {
    DB::table('monthly_employee_usage')->insertOrIgnore(['month'=>$month->format('Y-m'),'user_id'=>$user->id,'first_active_at'=>$month,'created_at'=>now(),'updated_at'=>now()]);
    $month->addMonth();
   }
  }
  self::record($user);
 }
 public static function recordCurrent(): void {
  User::where('role','employee')->where('is_active',true)->orderBy('id')->chunkById(500, function ($users) {
   foreach ($users as $user) self::recordContinuous($user);
  });
 }
}
