<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\State;

class City extends Model
{
    protected $table = 'cities';
    protected $fillable = ['state_id', 'name','latitude','longitude'];

    // Relation to state
    public function state()
    {
        return $this->belongsTo(State::class);
    }
}
