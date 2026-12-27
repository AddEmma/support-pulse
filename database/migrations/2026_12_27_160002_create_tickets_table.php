<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->string('subject');
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('channel')->default('email');
            $table->text('body');
            $table->string('status')->default('open');
            $table->string('priority')->default('medium');
            $table->string('tier')->default('l1');
            $table->string('category')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('webhook_event_id')->nullable()->constrained('webhook_events')->nullOnDelete();
            $table->timestamp('first_responded_at')->nullable();
            $table->timestamp('sla_due_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'tier', 'priority']);
            $table->index('sla_due_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
