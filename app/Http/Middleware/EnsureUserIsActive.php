<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class EnsureUserIsActive {
 public function handle(Request $request, Closure $next) {
  if ($request->user() && !$request->user()->is_active) {
   Auth::logout();
   $request->session()->invalidate();
   $request->session()->regenerateToken();
   return response()->json(['message'=>'Tu cuenta está desactivada. Contacta con el administrador.'], 403);
  }
  return $next($request);
 }
}
