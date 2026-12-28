<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ----- Knowledgebase -----
        Schema::create('kb_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('kb_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kb_category_id')->nullable()->constrained('kb_categories')->nullOnDelete();
            $table->string('title');
            $table->longText('body');                              // Markdown
            $table->boolean('is_published')->default(true);        // drafts are only visible to staff
            $table->unsignedInteger('views')->default(0);
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ----- Canned replies (saved answers staff can insert into a reply) -----
        Schema::create('canned_responses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->timestamps();
        });

        // ----- Ticket extras: priority, response/closing times, client rating -----
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('priority')->default('normal')->index(); // low | normal | high | urgent
            $table->dateTime('first_response_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();      // 1 to 5, given by the client
            $table->text('rating_comment')->nullable();
            $table->dateTime('rated_at')->nullable();
        });

        // ----- Activity history shown on each ticket -----
        Schema::create('ticket_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // null = the system
            $table->string('type');
            $table->string('detail')->nullable();
            $table->timestamps();
        });

        // Fill the new time columns for tickets that already exist.
        DB::table('tickets')->where('status', 'closed')->update(['closed_at' => DB::raw('updated_at')]);
        DB::statement("UPDATE tickets SET first_response_at = (SELECT MIN(entries.created_at) FROM entries WHERE entries.ticket_id = tickets.id AND entries.type = 'reply')");
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_events');
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['priority']); // an indexed column must lose its index before it can be dropped
        });
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['priority', 'first_response_at', 'closed_at', 'rating', 'rating_comment', 'rated_at']);
        });
        Schema::dropIfExists('canned_responses');
        Schema::dropIfExists('kb_articles');
        Schema::dropIfExists('kb_categories');
    }
};
