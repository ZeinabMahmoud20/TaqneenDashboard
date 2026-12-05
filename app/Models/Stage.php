<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stage extends Model
{
    public $timestamps = false;
    protected $fillable = ['code', 'name_ar', 'sort_order'];

    public function statuses()
    {
        return $this->hasMany(Status::class);
    }
}
