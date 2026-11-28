<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentDiscount extends Model
{
    use HasFactory;

    protected $table = 'appointment_discounts';

    protected $fillable = [
        'appointment_id',
        'discount_type',
        'reference_id',
        'discount_name',
        'discount_amount',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
    ];
 
    // AppointmentDiscount belongs to Appointment
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }
}