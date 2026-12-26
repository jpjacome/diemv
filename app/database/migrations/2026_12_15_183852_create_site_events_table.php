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
        // Our own stats, no third-party trackers: visits, plays, shares.
        Schema::create('site_events', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->foreignId('voice_message_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_hash', 64)->nullable(); // sha256 of the session id: counts unique visitors, identifies no one
            $table->string('referrer_host')->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['type', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_events');
    }
};
