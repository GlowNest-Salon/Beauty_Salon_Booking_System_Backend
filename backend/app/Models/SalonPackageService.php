<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalonPackageService extends Model
{
    use HasFactory;
    protected $table = 'salon_package_services';

    protected $fillable = [
        'salon_package_id',
        'service_id',
        'sequence_order',
    ];

    protected $casts = [
        'sequence_order' => 'integer'
    ];

    // Package service belongs to Salon Package
    public function salonPackage(): BelongsTo
    {
        return $this->belongsTo(
            SalonPackage::class,
            'salon_package_id'
        );
    }

    // Mapping belongs to Service
    public function service(): BelongsTo
    {
        return $this->belongsTo(
            Service::class,
            'service_id'
        );
    }
}
