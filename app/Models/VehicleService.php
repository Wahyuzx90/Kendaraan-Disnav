<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleService extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id', 'service_date', 'odometer', 'workshop_name', 'total_cost',
        'before_photo_path', 'after_photo_path', 'invoice_document_path', 'receipt_document_path', 'notes'
    ];

    protected function casts(): array
    {
        return ['service_date' => 'date', 'odometer' => 'integer', 'total_cost' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(ServicePart::class);
    }

    public function labors(): HasMany
    {
        return $this->hasMany(ServiceLabor::class);
    }
}
