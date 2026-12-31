<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestPayment extends Model
{
    protected $guarded = [];

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $casts = [
        'permission_at' => 'datetime',
        'amount' => 'decimal:2',
        'is_paid' => 'boolean',
        'issued_at' => 'date',
    ];

    public function taqninRequest()
    {
        return $this->belongsTo(TaqninRequest::class, 'request_id');
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }
}
