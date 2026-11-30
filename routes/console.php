<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
Artisan::command('misfichajes:admin', function () {
 $name=$this->ask('Nombre del administrador'); $email=$this->ask('Correo electrónico'); $password=$this->secret('Contraseña (mínimo 8 caracteres)');
 if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string)$password)<8 || User::where('email',$email)->exists()) { $this->error('Datos inválidos o correo ya registrado.'); return 1; }
 $user=new User; $user->forceFill(['name'=>$name,'email'=>$email,'password'=>Hash::make($password),'role'=>'admin','active'=>true])->save(); $this->info('Administrador creado.');
})->purpose('Crear un administrador de Mis Fichajes');

Artisan::command('misfichajes:record-employee-usage', function () {
 \App\Services\EmployeeUsage::recordCurrent();
})->purpose('Registrar los empleados activos del mes');
Artisan::command('misfichajes:billing-sync', function () {
 try { \App\Services\BillingSync::run(); } catch (\Throwable $e) { \Illuminate\Support\Facades\Log::error('Error de sincronización de facturación: '.$e->getMessage()); $this->error('No se pudo sincronizar la facturación.'); return 1; }
})->purpose('Enviar el uso mensual al panel central');
