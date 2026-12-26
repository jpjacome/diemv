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
        Schema::create('voice_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fan_id')->constrained()->cascadeOnDelete();
            $table->string('path');                       // on the private `local` disk, never public
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->decimal('duration', 5, 2)->nullable(); // seconds, as measured by the browser
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('voice_release_at');        // «Autorizo que mi voz se use en el show»
            $table->unsignedInteger('plays')->default(0);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voice_messages');
    }
};
