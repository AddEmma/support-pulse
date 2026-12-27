<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider')->default('fansapi');
            $table->string('event_type');
            $table->string('external_id')->nullable();
            $table->string('signature_header')->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->json('headers');
            $table->json('payload');
            $table->unsignedSmallInteger('http_status')->default(200);
            $table->unsignedInteger('processing_ms')->default(0);
            $table->unsignedInteger('replay_count')->default(0);
            $table->timestamp('last_replayed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['provider', 'event_type']);
            $table->index('signature_valid');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
