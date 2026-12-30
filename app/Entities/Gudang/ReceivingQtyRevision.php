<?php

namespace App\Entities\Gudang;

use Illuminate\Database\Eloquent\Model;

class ReceivingQtyRevision extends Model
{
    protected $table = 'receiving_qty_revisions';

    protected $fillable = [
        'receiving_id',
        'receiving_detail_id',
        'receiving_code',
        'product_packaging_id',
        'warehouse_id',
        'old_quantity_ri',
        'new_quantity_ri',
        'delta',
        'old_quantity_po',
        'old_selisih',
        'new_selisih',
        'old_stock',
        'new_stock',
        'reason',
        'qc_mode',
        'before_snapshot',
        'after_snapshot',
        'requested_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'before_snapshot' => 'array',
        'after_snapshot' => 'array',
        'approved_at' => 'datetime',
    ];
}
