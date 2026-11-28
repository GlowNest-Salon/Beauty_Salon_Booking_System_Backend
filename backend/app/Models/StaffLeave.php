<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffLeave extends Model
{
    use HasFactory;
    protected $table='staff_leaves';

    protected $fillable = [
        'stylist_id',
        'branch_id',
        'start_date',
        'end_date',
        'reason',
        'status',
        'approved_by',
        'approved_at'
    ];


    // stylist_id is BelongsTo stylists
    public function stylist():BelongsTo{
        return $this->belongsTo(Stylist::class);
    }
    // branch_id is BelongsTo branches
    public function branch():BelongsTo{
        return $this->belongsTo(Branch::class);
    }
}
