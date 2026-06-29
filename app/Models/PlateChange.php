<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlateChange extends Model
{
    use HasFactory;
    protected $fillable = ['vehicle_id','invoice_number','registration_date','valid_until','amount','receipt_file','notes'];
    protected function casts(): array { return ['registration_date'=>'date', 'valid_until'=>'date', 'amount'=>'integer']; }
    public function vehicle(){ return $this->belongsTo(Vehicle::class); }
}
