<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Holder extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'nip', 'sk_number', 'assignment_date', 'sk_document_path', 'sk_file_name', 'position', 'unit', 'phone', 'email'];

    protected function casts(): array
    {
        return ['assignment_date' => 'date'];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }
}
