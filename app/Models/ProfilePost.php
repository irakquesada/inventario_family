<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilePost extends Model
{
    protected $fillable = ['body'];

    public function comments()
    {
        return $this->hasMany(ProfileComment::class);
    }

    public function reactions()
    {
        return $this->hasMany(ProfileReaction::class);
    }
}
