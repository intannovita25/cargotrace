<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shipment_number',
        'reference_number',
        'customer_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'current_location_id',
        'cargo_type',
        'description',
        'total_weight_kg',
        'total_volume_cbm',
        'current_status',
        'expected_departure_at',
        'expected_arrival_at',
        'estimated_arrival_at',
        'actual_arrival_at',
        'is_delayed',
        'delay_minutes',
        'delay_severity',
        'delay_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_weight_kg' => 'float',
            'total_volume_cbm' => 'float',
            'expected_departure_at' => 'datetime',
            'expected_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
            'is_delayed' => 'boolean',
            'delay_minutes' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function currentLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'current_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->latest('detected_at');
    }

    public function openExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->where('status', '!=', 'RESOLVED');
    }

    public function isTerminal(): bool
    {
        return in_array($this->current_status, config('cargotrace.terminal_statuses', ['DELIVERED', 'CANCELLED']), true);
    }

    /**
     * Apply shared search, filter, and sorting rules for both Web and API views.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Shipment>  $query
     * @param  array<string, mixed>  $filters
     * @return \Illuminate\Database\Eloquent\Builder<Shipment>
     */
    public function scopeFilter($query, array $filters)
    {
        $query->when(! empty($filters['search']), function ($q) use ($filters) {
            $term = trim((string) $filters['search']);
            $q->where(function ($sub) use ($term) {
                $sub->where('shipment_number', 'like', "%{$term}%")
                    ->orWhere('reference_number', 'like', "%{$term}%")
                    ->orWhere('cargo_type', 'like', "%{$term}%");
            });
        });

        $query->when(! empty($filters['status']), fn ($q) => $q->where('current_status', $filters['status']));
        $query->when(! empty($filters['carrier_id']), fn ($q) => $q->where('carrier_id', $filters['carrier_id']));
        $query->when(! empty($filters['origin_location_id']), fn ($q) => $q->where('origin_location_id', $filters['origin_location_id']));
        $query->when(! empty($filters['destination_location_id']), fn ($q) => $q->where('destination_location_id', $filters['destination_location_id']));

        $query->when(! empty($filters['continent']), function ($q) use ($filters) {
            $continent = $filters['continent'];
            $q->where(function ($sub) use ($continent) {
                $sub->whereHas('origin', fn ($loc) => $loc->where('continent', $continent))
                    ->orWhereHas('destination', fn ($loc) => $loc->where('continent', $continent));
            });
        });

        if (isset($filters['is_delayed']) && $filters['is_delayed'] !== '') {
            $delayed = filter_var($filters['is_delayed'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($delayed !== null) {
                $q->where('is_delayed', $delayed);
            }
        }

        $query->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('expected_arrival_at', '>=', $filters['date_from']));
        $query->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('expected_arrival_at', '<=', $filters['date_to']));

        $allowedSorts = ['created_at', 'expected_arrival_at', 'estimated_arrival_at', 'shipment_number', 'current_status', 'delay_minutes'];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortDir);
    }
}
