<?php

namespace Tests\Unit;

use App\Enrichment\Services\NotesParser;
use App\Enrichment\Services\ResultValidator;
use App\Enrichment\Services\SearahParser;
use PHPUnit\Framework\TestCase;

class EnrichmentServicesTest extends TestCase
{
    public function testFlatNotesPreserveNoteNames()
    {
        $parsed = NotesParser::parse('Coconut, Cascalone, Sand, Solar Notes, Sea Salt');

        $this->assertSame(['Coconut', 'Cascalone', 'Sand', 'Solar Notes', 'Sea Salt'], $parsed['flat']);
    }

    public function testNotesSectionsCanBeSeparatedByCommas()
    {
        $parsed = NotesParser::parse('Top Notes : Musk, Raspberry, Middle Notes : Jasmine, Base Notes, Amber, Patchouli');

        $this->assertSame(['Musk', 'Raspberry'], $parsed['top']);
        $this->assertSame(['Jasmine'], $parsed['middle']);
        $this->assertSame(['Amber', 'Patchouli'], $parsed['base']);
    }

    public function testConcentrationUsesValidatorCanonicalValue()
    {
        $this->assertSame('Extrait', SearahParser::parseConcentration('Extrait de Parfum'));
    }

    public function testMissingIdentityCannotPassAsFound()
    {
        $data = $this->result();
        $data['match']['matched_name'] = null;

        $this->assertFalse(ResultValidator::evaluate($data)['ok']);
    }

    public function testFoundWithoutNotesIsRejected()
    {
        $data = $this->result();
        $data['notes'] = ['top' => [], 'middle' => [], 'base' => []];
        $result = ResultValidator::evaluate($data);

        $this->assertFalse($result['ok']);
        $this->assertContains('notes kosong: match.status = found harus memiliki minimal satu notes, atau gunakan ambiguous', $result['errors']);
    }

    public function testFoundWithSingleNotePasses()
    {
        $data = $this->result();
        $data['notes'] = ['top' => ['Bergamot'], 'middle' => [], 'base' => []];

        $this->assertTrue(ResultValidator::evaluate($data)['ok']);
    }

    public function testDuplicateSourcesAndMissingReferenceRequireReview()
    {
        $data = $this->result();
        $data['verification']['sources'] = [['url' => 'https://example.com/a'], ['url' => 'https://example.com/a']];
        $data['verification']['cross_check']['reference_notes_status'] = 'no_reference';
        $data['notes'] = ['top' => ['Bergamot'], 'middle' => [], 'base' => []];
        $result = ResultValidator::evaluate($data);

        $this->assertTrue($result['ok']);
        $this->assertContains('Sumber lemah (kurang dari 2 URL berbeda)', $result['review_reasons']);
        $this->assertContains('cross-check notes internal: no_reference', $result['review_reasons']);
    }

    public function testProviderReviewFlagIsPreserved()
    {
        $data = $this->result();
        $data['verification']['needs_review'] = true;

        $this->assertContains('Hasil provider memerlukan review', ResultValidator::evaluate($data)['review_reasons']);
    }

    public function testInvalidSourceSchemeIsRejected()
    {
        $data = $this->result();
        $data['verification']['sources'] = [['url' => 'javascript://example.com/test']];

        $this->assertFalse(ResultValidator::evaluate($data)['ok']);
    }

    private function result()
    {
        return [
            'input' => ['brand' => 'Brand', 'searah' => 'Nama'],
            'match' => ['status' => 'found', 'matched_name' => 'Nama', 'matched_brand' => 'Brand'],
            'derived_tags' => ['mood' => [], 'season' => [], 'time_of_day' => [], 'is_inferred' => true],
            'verification' => [
                'confidence' => 'high',
                'sources' => [['url' => 'https://example.com/a'], ['url' => 'https://example.org/b']],
                'cross_check' => ['reference_notes_status' => 'match'],
                'needs_review' => false,
            ],
        ];
    }
}
