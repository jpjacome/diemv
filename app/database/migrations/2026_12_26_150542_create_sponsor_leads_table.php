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
        // «¿Quieres auspiciar? Déjanos tu correo»: who asked, for the team to write back
        Schema::create('sponsor_leads', function (Blueprint $table) {
            $table->id();
            $table->string('email', 254)->unique();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsor_leads');
    }
};
