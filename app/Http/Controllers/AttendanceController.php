<?php
namespace App\Http\Controllers;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
class AttendanceController extends Controller {
 public function login(Request $request) {
  $data = $request->validate(['email'=>'required|string|max:255','password'=>'required|string']);
  $identifier=trim($data['email']);
  $users=User::where(fn($q)=>$q->where('email',$identifier)->orWhere('phone',$identifier)->orWhere('identity_number',$identifier))->limit(2)->get();
  if ($users->count() !== 1 || !Hash::check($data['password'],$users[0]->password)) return response()->json(['message'=>'Los datos de acceso o la contraseña no son correctos.'], 422);
  if (!$users[0]->is_active) return response()->json(['message'=>'Tu cuenta está desactivada. Contacta con el administrador.'], 403);
  Auth::login($users[0], $request->boolean('remember'));
  $request->session()->regenerate(); return response()->json(['ok'=>true]);
 }
 public function logout(Request $request) { Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return response()->json(['ok'=>true]); }
 public function state(Request $request) {
  \App\Services\EmployeeUsage::recordCurrent();
  \App\Services\BillingSync::tryOnVisit();
  $user=$request->user(); $admin=$user->role === 'admin';
  $records=AttendanceRecord::with('user:id,name,position')->when(!$admin, fn($q)=>$q->where('user_id',$user->id))->latest('started_at')->limit(100)->get();
  return response()->json(['billingCentralEnabled'=>$admin && (bool) config('billing.central_enabled'), 'billingEnabled'=>$admin && (bool) config('billing.client_enabled'), 'allowEmployeeDeactivation'=>$admin && (bool) DB::table('company_settings')->where('id',1)->value('allow_employee_deactivation'), 'allowAttendanceGeneration'=>(bool) DB::table('company_settings')->where('id',1)->value('allow_attendance_generation'), 'allowAttendanceCorrection'=>$admin && (bool) DB::table('company_settings')->where('id',1)->value('allow_attendance_correction'), 'requireGeolocation'=>(bool) DB::table('company_settings')->where('id',1)->value('require_geolocation'), 'hasUserSignature'=>!empty($user->signature_data), 'user'=>$user->only('id','name','email','role','position','daily_hours'), 'records'=>$records, 'employees'=>$admin ? User::orderBy('name')->get(['id','name','email','role','position','daily_hours','identity_number','social_security_number','phone','is_active']) : [], 'activeRecord'=>AttendanceRecord::where('user_id',$user->id)->whereNull('ended_at')->first(), 'paused'=>AttendanceRecord::where('user_id',$user->id)->where('paused_after',true)->exists(), 'todayRecords'=>AttendanceRecord::where('user_id',$user->id)->where('started_at','<',now()->startOfDay()->addDay())->where(fn($q)=>$q->whereNull('ended_at')->orWhere('ended_at','>',now()->startOfDay()))->get(['id','started_at','ended_at'])]);
 }
 public function clock(Request $request) {
  $required=(bool) DB::table('company_settings')->where('id',1)->value('require_geolocation');
  $data=$request->validate(['action'=>'nullable|in:start,resume,pause,finish','latitude'=>[$required?'required':'nullable','numeric','between:-90,90'],'longitude'=>[$required?'required':'nullable','numeric','between:-180,180'],'accuracy'=>[$required?'required':'nullable','numeric','min:0','max:99999999']]);
  DB::transaction(function () use ($request,$required,$data) {
   User::whereKey($request->user()->id)->lockForUpdate()->first();
   $record=AttendanceRecord::where('user_id',$request->user()->id)->whereNull('ended_at')->first();
   $action=$data['action'] ?? null;
   if ($action && (in_array($action,['pause','finish']) !== (bool) $record)) abort(409,'El estado de la jornada ha cambiado. Actualiza la página e inténtalo de nuevo.');
   $prefix=$record ? 'end_' : 'start_';
   $location=$required ? [$prefix.'latitude'=>$data['latitude'],$prefix.'longitude'=>$data['longitude'],$prefix.'accuracy'=>$data['accuracy']] : [];
   if ($record) $record->update(['ended_at'=>now(),'paused_after'=>$action === 'pause']+$location);
   else { AttendanceRecord::where('user_id',$request->user()->id)->where('paused_after',true)->update(['paused_after'=>false]); AttendanceRecord::create(['user_id'=>$request->user()->id,'started_at'=>now(),'origin'=>'clock']+$location); }
  });
  return response()->json(['ok'=>true]);
 }
 private function admin(Request $request): void { abort_unless($request->user()->role === 'admin',403); }
 public function setEmployeeActivation(Request $request, User $employee) {
  $this->admin($request);
  abort_unless(DB::table('company_settings')->where('id',1)->value('allow_employee_deactivation'), 403);
  abort_unless($employee->role === 'employee', 422, 'Solo se puede cambiar el estado de empleados.');
  $data=$request->validate(['is_active'=>'required|boolean']);
  DB::transaction(function () use ($employee, $data) { \App\Services\EmployeeUsage::recordContinuous($employee); $employee->forceFill(['is_active'=>$data['is_active']])->save(); \App\Services\EmployeeUsage::record($employee); });
  return response()->json(['ok'=>true]);
 }
 public function saveEmployee(Request $request, ?User $employee = null) {
  $this->admin($request); $data=$request->validate(['name'=>'required|string|max:255','email'=>['required','email','max:255',Rule::unique('users')->ignore($employee?->id)],'password'=>[$employee ? 'nullable':'required','string','min:8'],'position'=>'nullable|string|max:255','phone'=>['nullable','string','max:50',Rule::unique('users')->ignore($employee?->id)],'identity_number'=>['nullable','string','max:50',Rule::unique('users')->ignore($employee?->id)],'social_security_number'=>'nullable|string|max:50','daily_hours'=>'required|numeric|min:0|max:24','role'=>['required',Rule::in(['admin','employee'])]]);
  if ($employee && $employee->id === $request->user()->id && ($data['role'] !== 'admin')) return response()->json(['message'=>'No puedes quitarte el acceso de administrador.'],422);
  if ($employee && !$employee->is_active && $data['role'] === 'admin') return response()->json(['message'=>'Activa la cuenta antes de asignarle el rol de administrador.'],422);
  if (empty($data['password'])) unset($data['password']); else $data['password']=Hash::make($data['password']);
  DB::transaction(function () use (&$employee, $data) { if ($employee) \App\Services\EmployeeUsage::recordContinuous($employee); else $employee=new User; $employee->forceFill($data)->save(); $employee->refresh(); \App\Services\EmployeeUsage::record($employee); });
  return response()->json(['ok'=>true]);
 }
 public function export(Request $request) {
  $this->admin($request);
  $filters=$request->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from','employee_id'=>'nullable|integer|exists:users,id']);
  $query=AttendanceRecord::with('user')->when($filters['from'] ?? null, fn($q,$date)=>$q->where('started_at','>=',\Carbon\Carbon::parse($date)->startOfDay()))->when($filters['to'] ?? null, fn($q,$date)=>$q->where('started_at','<',\Carbon\Carbon::parse($date)->addDay()->startOfDay()))->when($filters['employee_id'] ?? null, fn($q,$id)=>$q->where('user_id',$id))->orderBy('started_at')->orderBy('id');
  return response()->streamDownload(function () use ($query) {
   $out=fopen('php://output','w'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out,['Empleado','Correo','Entrada','Salida','Horas'], ';');
   foreach($query->lazy(500) as $r) { $safe=fn($v)=>preg_match('/^[=+\-@\t\r]/',(string)$v) ? "'".$v : $v; fputcsv($out,[$safe($r->user->name),$safe($r->user->email),$r->started_at->format('Y-m-d H:i:s'),$r->ended_at?->format('Y-m-d H:i:s'),$r->ended_at ? round($r->started_at->diffInSeconds($r->ended_at)/3600,2) : ''], ';'); } fclose($out);
  }, 'fichajes.csv', ['Content-Type'=>'text/csv; charset=UTF-8']);
 }
}
