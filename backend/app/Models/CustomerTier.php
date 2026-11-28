<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerTier extends Model
{
    use HasFactory;
    protected $table='customer_tiers';
    protected $fillable = [
        'name',
        'slug',
        'description',
        'minimum_spending',
        'discount_type',
        'discount_value',
        'status'
    ];

//    One CustomerTier has Many CustomerMembership


}
