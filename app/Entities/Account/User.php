<?php

namespace App\Entities\Account;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
 

class User extends Model
{
    use Notifiable;

    protected $table = "superusers";
    protected $fillable = [
    	'name',
    	'email',
    	'username',
    	'password',
    	'division',
        'jabatan',
        'cabang',
        'modul_akses',
        'access_profile',
        'access_addons',
        'can_access_mis',
        'google_id',
        'avatar',
        'email_verified_at',
        'smtp_host',
        'smtp_port',
        'smtp_username',
        'smtp_password',
        'smtp_encryption',
    	'is_superuser',
        'is_executive',
        'executive_role',
        'pass_code', 
    	'is_active',
    	'updated_by',
    	'created_by',
    	'deleted_by'
    ];

    const IS_SUPERUSER = [
        1 => 'Superuser',
        0 => 'User'
    ];

    const IS_ACTIVE = [
        1 => 'Active',
        0 => 'Non Active'
    ];


    public function user_menu(){
        return $this->hasMany('App\Entities\Setting\UserMenu','user_id');
    }
    public function is_superuser(){
        return (object) self::IS_SUPERUSER[$this->is_superuser];
    }
    public function is_active(){
        return (object) self::IS_ACTIVE[$this->is_active];
    }

    public function isExecutive(): bool
    {
        return (bool) ($this->is_executive ?? false) || !empty($this->executive_role);
    }

    public function executiveRoleLabel(): ?string
    {
        if (!$this->isExecutive()) {
            return null;
        }

        $role = (string) ($this->executive_role ?? '');

        return Superuser::EXECUTIVE_ROLES[$role] ?? 'Eksekutif';
    }

    public function isPassCodeNull()
    {
        return $this->pass_code === null;
    }
}
