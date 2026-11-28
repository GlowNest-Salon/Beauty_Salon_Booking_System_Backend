<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StylistService extends Model
{
    use HasFactory;
    protected $table='stylist_services';
    protected $fillable = [
        'stylist_id',
        'service_id'
    ];


    // stylist_id is belongTo stylists
    public function stylist():BelongsTo{
        return $this->belongsTo(Stylist::class);
    }
    // service_id is BelongTo services

    public function service():BelongsTo{
        return $this->belongsTo(Service::class);
    }
}
