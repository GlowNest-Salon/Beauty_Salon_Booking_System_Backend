<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchService extends Model
{
    use HasFactory;
    protected $table='branch_services';
    protected $fillable = [
        'branch_id',
        'service_id',
        'price',
        'is_available'
    ];

    protected $casts = [
        'price'=>'decimal:2',
        'is_available'=>'boolean'
    ];

    //BranchService BelongsTo Service and Branch
    public function branch():BelongsTo{
        return $this->belongsTo(Branch::class);
    }
    public function service():BelongsTo{
        return $this->belongsTo(Service::class);
    }
}
