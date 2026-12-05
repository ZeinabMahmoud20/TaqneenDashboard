<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    public $timestamps = false;
    protected $fillable = ['code', 'name', 'stage_id', 'is_final', 'sort_order'];
    protected $casts = ['is_final' => 'boolean'];

    public function stage()
    {
        return $this->belongsTo(Stage::class);
    }
}
