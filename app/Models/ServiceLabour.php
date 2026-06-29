<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceLabour extends Model
{
    use HasFactory;
    protected $fillable = ['service_record_id','name','price'];
    protected function casts(): array { return ['price'=>'integer']; }
    public function serviceRecord(){ return $this->belongsTo(ServiceRecord::class); }
}
