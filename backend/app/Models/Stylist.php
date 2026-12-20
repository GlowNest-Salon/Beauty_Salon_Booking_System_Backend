<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stylist extends Model
{
    use HasFactory;
    protected $table = 'stylists';
    protected $fillable = [
        'user_id',
        'specialization',
        'experience_years',
        'bio',
        'status'
    ];


    // Stylist is BelongsTo User 
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Many-Many Relation stylists and services
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'stylist_services', 'stylist_id', 'service_id');
    }

    // public function branches():BelongsToMany{
    //     return $this->belongsToMany(Branch::class,'working_hours','stylist_id','branch_id');
    // }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class, 'stylist_id');
    }
    public function staffBreaks(): HasMany
    {
        return $this->hasMany(StaffBreak::class, 'stylist_id');
    }

    // One Stylist has Many StaffLeave
    public function staffLeaves(): HasMany
    {
        return $this->hasMany(StaffLeave::class, 'stylist_id');
    }

    // Stylist has many assigned appointment services.
    public function appointmentServices(): HasMany
    {
        return $this->hasMany(
            AppointmentService::class,
            'stylist_id'
        );
    }
}
