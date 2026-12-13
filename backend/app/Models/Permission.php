<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permission extends Model
{
    use HasFactory;
    protected $table = 'permissions';
    protected $fillable = [
        'name',
        'slug',
        'group',
        'description'
    ];


    // One Permission has Many RolePermission
    public function rolePermissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    // Many-Many between Role and Permission
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions','permission_id','role_id')->withTimestamps();
    }
    public function userPermissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'user_permissions',
            'user_id',
            'permission_id'
        )->withPivot('type');
    }
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(
            Menu::class,
            'menu_permissions',
            'permission_id',
            'menu_id'
        )->withTimestamps();
    }
}
