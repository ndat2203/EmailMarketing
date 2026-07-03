<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('campaign_recipient_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('attempt');

            $table->string('provider')->nullable();

            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
                    
            $table->enum('status', [
                'success',
                'failed',
            ]);

            $table->text('error')->nullable();

            $table->timestamps();

            $table->index('campaign_recipient_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
