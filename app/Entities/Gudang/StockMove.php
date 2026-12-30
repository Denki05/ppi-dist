<?php

namespace App\Entities\Gudang;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockMove extends Model
{
    use SoftDeletes;

    protected $table = "gudang_move_stock";
    protected $fillable = [
    	'code_transaction',
    	'warehouse_id',
    	'product_packaging_id',
    	'stock_in',
    	'stock_out',
    	'stock_balance',
        'note',
    	'updated_by',
    	'created_by',
    	'deleted_by'
    ];

    public function warehouse(){
    	return $this->BelongsTo('App\Entities\Master\Warehouse','warehouse_id','id');
    }
    public function product_pack(){
    	return $this->BelongsTo('App\Entities\Master\Product','product_packaging_id','id');
    }
    public function getStockInAttribute($value)
    {
        return floatval($value);
    }
    public function getStockOutAttribute($value)
    {
        return floatval($value);
    }
    public function getStockBalanceAttribute($value)
    {
        return floatval($value);
    }
}
