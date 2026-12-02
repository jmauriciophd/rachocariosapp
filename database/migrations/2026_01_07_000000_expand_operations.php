<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('permission_overrides')->nullable();
            $table->boolean('active')->default(true);
        });
        Schema::table('tickets', function (Blueprint $table) {
            $table->boolean('triage_required')->default(false)->index();
            $table->string('complexity', 15)->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
        Schema::table('ticket_events', function (Blueprint $table) {
            $table->uuid('submission_key')->nullable()->unique();
            $table->string('attachment_path')->nullable();
        });
        Schema::create('operational_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('ticket_id')->constrained();
            $table->string('message', 120);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('operations_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('action', 80);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('changes')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('knowledge_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('kind', 20);
            $table->longText('body');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->boolean('published')->default(true);
            $table->timestamps();
        });
        Schema::create('assistant_turns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->uuid('conversation_id')->index();
            $table->text('question');
            $table->text('answer');
            $table->string('tool', 40)->nullable();
            $table->text('pending_action')->nullable();
            $table->longText('results')->nullable();
            $table->string('outcome', 30)->nullable();
            $table->unsignedBigInteger('ticket_id')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamps();
        });
        Schema::create('operations_rules', function (Blueprint $table) {
            $table->string('name', 30)->primary();
            $table->json('settings');
        });
        Schema::create('assistant_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 24);
            $table->string('model', 100);
            $table->text('secret')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['assistant_settings', 'operations_rules', 'assistant_turns', 'knowledge_articles', 'operations_audit', 'operational_notifications'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('ticket_events', function (Blueprint $table) {
            $table->dropUnique(['submission_key']);
            $table->dropColumn(['submission_key', 'attachment_path']);
        });
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['triage_required']);
            $table->dropColumn(['triage_required', 'complexity', 'deleted_at']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['permission_overrides', 'active']));
    }
};
