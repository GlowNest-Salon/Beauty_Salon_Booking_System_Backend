<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffBreak extends Model
{
    use HasFactory;
    protected $table='staff_breaks';

    protected $fillable = [
        'stylist_id',
        'branch_id',
        'day_of_week',
        'start_time',
        'end_time'
    ];


    // stylist_id is BelongsTo stylists
    public function stylist():BelongsTo{
        return $this->belongsTo(Stylist::class);
    }

    //branch_is is BelongsTo branches
    public function branch():BelongsTo{
        return $this->belongsTo(Branch::class);
    }
}
