<?php

namespace App\Entities\Master;

use Illuminate\Database\Eloquent\Model;

class ProductDocument extends Model
{
    protected $table = 'product_documents';

    protected $fillable = [
        'slot_key',
        'brand',
        'doc_type',
        'folder_path',
        'drive_file_id',
        'filename',
        'mime',
        'size',
        'checksum',
        'version',
        'is_active',
        'uploaded_by',
        'notes',
        'deleted_reason',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'size' => 'integer',
        'version' => 'integer',
    ];

    public function uploadedBy()
    {
        return $this->belongsTo('App\Entities\Account\Superuser', 'uploaded_by', 'id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSlot($query, $slotKey)
    {
        return $query->where('slot_key', $slotKey);
    }
}
