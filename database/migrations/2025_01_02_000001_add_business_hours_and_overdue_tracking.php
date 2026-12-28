<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per weekday (0 = Sunday ... 6 = Saturday).
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week')->unique();
            $table->boolean('is_open')->default(false);
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
        });

        // Days the business is closed (no SLA time counts on these dates).
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('sla_plans', function (Blueprint $table) {
            $table->boolean('use_business_hours')->default(false); // count only working hours
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dateTime('overdue_notified_at')->nullable(); // set when the "overdue" email was sent
        });

        // Default week: Monday to Friday, 09:00 to 17:00.
        foreach (range(0, 6) as $day) {
            $open = in_array($day, [1, 2, 3, 4, 5], true);
            DB::table('business_hours')->insert([
                'day_of_week' => $day,
                'is_open' => $open,
                'opens_at' => $open ? '09:00:00' : null,
                'closes_at' => $open ? '17:00:00' : null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn('overdue_notified_at'));
        Schema::table('sla_plans', fn (Blueprint $table) => $table->dropColumn('use_business_hours'));
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('business_hours');
    }
};
