<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;
    protected $table = 'branches';
    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'city',
        'description',
        'status'
    ];

    //Many - Many relation between Branch and User
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'staff_branches', 'branch_id', 'user_id');
    }

    // One Branch has Many Branch_Business_Hours
    public function branchBusinessHours(): HasMany
    {
        return $this->hasMany(BranchBusinessHour::class);
    }
    //one branch has many staffBranches
    public function staffBranches()
    {
        return $this->hasMany(StaffBranch::class, 'branch_id');
    }

    // One Branch has Many Service

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'branch_services', 'branch_id', 'service_id');
    }

    // public function stylists():BelongsToMany{
    //     return $this->belongsToMany(Stylist::class,'working_hours','branch_id','stylist_id');
    // }

    // One Branch has Many WorkingHours
    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class, 'branch_id');
    }
    // One Branch Has many StaffBreak
    public function staffBreaks(): HasMany
    {
        return $this->hasMany(StaffBreak::class, 'branch_id');
    }
    // One Branch has Many StaffLeave
    public function staffLeave(): HasMany
    {
        return $this->hasMany(StaffLeave::class, 'branch_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'branch_id');
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(
            Promotion::class,
            'promotion_branches',
            'branch_id',
            'promotion_id'
        )->withTimestamps();
    }

    /**
     * A branch has many salon package assignments.
     */
    public function branchPackages(): HasMany
    {
        return $this->hasMany(BranchPackage::class, 'branch_id');
    }

    public function branchServices(): HasMany
    {
        return $this->hasMany(BranchService::class, 'branch_id');
    }

    /**
     * Get salon packages owned by this branch.
     */
    public function ownedSalonPackages(): HasMany
    {
        return $this->hasMany(
            SalonPackage::class,
            'owner_branch_id'
        );
    }
}
