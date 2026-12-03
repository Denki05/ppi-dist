<?php

namespace App\Jobs;

use App\Services\MemberSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Push satu member ke CRM (lssoft88.xyz) lewat queue.
 *
 * Dipakai oleh import agar proses import tidak menunggu HTTP call ke CRM.
 * Memakai koneksi queue 'database' & nama queue 'crm' agar tidak
 * mengganggu QUEUE_CONNECTION global (notifikasi tetap sync).
 */
class SyncMemberToCrm implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $timeout = 30;

    public $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;

        $this->onConnection('database');
        $this->onQueue('crm');
    }

    public function backoff()
    {
        return [10, 30, 60, 120];
    }

    public function handle()
    {
        if (empty(config('services.crm.base_url')) || empty(config('services.crm.key'))) {
            return;
        }

        $ok = MemberSyncService::push($this->payload);

        if (!$ok) {
            Log::info('SyncMemberToCrm: push tidak berhasil', [
                'member_id' => $this->payload['member_id'] ?? null,
            ]);
        }
    }
}
