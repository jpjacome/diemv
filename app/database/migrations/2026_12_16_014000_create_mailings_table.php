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
        // emails to the whole community: «la canción salió», the recetario…
        Schema::create('mailings', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->string('heading');
            $table->text('body');
            $table->string('button_label')->nullable();
            $table->string('button_url')->nullable();
            $table->string('attachment_path')->nullable(); // private disk (e.g. the recetario PDF)
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('recipients')->default(0);
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mailings');
    }
};
