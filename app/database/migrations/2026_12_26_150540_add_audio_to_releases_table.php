<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // the page has its own player now: each row is a track with its mp3, in one of the brick's three holes
        // (Released, Upcoming…, DIEM V Beats) instead of a single or an EP
        Schema::table('releases', function (Blueprint $table) {
            $table->string('audio_path')->nullable()->after('title');            // private disk, always served by the app
            $table->boolean('show_title')->default(false)->after('audio_path');  // an upcoming one says «?» until the team reveals it
        });

        $today = now()->toDateString();
        DB::table('releases')->whereIn('type', ['single', 'ep'])
            ->where(fn ($query) => $query->whereNull('released_on')->orWhere('released_on', '>', $today))
            ->update(['type' => 'upcoming']);
        DB::table('releases')->whereIn('type', ['single', 'ep'])->update(['type' => 'released']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('releases')->where('type', 'beat')->delete();
        DB::table('releases')->update(['type' => 'single']);

        Schema::table('releases', function (Blueprint $table) {
            $table->dropColumn(['audio_path', 'show_title']);
        });
    }
};
