<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn(Blueprint $table) => $table->boolean('is_active')->default(true));
        Schema::table('company_settings', fn(Blueprint $table) => $table->boolean('allow_employee_deactivation')->default(false));
    }
    public function down(): void
    {
        Schema::table('company_settings', fn(Blueprint $table) => $table->dropColumn('allow_employee_deactivation'));
        Schema::table('users', fn(Blueprint $table) => $table->dropColumn('is_active'));
    }
};
