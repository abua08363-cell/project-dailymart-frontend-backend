<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'position',
    'email',
    'phone',
    'address',
    'photo_path',
    'notes',
])]
class Employee extends Model
{
    use HasFactory;
}
