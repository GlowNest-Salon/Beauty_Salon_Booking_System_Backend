<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'appointment_status_histories';

    protected $fillable = [
        'appointment_id',
        'changed_by',
        'old_status',
        'new_status',
        'reason',
    ];

    // AppointmentStatusHistory belongs to Appointment
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(
            Appointment::class,
            'appointment_id'
        )->withTrashed(); // Support archived appointment history
    }

    // AppointmentStatusHistory belongs to User
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}