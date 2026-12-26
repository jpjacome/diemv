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
        // GeoNames cities15000 (CC BY 4.0, credit GeoNames). Imported with `php artisan diemv:import-cities`.
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('geonames_id')->unique();
            $table->string('name');
            $table->string('country_code', 2)->index();
            $table->string('admin1', 20)->nullable();
            $table->decimal('lat', 8, 5);
            $table->decimal('lng', 8, 5);
            $table->unsignedInteger('population')->default(0)->index();
            // folded (lowercase, no accents) name first, then its other spellings: what the search box matches
            $table->text('search');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
