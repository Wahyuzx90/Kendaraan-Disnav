<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'holder_id', 'asset_code', 'brand_model', 'category', 'police_number', 'bpkb_number',
        'chassis_number', 'engine_number', 'year', 'color', 'fuel_type', 'odometer',
        'tax_due_date', 'plate_due_date', 'status', 'location', 'description'
    ];

    protected function casts(): array
    {
        return [
            'tax_due_date' => 'date',
            'plate_due_date' => 'date',
            'year' => 'integer',
            'odometer' => 'integer',
        ];
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(Holder::class);
    }

    public function taxPayments(): HasMany
    {
        return $this->hasMany(TaxPayment::class);
    }

    public function plateRenewals(): HasMany
    {
        return $this->hasMany(PlateRenewal::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(VehicleService::class);
    }
}
