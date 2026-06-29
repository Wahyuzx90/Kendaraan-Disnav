<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceRecord extends Model
{
    use HasFactory;
    protected $fillable = ['vehicle_id','service_date','odometer','workshop','complaint','receipt_file','before_photo','after_photo','status','total_amount'];
    protected function casts(): array { return ['service_date'=>'date', 'total_amount'=>'integer', 'odometer'=>'integer']; }
    public function vehicle(){ return $this->belongsTo(Vehicle::class); }
    public function parts(){ return $this->hasMany(ServicePart::class); }
    public function labours(){ return $this->hasMany(ServiceLabour::class); }
}
