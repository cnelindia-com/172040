<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IpAddressLog extends Model
{
    protected $table = 'ip_address_log';

    protected $fillable = [
        'user_id',
        'ip_addresses',
        'date',
        'action',
    ];
}