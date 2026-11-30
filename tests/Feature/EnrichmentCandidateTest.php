<?php

namespace Tests\Feature;

use App\Entities\Enrichment\EnrichmentCandidate;
use App\Entities\Enrichment\FragranceReference;
use App\Http\Controllers\Superuser\Enrichment\EnrichmentController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EnrichmentCandidateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('master_sub_brand_references', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('link');
            $table->softDeletes();
        });
        Schema::create('master_products', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedInteger('sub_brand_reference_id');
            $table->string('brand_name');
            $table->integer('status');
            $table->softDeletes();
        });
        foreach (['2026_10_29_090001_create_fragrance_references_table.php', '2026_10_29_090002_create_fragrance_notes_table.php', '2026_10_29_090003_create_fragrance_accords_table.php', '2026_10_29_090004_create_product_reference_map_table.php', '2026_10_29_090005_create_enrichment_logs_table.php', '2026_11_28_100000_create_enrichment_candidates_table.php'] as $file) {
            require_once database_path('migrations/' . $file);
        }
        foreach ([\CreateFragranceReferencesTable::class, \CreateFragranceNotesTable::class, \CreateFragranceAccordsTable::class, \CreateProductReferenceMapTable::class, \CreateEnrichmentLogsTable::class, \CreateEnrichmentCandidatesTable::class] as $migration) {
            (new $migration)->up();
        }
        DB::table('master_sub_brand_references')->insert(['id' => 1, 'name' => 'Parfum', 'link' => 'https://www.fragrantica.com/perfume/Brand/parfum.html']);
        DB::table('master_products')->insert(['id' => 'P1', 'sub_brand_reference_id' => 1, 'brand_name' => 'Brand', 'status' => 1]);
    }

    private function payload($name = 'Kandidat')
    {
        return [
            'input' => ['brand' => 'Brand', 'searah' => 'Parfum'],
            'match' => ['status' => 'found', 'matched_name' => $name, 'matched_brand' => 'Brand'],
            'notes' => ['top' => ['Musk'], 'middle' => [], 'base' => []],
            'main_accords' => ['Woody'],
            'derived_tags' => ['mood' => [], 'season' => [], 'time_of_day' => [], 'is_inferred' => true],
            'verification' => ['confidence' => 'medium', 'needs_review' => true, 'sources' => [], 'cross_check' => ['reference_notes_status' => 'match', 'differences' => []]],
        ];
    }

    private function reference()
    {
        return FragranceReference::create([
            'ref_key' => 'brand--parfum', 'brand' => 'Brand', 'searah' => 'Parfum',
            'status' => FragranceReference::STATUS['VERIFIED'], 'match_status' => 'found',
            'matched_name' => 'Lama', 'matched_brand' => 'Brand', 'notes_top' => ['Rose'],
        ]);
    }

    private function candidate($reference, $name = 'Kandidat')
    {
        return EnrichmentCandidate::create([
            'fragrance_reference_id' => $reference->id, 'base_revision' => $reference->revision,
            'status' => 'pending', 'payload' => $this->payload($name),
            'validation' => ['ok' => true, 'errors' => [], 'review_reasons' => []], 'products' => ['P1'],
        ]);
    }

    private function approve($candidate)
    {
        return (new CandidateTestController)->approveCandidate(new Request([
            'id' => $candidate->id, 'sources' => ['https://example.com/a', 'https://example.org/b'],
        ]));
    }

    public function testApprovalPreservesSnapshotAndRejectsStaleCandidate()
    {
        $reference = $this->reference()->fresh();
        $first = $this->candidate($reference, 'Baru');
        $second = $this->candidate($reference, 'Usang');
        $response = $this->approve($first);
        $this->assertSame(200, $response->getStatusCode(), $response->getContent());
        $this->assertSame('Baru', $reference->fresh()->matched_name);
        $this->assertSame(1, $reference->fresh()->revision);
        $this->assertSame('Lama', $first->fresh()->previous_snapshot['matched_name']);
        $this->assertSame('approved', $first->fresh()->status);
        $this->assertSame(400, $this->approve($second)->getStatusCode());
        $this->assertSame('Baru', $reference->fresh()->matched_name);
        $this->assertSame((int) $reference->id, (int) DB::table('product_reference_map')->where('product_id', 'P1')->value('fragrance_reference_id'));
    }

    public function testRejectedCandidateDoesNotChangeActiveReference()
    {
        $reference = $this->reference()->fresh();
        $candidate = $this->candidate($reference);
        $response = (new CandidateTestController)->rejectCandidate(new Request(['id' => $candidate->id]));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('rejected', $candidate->fresh()->status);
        $this->assertSame('Lama', $reference->fresh()->matched_name);
        $this->assertSame(0, $reference->fresh()->revision);
        $this->assertSame(400, $this->approve($candidate)->getStatusCode());
    }

    public function testChangedProductCannotBeMapped()
    {
        $reference = $this->reference()->fresh();
        $candidate = $this->candidate($reference);
        DB::table('master_sub_brand_references')->where('id', 1)->update(['name' => 'Varian lain']);
        $this->assertSame(400, $this->approve($candidate)->getStatusCode());
        $this->assertSame('Lama', $reference->fresh()->matched_name);
        $this->assertSame('pending', $candidate->fresh()->status);
        $this->assertSame(0, DB::table('product_reference_map')->count());
    }

    public function testNewResultIsStagedWithoutChangingVerifiedReference()
    {
        $reference = $this->reference()->fresh();
        $result = (new CandidateTestController)->stage(new CandidateTestDriver($this->payload('Baru')));
        $this->assertFalse($result['error']);
        $this->assertSame('Lama', $reference->fresh()->matched_name);
        $this->assertSame(FragranceReference::STATUS['VERIFIED'], (int) $reference->fresh()->status);
        $candidate = EnrichmentCandidate::first();
        $this->assertSame('Baru', $candidate->payload['match']['matched_name']);
        $this->assertSame(0, DB::table('product_reference_map')->count());
    }

    public function testFirstCandidateIsOnlyMappedAfterApproval()
    {
        (new CandidateTestController)->stage(new CandidateTestDriver($this->payload('Baru')));
        $candidate = EnrichmentCandidate::first();
        $reference = FragranceReference::first();
        $this->assertNull($reference->match_status);
        $this->assertSame(0, DB::table('product_reference_map')->count());
        $this->assertSame(200, $this->approve($candidate)->getStatusCode());
        $this->assertSame('Baru', $reference->fresh()->matched_name);
        $this->assertSame(1, DB::table('product_reference_map')->count());
    }

    public function testRepeatedNotesDoNotBreakApproval()
    {
        $reference = $this->reference()->fresh();
        $candidate = $this->candidate($reference);
        $data = $candidate->payload;
        $data['notes']['top'] = ['Musk', 'Musk'];
        $data['notes']['base'] = ['Musk'];
        $candidate->payload = $data;
        $candidate->save();
        $this->assertSame(200, $this->approve($candidate)->getStatusCode());
        $this->assertSame(2, DB::table('fragrance_reference_notes')->count());
    }

    public function testReferenceChangedDuringProviderCallMakesCandidateStale()
    {
        $reference = $this->reference()->fresh();
        $driver = new CandidateTestDriver($this->payload('Baru'), function () use ($reference) {
            DB::table('fragrance_references')->where('id', $reference->id)->update(['revision' => 1]);
        });
        (new CandidateTestController)->stage($driver);
        $candidate = EnrichmentCandidate::first();
        $this->assertSame(0, $candidate->base_revision);
        $this->assertSame(400, $this->approve($candidate)->getStatusCode());
        $this->assertSame('Lama', $reference->fresh()->matched_name);
    }

    public function testApprovalRollsBackIfApplyingNotesFails()
    {
        $reference = $this->reference()->fresh();
        $candidate = $this->candidate($reference);
        Schema::drop('fragrance_reference_notes');
        try {
            $this->approve($candidate);
            $this->fail('Persetujuan seharusnya gagal saat penyimpanan notes gagal.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame('Lama', $reference->fresh()->matched_name);
            $this->assertSame(0, $reference->fresh()->revision);
            $this->assertSame('pending', $candidate->fresh()->status);
            $this->assertSame(0, DB::table('product_reference_map')->count());
        }
    }

    public function testCandidateRequiresDistinctSources()
    {
        $reference = $this->reference()->fresh();
        $candidate = $this->candidate($reference);
        $request = new Request(['id' => $candidate->id, 'sources' => ['https://example.com/a', 'https://example.com/a']]);
        $this->assertSame(400, (new CandidateTestController)->approveCandidate($request)->getStatusCode());
        $this->assertSame('Lama', $reference->fresh()->matched_name);
    }
}

class CandidateTestController extends EnrichmentController
{
    protected function checkAccess(Request $request)
    {
        return true;
    }

    public function stage($driver)
    {
        return $this->enrichReference($driver, [
            'ref_key' => 'brand--parfum', 'brand' => 'Brand', 'searah' => 'Parfum',
            'products' => [['id' => 'P1', 'description' => 'Musk']],
        ]);
    }
}

class CandidateTestDriver
{
    private $payload;
    private $duringRequest;

    public function __construct(array $payload, $duringRequest = null)
    {
        $this->payload = $payload;
        $this->duringRequest = $duringRequest;
    }

    public function name()
    {
        return 'test';
    }

    public function enrich($brand, $seearah, $notes)
    {
        if ($this->duringRequest) {
            call_user_func($this->duringRequest);
        }

        return ['success' => true, 'model' => 'test', 'use_search' => false, 'http_status' => 200, 'error' => null, 'raw' => '{}', 'data' => $this->payload];
    }
}
