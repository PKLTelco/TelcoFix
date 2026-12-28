<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Forms belong to help topics only. Each topic can turn off the built-in Subject and Message questions.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->boolean('show_subject')->default(true);
            $table->boolean('show_message')->default(true);
        });

        // A department form's fields are copied onto each of that department's topics, then the department copies go.
        $now = now();
        $departmentFields = DB::table('form_fields')->whereNull('topic_id')->whereNotNull('department_id')->get();
        foreach ($departmentFields as $field) {
            foreach (DB::table('topics')->where('department_id', $field->department_id)->pluck('id') as $topicId) {
                DB::table('form_fields')->insert([
                    'topic_id' => $topicId, 'department_id' => null, 'label' => $field->label, 'type' => $field->type,
                    'options' => $field->options, 'required' => $field->required, 'sort_order' => $field->sort_order,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        DB::table('form_fields')->whereNull('topic_id')->whereNotNull('department_id')->delete();
    }

    public function down(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->dropColumn(['show_subject', 'show_message']);
        });
    }
};
