<?php

namespace Tests\Feature;

use App\Entities\Account\Superuser;
use Tests\TestCase;

class SalesReportExportTest extends TestCase
{
    public function test_export_pdf_returns_pdf_file()
    {
        $user = Superuser::where('is_superuser', 1)->first();
        if (!$user) {
            $user = Superuser::first();
        }
        $this->assertNotNull($user, 'Tidak ada user superuser di database untuk pengujian.');

        $response = $this->actingAs($user, 'superuser')->post('/report/sales/export', [
            'download_type' => 'pdf',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'customer' => ['all'],
            'brand' => ['all'],
        ]);

        echo "\nSTATUS=" . $response->getStatusCode() . "\n";
        echo "CONTENT_TYPE=" . $response->headers->get('content-type') . "\n";
        echo "DISPOSITION=" . $response->headers->get('content-disposition') . "\n";

        $body = $response->streamedContent();
        echo "BYTES=" . strlen($body) . "\n";
        echo "MAGIC=" . substr($body, 0, 8) . "\n";

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('%PDF-', $body);
    }
}
