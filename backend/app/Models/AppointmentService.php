<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentService extends Model
{
    use HasFactory;

    protected $table = 'appointment_services';

    protected $fillable = [
        'appointment_id',
        'service_id',
        'stylist_id',
        'assignment_type',
        'service_name',
        'price',
        'duration',
        'sequence_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration' => 'integer',
        'sequence_order' => 'integer',
    ];

    // AppointmentService belongs to Appointment.
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    // AppointmentService belongs to Service.
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    // AppointmentService belongs to the assigned Stylist.
    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class, 'stylist_id');
    }
}