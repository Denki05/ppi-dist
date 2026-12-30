<?php

namespace Tests\Unit;

use App\Entities\Account\Superuser;
use App\Entities\Account\User;
use App\Http\Controllers\Superuser\AuthenticationController;
use App\Http\Controllers\Superuser\SsoGoogleController;
use App\Services\LoginGpsRecorder;
use Illuminate\Http\Request;
use Tests\TestCase;

class ExecutiveAccessTest extends TestCase
{
    public function test_superuser_executive_helpers_and_labels()
    {
        $regular = new Superuser();
        $this->assertFalse($regular->isExecutive());
        $this->assertNull($regular->executiveRoleLabel());

        $owner = new Superuser([
            'is_executive' => true,
            'executive_role' => 'owner',
        ]);
        $owner->is_executive = true;
        $owner->executive_role = 'owner';
        $this->assertTrue($owner->isExecutive());
        $this->assertSame('Owner', $owner->executiveRoleLabel());

        $family = new Superuser();
        $family->is_executive = true;
        $family->executive_role = 'keluarga_owner';
        $this->assertTrue($family->isExecutive());
        $this->assertSame('Keluarga Owner', $family->executiveRoleLabel());

        $manager = new Superuser();
        $manager->is_executive = false;
        $manager->executive_role = 'manager';
        $this->assertTrue($manager->isExecutive());
        $this->assertSame('Manager', $manager->executiveRoleLabel());
    }

    public function test_user_model_executive_helpers()
    {
        $user = new User([
            'is_executive' => 1,
            'executive_role' => 'manager',
        ]);

        $this->assertTrue($user->isExecutive());
        $this->assertSame('Manager', $user->executiveRoleLabel());

        $nonExec = new User([
            'is_executive' => 0,
            'executive_role' => null,
        ]);

        $this->assertFalse($nonExec->isExecutive());
        $this->assertNull($nonExec->executiveRoleLabel());
    }

    public function test_login_gps_recorder_skips_executive_users()
    {
        $exec = new Superuser();
        $exec->id = 999999;
        $exec->is_executive = true;
        $exec->executive_role = 'owner';

        $recorder = new LoginGpsRecorder();
        $status = $recorder->dailyStatus($exec, 'Asia/Jakarta');

        $this->assertFalse($status['needs_capture']);
        $this->assertSame('Asia/Jakarta', $status['timezone']);

        $request = Request::create('/portal/login-gps/daily-access', 'POST');
        $this->assertFalse($recorder->recordDailyAccess($exec, $request));
        $this->assertNull($recorder->record($exec, $request, 'google'));
    }

    public function test_sso_and_auth_controllers_allow_executive_during_maintenance()
    {
        $exec = new Superuser();
        $exec->is_executive = true;
        $exec->executive_role = 'manager';
        $exec->is_superuser = 0;

        $sso = new class extends SsoGoogleController {
            public function checkMaintenance($user)
            {
                return $this->isMaintenanceAdmin($user);
            }
        };

        $auth = new class extends AuthenticationController {
            public function checkMaintenance($user)
            {
                return $this->isMaintenanceAdmin($user);
            }
        };

        $this->assertTrue($sso->checkMaintenance($exec));
        $this->assertTrue($auth->checkMaintenance($exec));
    }
}
