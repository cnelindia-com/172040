<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Image extends Model
{
    protected $table = 'images';
    protected $fillable = ['user_id', 'country_id', 'state_id', 'city_id', 'file_path','unknown_token'];
    protected $appends = ['image_url'];
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }
      public function getImageUrlAttribute()
    {
        return asset($this->file_path);
    }
}
