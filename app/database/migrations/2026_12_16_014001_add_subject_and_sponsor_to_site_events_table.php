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
        // clicks out (Spotify, YouTube, socials, tickets) and the sponsor's views and clicks
        Schema::table('site_events', function (Blueprint $table) {
            $table->string('subject', 40)->nullable()->after('type');   // where the click went: spotify, tickets…
            $table->foreignId('sponsor_id')->nullable()->after('voice_message_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sponsor_id');
            $table->dropColumn('subject');
        });
    }
};
