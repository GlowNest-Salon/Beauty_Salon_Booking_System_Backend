<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'phone',
        'password',
        'gender',
        'profile_image',
        'status',
        'google_id',
        'provider',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // User belongs to Role
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    // Check User Role
    public function hasRole(string $role): bool
    {
        return $this->role()
            ->where('slug', $role)
            ->exists();
    }

    // Many-to-Many: Users and Permissions
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'user_permissions',
            'user_id',
            'permission_id'
        )->withPivot('type');
    }
    public function isSuperAdmin():bool{
        return $this->role?->slug === 'super-admin';
    }

    // Check User Permission
    public function hasPermission(string $permission): bool
    {
        // 1. Super Admin can access all permissions
        if ($this->isSuperAdmin()) {
            return true;
        }

        // 2. Check direct user permission first
        $userPermission = $this->permissions()
            ->where('slug', $permission)
            ->first();

        // 3. Direct user permission overrides role permission
        if ($userPermission) {
            return $userPermission->pivot->type === 'allow';
        }

        // 4. Check role permission
        return $this->role()
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('slug', $permission);
            })
            ->exists();
    }

    // Many-to-Many: Users and Branches
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(
            Branch::class,
            'staff_branches',
            'user_id',
            'branch_id'
        );
    }

    // User has one Stylist profile
    public function stylist(): HasOne
    {
        return $this->hasOne(Stylist::class, 'user_id');
    }

    // User has many CustomerMemberships
    public function customerMemberships(): HasMany
    {
        return $this->hasMany(CustomerMembership::class, 'customer_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'customer_id');
    }

    public function appointmentStatusHistories(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class, 'changed_by');
    }

    public function couponUsages(): HasMany
    {
        return $this->hasMany(CouponUsage::class, 'customer_id');
    }

    public function receivedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'received_by');
    }

    public function promotionUsages(): HasMany
    {
        return $this->hasMany(PromotionUsage::class, 'customer_id');
    }
    // One user has many staff assignments
    public function staffBranches(): HasMany
    {
        return $this->hasMany(StaffBranch::class, 'user_id');
    }

    public function userPermissions()
    {
        return $this->hasMany(UserPermission::class, 'user_id');
    }

    // a customer can retrieve many personal coupons
    public function customerCoupons(): HasMany
    {
        return $this->hasMany(CustomerCoupon::class, 'customer_id');
    }

}