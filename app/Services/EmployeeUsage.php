<?php
namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EmployeeUsage {
 public static function countForMonth(string $month): int {
  $start=Carbon::createFromFormat('!Y-m', $month, config('app.timezone'));
  $end=$start->copy()->addMonth();
  $until=now()->lessThan($end) ? now() : $end;
  if ($until->lessThanOrEqualTo($start)) return 0;

  $seconds=[]; $hours=[];
  DB::table('attendance_records as records')->join('users','users.id','=','records.user_id')
   ->where('users.role','employee')->whereNotNull('records.ended_at')->where('records.ended_at','<=',now())
   ->where('records.started_at','<',$until)->where('records.ended_at','>',$start)
   ->orderBy('records.id')->select('records.id','records.user_id','records.started_at','records.ended_at','users.daily_hours')
   ->chunk(500, function ($records) use (&$seconds,&$hours,$start,$until) {
    foreach ($records as $record) {
     $from=Carbon::parse($record->started_at,config('app.timezone'))->max($start);
     $to=Carbon::parse($record->ended_at,config('app.timezone'))->min($until);
     $seconds[$record->user_id]=($seconds[$record->user_id] ?? 0)+max(0,$from->diffInSeconds($to, false));
     $hours[$record->user_id]=(float) $record->daily_hours;
    }
   });
  $count=0;
  foreach ($seconds as $id=>$duration) if ($duration>0 && $duration >= $hours[$id]*3600) $count++;
  return $count;
 }

 public static function monthsToSync(): array {
  $first=collect([DB::table('monthly_employee_usage')->min('month'), DB::table('billing_local_months')->min('month'), now()->format('Y-m')])->filter()->min();
  $month=Carbon::createFromFormat('!Y-m',$first,config('app.timezone'));
  $current=now()->startOfMonth();
  $months=[];
  while ($month->lessThanOrEqualTo($current)) {
   $key=$month->format('Y-m');
   $months[]=['month'=>$key,'employees'=>self::countForMonth($key)];
   $month->addMonth();
  }
  return $months;
 }
}
