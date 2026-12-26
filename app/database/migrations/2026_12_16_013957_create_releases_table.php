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
        // «el single y los EPs» (proforma): what the music section shows, in the order the team sets
        Schema::create('releases', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                  // single | ep
            $table->string('title');
            $table->string('cover_path')->nullable();     // public disk
            $table->string('spotify_url')->nullable();
            $table->string('youtube_url')->nullable();
            $table->date('released_on')->nullable();      // empty or in the future: «Pronto»
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('releases');
    }
};
