<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;
    protected $table='services';
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'image',
        'duration',
        'status'
    ];


    // Service BelongsTO ServiceCategory
    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    //One Service is had in Many Branch
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_services','service_id','branch_id');
    }

    public function branchServices(): HasMany
    {
        return $this->hasMany(BranchService::class, 'service_id');
    }

    // Many - Many relation serivce and stylists
    public function stylists():BelongsToMany{
        return $this->belongsToMany(Stylist::class,'stylist_services','service_id','stylist_id');
    }


    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class, 'service_id');
    }
    
    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(
            Promotion::class,
            'promotion_services',
            'service_id',
            'promotion_id'
        )->withTimestamps();
    }
}
