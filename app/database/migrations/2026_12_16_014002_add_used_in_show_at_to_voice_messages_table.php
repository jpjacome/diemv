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
        // «Si la usamos, te avisamos por correo»: when the team marks it as used in the show
        Schema::table('voice_messages', function (Blueprint $table) {
            $table->timestamp('used_in_show_at')->nullable()->after('reviewed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voice_messages', function (Blueprint $table) {
            $table->dropColumn('used_in_show_at');
        });
    }
};
