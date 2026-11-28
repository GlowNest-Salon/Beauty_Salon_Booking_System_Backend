<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerMembership extends Model
{
    use HasFactory;
    protected $table='customer_memberships';

    protected $fillable = [
        'customer_id',
        'customer_tier_id',
        'start_date',
        'end_date',
        'status'
    ];

    // customer_is is BelongsTo user
    public function customer():BelongsTo{
        return $this->belongsTo(User::class);
    }

    //customet_tier_id is BelongsTo customer_tiers
    public function customerTier():BelongsTo{
        return $this->belongsTo(CustomerTier::class);
    }
}
