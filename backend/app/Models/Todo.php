<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Todo extends Model
{
    protected $fillable = [
        'title',
        'description',
        'is_completed',
        'pdf_path',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
    ];
}
