<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('client');           // admin | agent | client
            $table->string('client_number')->nullable()->unique(); // e.g. CL-00012, clients only
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['client_number']);
            $table->dropColumn(['role', 'client_number']);
        });
    }
};
