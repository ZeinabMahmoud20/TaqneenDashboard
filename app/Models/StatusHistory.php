<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusHistory extends Model
{
    protected $table = 'status_history';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['changed_at' => 'datetime'];

    public function oldStatus() { return $this->belongsTo(Status::class, 'old_status_id'); }
    public function newStatus() { return $this->belongsTo(Status::class, 'new_status_id'); }
    public function request() { return $this->belongsTo(TaqninRequest::class, 'request_id'); }
}
