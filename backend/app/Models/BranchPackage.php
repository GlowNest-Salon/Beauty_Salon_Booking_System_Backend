<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchPackage extends Model
{
    use HasFactory;
    protected $table = 'branch_packages';

    protected $fillable = [
        'branch_id',
        'salon_package_id',
        'price',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'price' => 'decimal:2'
    ];

    // A branch package belongs to a branch
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // A branch package belongs to a salon package
    public function salonPackage(): BelongsTo
    {
        return $this->belongsTo(SalonPackage::class, 'salon_package_id');
    }

    
}
