<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePart extends Model
{
    use HasFactory;

    protected $fillable = ['vehicle_service_id', 'name', 'qty', 'price'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'price' => 'integer'];
    }

    public function vehicleService(): BelongsTo
    {
        return $this->belongsTo(VehicleService::class);
    }
}
