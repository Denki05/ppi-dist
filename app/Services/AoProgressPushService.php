<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Push progress SO ke Modul AO (best-effort, tidak boleh menggagalkan admin).
 * Dipanggil setelah commit: lanjutkan / kembali(revisi) / tidak_lanjut / tutup_so.
 *
 * Konfigurasi (.env transaksi):
 *   AO_CALLBACK_URL=https://sys-af.lsfragrance.id/api/ao/order-progress
 *   AO_CALLBACK_KEY=warungkopi@123
 *
 * Event: LANJUTAN | REVISI | TUTUP | INVOICE
 */
class AoProgressPushService
{
    /**
     * Proforma dicabut/dikembalikan admin: SO asal AO harus kembali ke
     * AWAL PERLU REVISI (3) dan AO diberi event REVISI, supaya order di AO
     * pindah dari Submit ke Draft bertanda revisi. Dipanggil SETELAH commit.
     * Aman dipanggil untuk SO non-AO / yang sudah lewat tahap proforma (no-op).
     */
    public static function reopenForRevision($salesOrder, $note)
    {
        try {
            if (!$salesOrder
                || !\Illuminate\Support\Facades\Schema::hasColumn('penjualan_so', 'ao_order_number')
                || trim((string) $salesOrder->ao_order_number) === ''
                || !in_array((int) $salesOrder->status, [1, 2, 3], true)) {
                return false;
            }
            if ((int) $salesOrder->status !== 3) {
                $salesOrder->status = 3;
                $salesOrder->save();
            }
            $salesOrder->refresh();
            self::push($salesOrder, 'REVISI', [
                'ao_order_number' => $salesOrder->ao_order_number,
                'note' => $note,
            ]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('reopenForRevision gagal (diabaikan)', ['so' => $salesOrder->so_code ?? null, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public static function push($salesOrder, $event, array $extra = [])
    {
        $url = config('services.ao_callback.url');
        if (!$url) {
            return; // belum dikonfigurasi -> skip diam-diam (polling AO tetap jalan)
        }

        $payload = array_merge([
            'so_code' => $salesOrder->so_code,
            'transaksi_so_id' => $salesOrder->id,
            'event' => $event,
            'status' => $salesOrder->status,
            'status_text' => \App\Entities\Penjualan\SalesOrder::STEP[$salesOrder->status] ?? (string) $salesOrder->status,
            'nota_code' => $salesOrder->code,
        ], $extra);

        try {
            $client = new \GuzzleHttp\Client([
                'timeout' => 5,
                'connect_timeout' => 3,
                'verify' => false,
                'http_errors' => false,
            ]);
            $res = $client->post($url, [
                'json' => $payload,
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'X-AO-KEY' => config('services.ao_callback.key'),
                ],
            ]);
            Log::info('AO progress pushed', ['so' => $salesOrder->so_code, 'event' => $event, 'http' => $res->getStatusCode()]);
        } catch (\Exception $e) {
            // Best-effort: admin tidak boleh gagal hanya karena AO timeout.
            Log::warning('AO progress push gagal (diabaikan)', ['so' => $salesOrder->so_code ?? null, 'event' => $event, 'error' => $e->getMessage()]);
        }
    }
}
