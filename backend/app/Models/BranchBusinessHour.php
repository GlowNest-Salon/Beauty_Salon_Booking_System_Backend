<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchBusinessHour extends Model
{
    use HasFactory;
    protected $table='branch_business_hours';
    protected $fillable = [
        'branch_id',
        'day_of_week',
        'open_time',
        'close_time',
        'is_closed'
    ];

    protected $casts = [
        'is_closed'=>'boolean'
    ];
    

    //Branch Business Hour BelongsTo Branch
    public function branch():BelongsTo{
        return $this->belongsTo(Branch::class);
    }
}
