<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileReaction extends Model
{
    public $timestamps = false;

    protected $fillable = ['profile_post_id', 'user_id', 'liked'];
}
