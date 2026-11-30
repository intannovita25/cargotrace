<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 40)->unique();
            $table->string('reference_number', 60)->nullable()->index();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('origin_location_id')->constrained('locations')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('destination_location_id')->constrained('locations')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('current_location_id')->nullable()->constrained('locations')->cascadeOnUpdate()->nullOnDelete();
            $table->string('cargo_type', 80);
            $table->text('description')->nullable();
            $table->decimal('total_weight_kg', 12, 2)->default(0);
            $table->decimal('total_volume_cbm', 12, 2)->default(0);
            $table->string('current_status', 30)->default('CREATED')->index();
            $table->dateTime('expected_departure_at');
            $table->dateTime('expected_arrival_at')->index();
            $table->dateTime('estimated_arrival_at')->nullable();
            $table->dateTime('actual_arrival_at')->nullable();
            $table->boolean('is_delayed')->default(false)->index();
            $table->integer('delay_minutes')->default(0);
            $table->string('delay_severity', 20)->default('NONE'); // NONE, LOW, MEDIUM, HIGH
            $table->string('delay_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'current_status']);
            $table->index(['carrier_id', 'current_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
