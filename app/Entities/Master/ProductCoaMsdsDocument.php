<?php

namespace App\Entities\Master;

use App\Entities\Model;

class ProductCoaMsdsDocument extends Model
{
    protected $table = 'product_coa_msds_documents';

    protected $fillable = [
        'product_id',
        'batch_id',
        'doc_type',
        'file_path',
        'original_name',
        'mime',
        'size',
        'checksum',
        'version',
        'is_active',
        'uploaded_by',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'size' => 'integer',
        'version' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function batch()
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id', 'id');
    }

    public function uploadedBy()
    {
        return $this->belongsTo('App\Entities\Account\Superuser', 'uploaded_by', 'id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFor($query, $productId, $batchId, $docType)
    {
        return $query->where('product_id', $productId)
            ->where('batch_id', $batchId)
            ->where('doc_type', $docType);
    }
}
