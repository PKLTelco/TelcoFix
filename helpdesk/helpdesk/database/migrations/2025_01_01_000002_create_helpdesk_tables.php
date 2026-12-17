<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sla_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('grace_hours');          // hours until a ticket is due
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('sla_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('department_id')->constrained();
            $table->foreignId('sla_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Which agents work in which departments.
        Schema::create('department_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['department_id', 'user_id']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->foreignId('client_id')->constrained('users');
            $table->foreignId('department_id')->constrained();
            $table->foreignId('topic_id')->constrained();
            $table->foreignId('sla_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('open')->index(); // open | answered | closed
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('due_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // message (client) | reply (staff) | note (internal)
            $table->string('author');
            $table->text('body');
            $table->timestamps();
        });

        // Custom form fields. topic_id NULL = shown for every help topic.
        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('type'); // text | textarea | list | file
            $table->text('options')->nullable(); // one choice per line, for "list"
            $table->boolean('required')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Answers to the custom text/list fields. The label is copied so old tickets keep reading correctly.
        Schema::create('ticket_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('form_field_id')->nullable()->constrained('form_fields')->nullOnDelete();
            $table->string('label');
            $table->text('value');
            $table->timestamps();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entry_id')->nullable()->constrained('entries')->cascadeOnDelete();
            $table->foreignId('form_field_id')->nullable()->constrained('form_fields')->nullOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['attachments', 'ticket_values', 'form_fields', 'entries', 'tickets', 'department_user', 'topics', 'departments', 'sla_plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
