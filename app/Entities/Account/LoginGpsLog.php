<?php

namespace App\Entities\Account;

use Illuminate\Database\Eloquent\Model;

class LoginGpsLog extends Model
{
    protected $table = 'login_gps_logs';
    public $timestamps = false;
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(Superuser::class, 'user_id');
    }
}
