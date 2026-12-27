<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->string('author_type'); // customer | agent | ai_draft
            $table->string('author_name');
            $table->text('body');
            $table->boolean('is_internal')->default(false);
            $table->unsignedTinyInteger('ai_confidence')->nullable();
            $table->boolean('requires_human_handoff')->default(false);
            $table->string('audit_verdict')->nullable();
            $table->string('failure_reason')->nullable();
            $table->text('audit_notes')->nullable();
            $table->timestamps();

            $table->index(['ticket_id', 'author_type']);
            $table->index('audit_verdict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
    }
};
