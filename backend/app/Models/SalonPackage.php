<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalonPackage extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'salon_packages';
    protected $fillable = [
        'created_by',
        'owner_branch_id',
        'name',
        'description',
        'image',
        'package_type',
        'sequence_type',
        'is_active',
        'is_shareable'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_shareable' => 'boolean',
    ];

    // Package belong to User
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Package has many package service
    public function packageServices(): HasMany
    {
        return $this->hasMany(SalonPackageService::class, 'salon_package_id')
                    ->orderBy('sequence_order')
                    ->orderBy('id');
    }

    // Package belongs to many Services
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(
            Service::class,
            'salon_package_services',
            'salon_package_id',
            'service_id'
        )->withPivot('sequence_order')
        ->withTimestamps()
        ->orderByPivot('sequence_order')
        ->orderByPivot('id');
    }

    // Salon package has many branch assignments
    public function branchPackages(): HasMany
    {
        return $this->hasMany(BranchPackage::class, 'salon_package_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'salon_package_id');
    }

    /**
     * Get the branch that owns the salon package.
     */
    public function ownerBranch(): BelongsTo
    {
        return $this->belongsTo(
            Branch::class,
            'owner_branch_id'
        );
    }
}
