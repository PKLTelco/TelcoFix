<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Forms are now per department or per help topic. A field that was shared with "All help topics" is copied
// onto every help topic, so each topic's form looks the same as before.
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $topicIds = DB::table('topics')->pluck('id');
        $globals = DB::table('form_fields')->whereNull('topic_id')->whereNull('department_id')->get();

        foreach ($globals as $field) {
            foreach ($topicIds as $topicId) {
                DB::table('form_fields')->insert([
                    'topic_id' => $topicId, 'department_id' => null, 'label' => $field->label, 'type' => $field->type,
                    'options' => $field->options, 'required' => $field->required, 'sort_order' => $field->sort_order,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        DB::table('form_fields')->whereNull('topic_id')->whereNull('department_id')->delete();
    }

    public function down(): void
    {
        // The copies cannot be told apart from fields made by hand, so there is nothing to undo.
    }
};
