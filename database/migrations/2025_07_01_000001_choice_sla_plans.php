<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A choice in a dropdown ("Manager needed") can carry its own SLA plan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_option_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_field_id')->constrained()->cascadeOnDelete();
            $table->string('option', 190);
            $table->foreignId('sla_plan_id')->constrained()->cascadeOnDelete();
            $table->unique(['form_field_id', 'option']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_option_plans');
    }
};
