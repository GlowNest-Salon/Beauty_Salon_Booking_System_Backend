<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class banners extends Model
{
    use HasFactory;
    protected $fillable = [
    'title',
    'subtitle',
    'description',
    'image',
    'button_text',
    'button_link',
    'start_date',
    'end_date',
    'sort_order',
    'is_active',
];

protected function casts(): array
{
    return [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}
}
