<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('monthly_employee_usage', function (Blueprint $table) {
   $table->id();
   $table->string('month', 7);
   $table->foreignId('user_id')->constrained()->restrictOnDelete();
   $table->timestamp('first_active_at');
   $table->timestamps();
   $table->unique(['month','user_id']);
  });
  $now=now();
  DB::table('users')->where('role','employee')->where('is_active',true)->orderBy('id')->chunkById(500, function ($users) use ($now) {
   foreach ($users as $user) DB::table('monthly_employee_usage')->insert(['month'=>$now->format('Y-m'),'user_id'=>$user->id,'first_active_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
  });
 }
 public function down(): void { Schema::dropIfExists('monthly_employee_usage'); }
};
