<?php

use Illuminate\Http\Request;
use App\Http\Controllers\ApiCustomerController;
use App\Http\Controllers\ApiInvoiceController;
use App\Http\Controllers\ProductAssetsController;
use App\Http\Controllers\Api\PickerApiController;
use App\Http\Controllers\Api\AoSalesOrderApiController;
use App\Http\Controllers\Api\WmsAuthController;
use App\Http\Controllers\ReportRequestController;

Route::get('customers', [ApiCustomerController::class, 'getApiDataCustomer']);
Route::get('listMarketNasional', [ApiCustomerController::class, 'getListMarketNasional']);
Route::get('customers/show/{id}', [ApiCustomerController::class, 'getApiCustomerDetail']);
Route::get('productProspek', [ApiCustomerController::class, 'getProductProspek']);
Route::get('productExisting', [ApiCustomerController::class, 'getProductExisting']);
Route::get('products', [ApiCustomerController::class, 'getApiDataProduct']);
Route::get('brands', [ApiCustomerController::class, 'getApiDataBrand']);
Route::get('invoices', [ApiInvoiceController::class, 'getApiData']);
Route::get('categories', [ApiCustomerController::class, 'getApiDataCategoryProduct']);
Route::get('product-assets', [ProductAssetsController::class, 'index']);

// Direktori user untuk login modul AO (pengganti endpoint trial yang hilang)
Route::group(['middleware' => 'user.apikey'], function () {
    Route::get('superusers', [\App\Http\Controllers\Api\ApiUserController::class, 'index']);
    Route::get('superusers/{id}', [\App\Http\Controllers\Api\ApiUserController::class, 'show']);
    // Pencarian customer untuk form estimate AO
    Route::get('customers/search/name', [\App\Http\Controllers\Api\ApiCustomerSearchController::class, 'searchByName']);
    // Detail satu outlet untuk penilaian hak akses (read-only SM)
    Route::get('customers/detail/{id}', [\App\Http\Controllers\Api\ApiCustomerSearchController::class, 'detail'])
        ->where('id', '[A-Za-z0-9._-]{1,60}');
    // Daftar market ber-scope untuk menu Customer AO
    Route::get('customers/market', [\App\Http\Controllers\Api\ApiCustomerSearchController::class, 'marketList']);
    // Titik koordinat customer (per member) untuk Visit Light
    Route::get('customers/geo/list', [\App\Http\Controllers\Api\ApiCustomerGeoController::class, 'list']);
});

// === Sinkronisasi user dari trans (master) -> trial (pusat user) ===
// Dijalankan oleh trans via UserSyncService; dieksekusi di server trial.
Route::group(['prefix' => 'superusers', 'middleware' => 'trial.sync'], function () {
    Route::post('/sync', [\App\Http\Controllers\Api\UserSyncController::class, 'upsert']);
});

// === API khusus modul AO (sys-af) untuk fitur Add SO Awal ===
Route::group(['prefix' => 'ao/so-awal', 'middleware' => 'ao.apikey'], function () {
    Route::get('/brands', [AoSalesOrderApiController::class, 'brands']);
    Route::get('/products', [AoSalesOrderApiController::class, 'products']);
    Route::get('/kemasan', [AoSalesOrderApiController::class, 'kemasan']);
    Route::get('/customer-categories', [AoSalesOrderApiController::class, 'customerCategories']);
    Route::get('/next-code', [AoSalesOrderApiController::class, 'nextCode']);
    // Sinkron dua arah: import transaksi->AO (pull) + delete sync AO->transaksi
    Route::get('/list', [AoSalesOrderApiController::class, 'list']);
    Route::get('/detail/{so_code}', [AoSalesOrderApiController::class, 'detail']);
    Route::delete('/{so_code}', [AoSalesOrderApiController::class, 'destroyApi']);
    Route::post('/store', [AoSalesOrderApiController::class, 'store']);
    // Bukti chat order CASH (customer existing, tanpa pengajuan)
    Route::post('/{so_code}/bukti', [AoSalesOrderApiController::class, 'receiveOrderBukti']);
    // Revisi AO: cek status + kirim revisi (hanya jika status=3 di transaksi)
    Route::get('/status/{so_code}', [AoSalesOrderApiController::class, 'status']);
    // Total hutang customer (semua invoice ACTIVE yang belum lunas)
    Route::get('/customer-outstanding', [AoSalesOrderApiController::class, 'customerOutstanding']);
    // Dokumen selesai (DO status 6): meta, PDF nota invoice, bukti resi 1/2
    Route::get('/dokumen/{so_code}', [AoSalesOrderApiController::class, 'dokumen']);
    Route::get('/dokumen/{so_code}/invoice', [AoSalesOrderApiController::class, 'dokumenInvoice']);
    Route::get('/dokumen/{so_code}/resi/{slot}', [AoSalesOrderApiController::class, 'dokumenResi']);
    Route::post('/update', [AoSalesOrderApiController::class, 'updateFromAo']);
    // Pengajuan proforma dari modul AO (antrean verifikasi admin sales)
    Route::post('/pengajuan/receive', [AoSalesOrderApiController::class, 'receivePengajuan']);
    Route::post('/pengajuan/{estimate_number}/dokumen', [AoSalesOrderApiController::class, 'receivePengajuanDokumen']);
    Route::post('/proforma-revision', [AoSalesOrderApiController::class, 'proformaRevision']);
});

// === API Halal untuk landing halal.lsfragrance.id (hosting terpisah) ===
// Read-only, sumber = tabel bantuan halal_helpers (ID + SG).
// Preview PDF rombakan juga diserve di sini (bukan hanya web route)
// supaya landing cukup pakai satu origin API saja.
Route::group(['prefix' => 'halal', 'middleware' => 'cors.halal'], function () {
    // Daftar produk (status "Cocok" saja) + filter q / sumber / paginasi.
    Route::get('/produk', 'HalalLandingController@listProduk');
    // Autocomplete (dipakai Select2, maks 15 hasil).
    Route::get('/search', 'HalalLandingController@search');
    Route::get('/produk/{id}', 'HalalLandingController@show');
    Route::get('/produk/{id}/preview', 'HalalLandingController@preview');
    Route::options('/produk', function () {
        return response('', 204);
    });
    Route::options('/search', function () {
        return response('', 204);
    });
    Route::options('/produk/{id}', function () {
        return response('', 204);
    });
    Route::options('/produk/{id}/preview', function () {
        return response('', 204);
    });
});

/*
|--------------------------------------------------------------------------
| Picker App API Routes
|--------------------------------------------------------------------------
*/

// Rute publik untuk login
Route::post('picker/login', [PickerApiController::class, 'login']);
 
// Rute yang dilindungi Token
Route::group(['middleware' => 'picker.auth', 'prefix' => 'picker'], function () {
    Route::get('tasks/ready', [PickerApiController::class, 'getReadyTasks']);
    Route::get('tasks/{id}', [PickerApiController::class, 'getTaskDetail']);
    Route::post('tasks/{id}/pack', [PickerApiController::class, 'packTask']);
    Route::get('tasks/{id}/label', [PickerApiController::class, 'printLabel']);
});

// Request Report (dipakai modul MIS: UI -> API -> export .rpt -> return PDF)
Route::post('/request/report', [ReportRequestController::class, 'handle']);

