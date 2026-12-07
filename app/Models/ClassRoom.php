<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClassRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'academic_year',
    ];

    public function students()
    {
        return $this->hasMany(Student::class);
    }
}