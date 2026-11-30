<?php

namespace App\Entities\Enrichment;

use App\Entities\Model;

class EnrichmentCandidate extends Model
{
    protected $table = 'enrichment_candidates';

    protected $fillable = [
        'fragrance_reference_id', 'enrichment_log_id', 'base_revision', 'status',
        'payload', 'validation', 'products', 'previous_snapshot', 'reviewed_sources', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'validation' => 'array',
        'products' => 'array',
        'previous_snapshot' => 'array',
        'reviewed_sources' => 'array',
        'reviewed_at' => 'datetime',
        'base_revision' => 'integer',
    ];

    public function reference()
    {
        return $this->belongsTo(FragranceReference::class, 'fragrance_reference_id');
    }

    public function log()
    {
        return $this->belongsTo(EnrichmentLog::class, 'enrichment_log_id');
    }
}
