<?php

Route::group(['as' => 'utility.', 'prefix' => '/utility'], function () {
    // Endpoint polling maintenance: bisa diakses SEMUA user login
    // (tanpa batasan role) agar user online langsung diberi tahu.
    // Termasuk dalam $except CheckForMaintenanceMode.
    Route::get('/settings/maintenance-status', 'Utility\SettingController@maintenanceStatus')
        ->middleware(['auth:superuser'])
        ->name('settings.maintenanceStatus');

    Route::group(['middleware' => ['role:Developer|SuperAdmin', 'auth:superuser'], 'as' => 'settings.', 'prefix' => '/settings'], function () {
        Route::get('/', 'Utility\SettingController@index')->name('index');
        Route::post('/website', 'Utility\SettingController@website')->name('website');
        Route::get('/toggleMaintenanceMode', 'Utility\SettingController@toggleMaintenanceMode')
            ->name('toggleMaintenanceMode');
        Route::get('/backupDatabase', 'Utility\SettingController@backupDatabase')->name('backupDatabase');

        // ✅ Email Routes
        Route::group(['prefix' => 'emails', 'as' => 'emails.'], function () {
            Route::get('/index', 'Utility\MailController@index')->name('index');
            Route::get('/create', 'Utility\MailController@create')->name('create');
            Route::post('/sendEmail', 'Utility\MailController@sendEmail')->name('sendEmail');
        });
    });

    Route::get('/indonesian_teritory', function () {
        return view('superuser.utility.indonesian_teritory');
    })->middleware(['role:Developer|SuperAdmin', 'auth:superuser'])->name('indonesian_teritory');

    // Dokumen PL / PD: menu Utilitas dengan izin per-user (setting_user_menu),
    // tanpa memberi akses ke menu Master Product.
    Route::group([
        'middleware' => ['auth:superuser'],
        'as' => 'product_document.',
        'prefix' => '/product-document',
    ], function () {
        Route::get('/', 'Utility\ProductDocumentController@index')->name('index');
        Route::get('/status', 'Utility\ProductDocumentController@status')->name('status');
        Route::post('/upload', 'Utility\ProductDocumentController@upload')->name('upload');
        Route::get('/{slot_key}/history', 'Utility\ProductDocumentController@history')->name('history');
        Route::get('/{slot_key}/file', 'Utility\ProductDocumentController@downloadFile')->name('file');
        Route::get('/{id}/download', 'Utility\ProductDocumentController@download')->name('download');
    });

    // Dokumen COA/MSDS per produk per batch: menu Utilitas dengan izin
    // per-user (setting_user_menu), file di storage privat modul transaksi.
    Route::group([
        'middleware' => ['auth:superuser'],
        'as' => 'product_coa_msds.',
        'prefix' => '/product-coa-msds',
    ], function () {
        Route::get('/', 'Utility\ProductCoaMsdsController@index')->name('index');
        Route::get('/status', 'Utility\ProductCoaMsdsController@status')->name('status');
        Route::get('/brands', 'Utility\ProductCoaMsdsController@brands')->name('brands');
        Route::get('/products', 'Utility\ProductCoaMsdsController@products')->name('products');
        // product_id dikirim via query/body (bukan path) karena master_products.id
        // varchar dan bisa mengandung '/' (mis. '10676/1').
        Route::get('/product', 'Utility\ProductCoaMsdsController@product')->name('product');
        Route::post('/product/sync-batches', 'Utility\ProductCoaMsdsController@syncBatches')->name('sync_batches');
        Route::post('/product/save-batch', 'Utility\ProductCoaMsdsController@saveBatch')->name('save_batch');
        Route::post('/product/batch-status', 'Utility\ProductCoaMsdsController@batchStatus')->name('batch_status');
        Route::post('/product/upload', 'Utility\ProductCoaMsdsController@upload')->name('upload');
        Route::get('/history', 'Utility\ProductCoaMsdsController@history')->name('history');
        Route::get('/documents/{documentId}/download', 'Utility\ProductCoaMsdsController@download')->name('download');
    });
});