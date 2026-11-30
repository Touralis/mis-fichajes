<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('billing_clients', function (Blueprint $t) {
   $t->id(); $t->string('name'); $t->string('source')->nullable(); $t->string('token_hash',64)->unique();
   $t->unsignedInteger('included_employees')->default(0); $t->unsignedInteger('base_cents')->default(0); $t->unsignedInteger('extra_cents')->default(0);
   $t->timestamp('last_sync_at')->nullable(); $t->timestamps();
  });
  Schema::create('billing_client_months', function (Blueprint $t) {
   $t->id(); $t->foreignId('client_id')->constrained('billing_clients')->cascadeOnDelete(); $t->string('month',7);
   $t->unsignedInteger('employees'); $t->unsignedInteger('included_employees'); $t->unsignedInteger('base_cents'); $t->unsignedInteger('extra_cents');
   $t->timestamps(); $t->unique(['client_id','month']);
  });
  Schema::create('billing_local_months', function (Blueprint $t) { $t->string('month',7)->primary(); $t->unsignedInteger('included_employees'); $t->unsignedInteger('base_cents'); $t->unsignedInteger('extra_cents'); $t->timestamps(); });
  Schema::create('billing_local_plan', function (Blueprint $t) {
   $t->id(); $t->unsignedInteger('included_employees')->default(0); $t->unsignedInteger('base_cents')->default(0); $t->unsignedInteger('extra_cents')->default(0); $t->timestamp('synced_at')->nullable(); $t->timestamp('last_attempt_at')->nullable(); $t->timestamps();
  });
 }
 public function down(): void { Schema::dropIfExists('billing_local_plan'); Schema::dropIfExists('billing_local_months'); Schema::dropIfExists('billing_client_months'); Schema::dropIfExists('billing_clients'); }
};
