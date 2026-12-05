<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CenterAlias extends Model
{
    public $timestamps = false;
    protected $fillable = ['raw_center', 'raw_shiakha', 'center_id'];
}
