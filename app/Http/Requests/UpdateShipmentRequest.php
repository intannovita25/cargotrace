<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageOperations() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reference_number' => ['nullable', 'string', 'max:60'],
            'carrier_id' => ['sometimes', 'integer', 'exists:carriers,id'],
            'destination_location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'cargo_type' => ['sometimes', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'total_weight_kg' => ['sometimes', 'numeric', 'min:0'],
            'total_volume_cbm' => ['sometimes', 'numeric', 'min:0'],
            'expected_departure_at' => ['sometimes', 'date'],
            'expected_arrival_at' => ['sometimes', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
        ];
    }
}
