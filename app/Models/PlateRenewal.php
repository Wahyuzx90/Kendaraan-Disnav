<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlateRenewal extends Model
{
    use HasFactory;

    protected $fillable = ['vehicle_id', 'renewal_date', 'new_plate_due_date', 'invoice_no', 'cost', 'tnkb_document_path'];

    protected function casts(): array
    {
        return ['renewal_date' => 'date', 'new_plate_due_date' => 'date', 'cost' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
