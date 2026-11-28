<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkingHour extends Model
{
    use HasFactory;
    protected $fillable = [
        'stylist_id',
        'branch_id',
        'day_of_week',
        'start_time',
        'end_time',
        'is_day_off'
    ];
    protected $casts = [
        'is_day_off'=>'boolean'
    ];

    public function stylist():BelongsTo{
        return $this->belongsTo(Stylist::class);
    }
    public function branch():BelongsTo{
        return $this->belongsTo(Branch::class);
    }



}
