<?php

namespace App\Entities\Master;

use App\Entities\Model;

class ProductBatch extends Model
{
    protected $table = 'product_batches';

    protected $fillable = [
        'product_id',
        'no_batch',
        'no_batch_raw',
        'expired_date',
        'received_at',
        'source_receiving_id',
        'status',
    ];

    protected $casts = [
        'expired_date' => 'date',
        'received_at' => 'date',
        'status' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function documents()
    {
        return $this->hasMany(ProductCoaMsdsDocument::class, 'batch_id', 'id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
