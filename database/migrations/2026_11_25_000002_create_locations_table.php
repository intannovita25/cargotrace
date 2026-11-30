<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique(); // UN/LOCODE or IATA e.g. IDJKT, NLRTM, USLAX
            $table->string('city', 100);
            $table->string('country', 100)->index();
            $table->string('continent', 50)->index(); // Asia, Europe, North America, South America, Africa, Middle East, Oceania
            $table->string('type', 30)->default('PORT'); // PORT, AIRPORT, HUB, WAREHOUSE
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('timezone', 64)->default('UTC');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
