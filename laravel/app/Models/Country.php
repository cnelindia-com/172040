<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\State;

class Country extends Model
{
    protected $table = 'countries';
    protected $fillable = ['name', 'code'];

    // Country has many states
    public function states()
    {
        return $this->hasMany(State::class, 'country_id', 'id');
    }
}
