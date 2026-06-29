<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceLabor extends Model
{
    use HasFactory;

    protected $fillable = ['vehicle_service_id', 'name', 'price'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    public function vehicleService(): BelongsTo
    {
        return $this->belongsTo(VehicleService::class);
    }
}
