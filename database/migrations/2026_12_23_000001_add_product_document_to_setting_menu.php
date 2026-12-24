<?php

use App\Services\MenuAccessService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddProductDocumentToSettingMenu extends Migration
{
    /**
     * Daftarkan menu Utilitas > Dokumen PL / PD dan sinkronkan baris menu baru
     * untuk user yang profil/add-on-nya memang memiliki izin tersebut.
     *
     * @return void
     */
    public function up()
    {
        $routeName = 'superuser.utility.product_document';

        $menuId = DB::table('setting_menu')->where('route_name', $routeName)->value('id');

        if (!$menuId) {
            $menuId = DB::table('setting_menu')->insertGetId([
                'name' => 'Utility - Dokumen PL / PD',
                'route_name' => $routeName,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if (!$menuId) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $users = DB::table('superusers')->where('is_superuser', 0)->get();

        foreach ($users as $user) {
            if (MenuAccessService::profileKeyForUser($user) === null) {
                continue;
            }

            $permissions = MenuAccessService::effectivePermissions($user);
            $flags = $permissions[$routeName] ?? ($permissions['*'] ?? null);

            if (!is_array($flags)) {
                continue;
            }

            $flags = array_values(array_map('intval', array_slice($flags, 0, 6)));
            while (count($flags) < 6) {
                $flags[] = 0;
            }

            if (array_sum($flags) === 0) {
                continue;
            }

            $exists = DB::table('setting_user_menu')
                ->where('user_id', $user->id)
                ->where('menu_id', $menuId)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('setting_user_menu')->insert([
                'user_id' => $user->id,
                'menu_id' => $menuId,
                'can_read' => $flags[0],
                'can_create' => $flags[1],
                'can_update' => $flags[2],
                'can_delete' => $flags[3],
                'can_approve' => $flags[4],
                'can_print' => $flags[5],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @return void
     */
    public function down()
    {
        $routeName = 'superuser.utility.product_document';
        $menuId = DB::table('setting_menu')->where('route_name', $routeName)->value('id');

        if ($menuId) {
            DB::table('setting_user_menu')->where('menu_id', $menuId)->delete();
        }

        DB::table('setting_menu')->where('route_name', $routeName)->delete();
    }
}
