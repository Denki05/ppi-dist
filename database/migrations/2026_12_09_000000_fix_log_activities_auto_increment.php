<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixLogActivitiesAutoIncrement extends Migration
{
    /**
     * Tabel log_activities adalah tabel lama yang tidak dibuat lewat migration.
     * Pada beberapa database hasil restore, kolom id kehilangan AUTO_INCREMENT
     * sehingga setiap insert LogActivity gagal dengan error
     * "Duplicate entry '0' for key 'PRIMARY'" dan aktivitas tidak tercatat.
     */
    public function up()
    {
        if (!Schema::hasTable('log_activities')) {
            return;
        }

        $column = DB::selectOne("SHOW COLUMNS FROM `log_activities` WHERE Field = 'id'");

        if (!$column || stripos($column->Extra, 'auto_increment') !== false) {
            return;
        }

        // Baris lama yang gagal insert bisa tersimpan dengan id = 0. Pindahkan
        // dulu ke urutan paling akhir supaya tidak bentrok saat AUTO_INCREMENT
        // diaktifkan kembali.
        if (DB::table('log_activities')->where('id', 0)->exists()) {
            $nextId = (int) DB::table('log_activities')->max('id') + 1;
            DB::table('log_activities')->where('id', 0)->update(['id' => $nextId]);
        }

        DB::statement('ALTER TABLE `log_activities` MODIFY `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    public function down()
    {
        // Sengaja tidak menghapus AUTO_INCREMENT saat rollback agar log yang
        // sudah tercatat tidak kehilangan kemampuan insert lagi.
    }
}
