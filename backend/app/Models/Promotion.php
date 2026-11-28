<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    use HasFactory;

    protected $table = 'promotions';

    protected $fillable = [
        'name',
        'code',
        'description',
        'promotion_type',
        'discount_value',
        'minimum_amount',
        'maximum_discount',
        'start_date',
        'end_date',
        'usage_limit',
        'usage_per_customer',
        'applies_to_all_branches',
        'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'minimum_amount' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'usage_limit' => 'integer',
        'usage_per_customer' => 'integer',
        'applies_to_all_branches' => 'boolean',
        'is_active' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    // Promotion belongs to many services
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(
            Service::class,
            'promotion_services',
            'promotion_id',
            'service_id'
        )->withTimestamps();
    }

    // Promotion belongs to many branches
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(
            Branch::class,
            'promotion_branches',
            'promotion_id',
            'branch_id'
        )->withTimestamps();
    }

    // Promotion has many usage records
    public function usages(): HasMany
    {
        return $this->hasMany(PromotionUsage::class, 'promotion_id');
    }
}