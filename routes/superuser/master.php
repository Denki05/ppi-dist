<?php

Route::group([
    // 'middleware' => ['role:Developer|SuperAdmin|Admin|Superuser','auth:superuser'],
    'middleware' => ['auth:superuser'],
    'as' => 'master.',
    'prefix' => '/master',
    'namespace' => 'Master'
], function () {

    Route::group(['as' => 'company.', 'prefix' => '/company'], function () {
        Route::get('/', 'CompanyController@show')->name('show');
        Route::get('/edit', 'CompanyController@edit')->name('edit');
        Route::put('/update', 'CompanyController@update')->name('update');
    });

    Route::group(['as' => 'branch_office.', 'prefix' => '/branch_office'], function () {
        Route::get('/import_template', 'BranchOfficeController@import_template')->name('import_template');
        Route::post('/import', 'BranchOfficeController@import')->name('import');
        Route::get('/export', 'BranchOfficeController@export')->name('export');
    });
    Route::resource('branch_office', 'BranchOfficeController');

    Route::group(['as' => 'warehouse.', 'prefix' => '/warehouse'], function () {
        Route::get('/import_template', 'WarehouseController@import_template')->name('import_template');
        Route::post('/import', 'WarehouseController@import')->name('import');
        Route::get('/export', 'WarehouseController@export')->name('export');
    });
    Route::resource('warehouse', 'WarehouseController');

    Route::group(['as' => 'product.', 'prefix' => '/product'], function () {
       
        Route::get('/import_template', 'ProductController@import_template')->name('import_template');
        Route::post('/import', 'ProductController@import')->name('import');
        Route::get('/export', 'ProductController@export')->name('export');
        Route::post('/getcategory', 'ProductController@getcategory')->name('getcategory');
        Route::post('/delete_multiple', 'ProductController@destroyMultiple')->name('delete_multiple');
        Route::get('/cetak', 'ProductController@cetak')->name('cetak');
        Route::post('/cetak/pdf', 'ProductController@cetakPdf')->name('pdf');
        Route::post('/update_cost/{child_id}', 'ProductController@update_cost')->name('update_cost');
        Route::get('/print_product', 'ProductController@print_product')->name('print_product');
        Route::post('/get_category', 'ProductController@get_category')->name('get_category');
        Route::get('/update_category_type_pack', 'ProductController@update_category_type_pack')->name('update_category_type_pack');
        Route::get('/pageReport', 'ProductController@pageReport')->name('pageReport');
        Route::get('/json2', 'ProductController@json2')->name('json2');
        Route::get('/print_product_material', 'ProductController@print_product_material')->name('print_product_material');
        Route::get('/inactiveStatus/{id}', 'ProductController@inactiveStatus')->name('inactiveStatus');
        Route::get('/activeStatus/{id}', 'ProductController@activeStatus')->name('activeStatus');
        Route::post('/update_ratio', 'ProductController@update_ratio')->name('update_ratio');
        Route::get('/update_ratio_template', 'ProductController@update_ratio_template')->name('update_ratio_template');
        Route::post('/update_on_order/{id}', 'ProductController@update_on_order')->name('update_on_order');
        Route::post('/duplicate_iva', 'ProductController@duplicateIva')->name('duplicate_iva');

        Route::group(['as' => 'min_stock.'], function () {
            Route::get('/{id}/min_stock/create', 'ProductMinStockController@create')->name('create');
            Route::post('/{id}/min_stock', 'ProductMinStockController@store')->name('store');
            Route::get('/{id}/min_stock/{min_stock_id}/edit', 'ProductMinStockController@edit')->name('edit');
            Route::put('/{id}/min_stock/{min_stock_id}', 'ProductMinStockController@update')->name('update');
            Route::delete('/{id}/min_stock/{min_stock_id}', 'ProductMinStockController@destroy')->name('destroy');
        });

        Route::group(['as' => 'product_pack.'], function () {
            Route::get('/{id}/product_pack/create', 'ProductPackController@create')->name('create');
            Route::post('/{id}/product_pack', 'ProductPackController@store')->name('store');
            Route::get('/{id}/product_pack/{pack_id}/edit', 'ProductPackController@edit')->name('edit');
            Route::put('/{id}/product_pack/{pack_id}', 'ProductPackController@update')->name('update');
        });
    });
    Route::resource('product', 'ProductController');

    // SH Produk: sertifikasi halal (tabel bantuan untuk landing halal).
    Route::group(['as' => 'sh_produk.', 'prefix' => '/sh_produk'], function () {
        Route::get('/', 'ShProdukController@index')->name('index');
        Route::get('/data', 'ShProdukController@data')->name('data');
        Route::get('/list-cari', 'ShProdukController@listCari')->name('list_cari');
        Route::post('/upload-list', 'ShProdukController@uploadList')->name('upload_list');
        Route::post('/upload-pdf', 'ShProdukController@uploadPdf')->name('upload_pdf');
        Route::post('/run', 'ShProdukController@run')->name('run');
        Route::post('/confirm-brand-map', 'ShProdukController@confirmBrandMap')->name('confirm_brand_map');
        Route::post('/review/{id}', 'ShProdukController@review')->name('review');
        Route::post('/bulk', 'ShProdukController@bulk')->name('bulk');
        // Singapore (MUIS): import QR + upload PDF Annex A + pencocokan SG.
        Route::post('/import-qr-sg', 'ShProdukController@importQrSg')->name('import_qr_sg');
        Route::post('/upload-pdf-sg', 'ShProdukController@uploadPdfSg')->name('upload_pdf_sg');
        Route::post('/run-sg', 'ShProdukController@runSg')->name('run_sg');
        Route::get('/dokumen-sg', 'ShProdukController@dokumenSg')->name('dokumen_sg');
    });

    Route::group(['as' => 'product_category.', 'prefix' => '/product_category'], function () {
        Route::get('/import_template', 'ProductCategoryController@import_template')->name('import_template');
        Route::post('/import', 'ProductCategoryController@import')->name('import');
        Route::get('/export', 'ProductCategoryController@export')->name('export');
        Route::post('/getproductcategory', 'ProductCategoryController@getproductcategory')->name('getproductcategory');

        Route::group(['as' => 'type.'], function() {
            // Route::get('/{id}/type', 'ProductCategoryTypeController@manage')->name('manage');
            // Route::post('/{id}/type', 'ProductCategoryTypeController@add')->name('add');
            // Route::get('/{id}/type/{type_id}/remove', 'ProductCategoryTypeController@remove')->name('remove');
            
        });
    });
    Route::resource('product_category', 'ProductCategoryController');

    Route::group(['as' => 'product_type.', 'prefix' => '/product_type'], function () {
        Route::get('/import_template', 'ProductTypeController@import_template')->name('import_template');
        Route::post('/import', 'ProductTypeController@import')->name('import');
        Route::get('/export', 'ProductTypeController@export')->name('export');

        Route::post('/delete_multiple', 'ProductTypeController@destroyMultiple')->name('delete_multiple');
    });
    Route::resource('product_type', 'ProductTypeController');

    Route::group(['as' => 'unit.', 'prefix' => '/unit'], function () {
        Route::get('/import_template', 'UnitController@import_template')->name('import_template');
        Route::post('/import', 'UnitController@import')->name('import');
        Route::get('/export', 'UnitController@export')->name('export');
    });
    Route::resource('unit', 'UnitController');

    Route::group(['as' => 'customer.', 'prefix' => '/customer'], function () {
        Route::get('/import_template', 'CustomerController@import_template')->name('import_template');
        Route::post('/import', 'CustomerController@import')->name('import');
        Route::get('/export', 'CustomerController@export')->name('export');
        Route::get('/export_customer', 'CustomerController@export_customer')->name('export_customer');
		Route::post('/getkabupaten', 'CustomerController@getkabupaten')->name('getkabupaten');
        Route::post('/getkecamatan', 'CustomerController@getkecamatan')->name('getkecamatan');
        Route::post('/getkelurahan', 'CustomerController@getkelurahan')->name('getkelurahan');
        Route::post('/getzipcode', 'CustomerController@getzipcode')->name('getzipcode');
        Route::post('/getcustomertype', 'CustomerController@getcustomertype')->name('getcustomertype');
        Route::post('/delete_multiple', 'CustomerController@destroyMultiple')->name('delete_multiple');
        Route::get('/gps_maps', 'CustomerController@gpsEditor')->name('gps_maps');
        Route::get('/gps_maps/json', 'CustomerController@gpsEditorJson')->name('gps_maps.json');
        Route::post('/gps_maps/update', 'CustomerController@gpsEditorUpdate')->name('gps_maps.update');
        // Alias lama, dipertahankan agar view/cache lama yang masih memakai nama gps_editor.* tidak error.
        Route::get('/gps_editor', 'CustomerController@gpsEditor')->name('gps_editor');
        Route::get('/gps_editor/json', 'CustomerController@gpsEditorJson')->name('gps_editor.json');
        Route::post('/gps_editor/update', 'CustomerController@gpsEditorUpdate')->name('gps_editor.update');
        Route::get('/update_pic', 'CustomerController@update_pic')->name('update_pic');
        Route::get('/changeStatusActive/{id}', 'CustomerController@changeStatusActive')->name('changeStatusActive');
        Route::get('/changeStatusInactive/{id}', 'CustomerController@changeStatusInactive')->name('changeStatusInactive');
        Route::get('/changeExistenceEnable/{id}', 'CustomerController@changeExistenceEnable')->name('changeExistenceEnable');
        Route::get('/changeExistenceDisabled/{id}', 'CustomerController@changeExistenceDisabled')->name('changeExistenceDisabled');
        Route::get('/getApiData', 'CustomerController@getApiData')->name('getApiData');

        Route::group(['as' => 'other_address.', 'prefix' => '/customer'], function () {
            Route::get('/{id}/other_address/create', 'CustomerOtherAddressController@create')->name('create');
            Route::post('/{id}/other_address', 'CustomerOtherAddressController@store')->name('store');
            Route::get('/{id}/other_address/{address_id}/edit', 'CustomerOtherAddressController@edit')->name('edit');
            Route::put('/{id}/other_address/{address_id}', 'CustomerOtherAddressController@update')->name('update');
            Route::delete('/{id}/other_address/{address_id}', 'CustomerOtherAddressController@destroy')->name('destroy');
            Route::post('/other_address/getkabupaten', 'CustomerOtherAddressController@getkabupaten')->name('getkabupaten');
            Route::post('/other_address/getkecamatan', 'CustomerOtherAddressController@getkecamatan')->name('getkecamatan');
            Route::post('/other_address/getkelurahan', 'CustomerOtherAddressController@getkelurahan')->name('getkelurahan');
            Route::post('/other_address/getzipcode', 'CustomerOtherAddressController@getzipcode')->name('getzipcode');
            Route::post('/other_address/updateLastYearOrder', 'CustomerOtherAddressController@updateLastYearOrder')->name('updateLastYearOrder');
        });

        Route::group(['as' => 'contact.'], function() {
            Route::get('/{id}/contact', 'CustomerContactController@manage')->name('manage');
            Route::post('/{id}/contact', 'CustomerContactController@add')->name('add');
            Route::get('/{id}/contact/{contact_id}/remove', 'CustomerContactController@remove')->name('remove');
        });
    });
    Route::resource('customer', 'CustomerController');

    Route::group(['as' => 'customer_category.', 'prefix' => '/customer_category'], function () {
        Route::get('/import_template', 'CustomerCategoryController@import_template')->name('import_template');
        Route::post('/import', 'CustomerCategoryController@import')->name('import');
        Route::get('/export', 'CustomerCategoryController@export')->name('export');

        Route::group(['as' => 'type.'], function() {
            Route::get('/{id}/type', 'CustomerCategoryTypeController@manage')->name('manage');
            Route::post('/{id}/type', 'CustomerCategoryTypeController@add')->name('add');
            Route::get('/{id}/type/{type_id}/remove', 'CustomerCategoryTypeController@remove')->name('remove');
        });
    });
    Route::resource('customer_category', 'CustomerCategoryController');

    Route::group(['as' => 'customer_type.', 'prefix' => '/customer_type'], function () {
        Route::get('/import_template', 'CustomerTypeController@import_template')->name('import_template');
        Route::post('/import', 'CustomerTypeController@import')->name('import');
        Route::get('/export', 'CustomerTypeController@export')->name('export');
    });
    Route::resource('customer_type', 'CustomerTypeController');

    Route::group(['as' => 'brand_reference.', 'prefix' => '/brand_reference'], function () {
        Route::get('/import_template', 'BrandReferenceController@import_template')->name('import_template');
        Route::post('/import', 'BrandReferenceController@import')->name('import');
        Route::get('/export', 'BrandReferenceController@export')->name('export');
    });
    Route::resource('brand_reference', 'BrandReferenceController');

    Route::group(['as' => 'sub_brand_reference.', 'prefix' => '/sub_brand_reference'], function () {
        Route::get('/import_template', 'SubBrandReferenceController@import_template')->name('import_template');
        // Route::post('/import', 'SubBrandReferenceController@import')->name('import');
        Route::post('/import/{id}', 'SubBrandReferenceController@import')->name('import');
        Route::get('/export', 'SubBrandReferenceController@export')->name('export');
        Route::get('/edit_image/{id}', 'SubBrandReferenceController@edit_image')->name('edit_image');
        Route::post('/update_image/{id}', 'SubBrandReferenceController@update_image')->name('update_image');
        Route::post('/getSearahData', 'SubBrandReferenceController@getSearahData')->name('getSearahData');
    });
    Route::resource('sub_brand_reference', 'SubBrandReferenceController');

    Route::group(['as' => 'question.', 'prefix' => '/question'], function () {
        Route::get('/import_template', 'QuestionController@import_template')->name('import_template');
        Route::post('/import', 'QuestionController@import')->name('import');
        Route::get('/export', 'QuestionController@export')->name('export');
    });
    Route::resource('question', 'QuestionController');

    Route::group(['as' => 'contact.', 'prefix' => '/contact'], function () {
        Route::get('/import_template', 'ContactController@import_template')->name('import_template');
        Route::post('/import/{id}', 'ContactController@import')->name('import');
        Route::get('/export', 'ContactController@export')->name('export');
        Route::get('/get_store', 'ContactController@get_store')->name('get_store');
        Route::get('/get_member', 'ContactController@get_member')->name('get_member');
        Route::get('/get_vendor', 'ContactController@get_vendor')->name('get_vendor');
    });
    Route::resource('contact', 'ContactController');

    Route::group(['as' => 'vendor.', 'prefix' => '/vendor'], function () {
        Route::get('/import_template', 'VendorController@import_template')->name('import_template');
        Route::post('/import', 'VendorController@import')->name('import');
        Route::get('/export', 'VendorController@export')->name('export');

        Route::group(['as' => 'contact.'], function() {
            Route::get('/{id}/contact', 'VendorContactController@manage')->name('manage');
            Route::post('/{id}/contact', 'VendorContactController@add')->name('add');
            Route::get('/{id}/contact/{contact_id}/remove', 'VendorContactController@remove')->name('remove');
        });

        Route::group(['as' => 'detail.'], function () {
            Route::get('{id}/detail/create', 'VendorDetailController@create')->name('create');
            Route::post('{id}/detail', 'VendorDetailController@store')->name('store');
            Route::get('{id}/detail/{detail_id}/edit', 'VendorDetailController@edit')->name('edit');
            Route::put('{id}/detail/{detail_id}', 'VendorDetailController@update')->name('update');
            // Route::delete('{id}/detail/{detail_id}', 'VendorDetailController@destroy')->name('destroy');
            // Route::post('/detail/bulk_delete', 'VendorDetailController@bulk_delete')->name('bulk_delete');
        });
    });
    Route::resource('vendor', 'VendorController');

    Route::group(['as' => 'ekspedisi.', 'prefix' => '/ekspedisi'], function () {
        Route::get('/import_template', 'EkspedisiController@import_template')->name('import_template');
        Route::post('/import', 'EkspedisiController@import')->name('import');
        Route::get('/export', 'EkspedisiController@export')->name('export');
    });
    Route::resource('ekspedisi', 'EkspedisiController');

    Route::group(['as' => 'dokumen.', 'prefix' => '/dokumen'], function () {
        // Route::get('/import_template', 'EkspedisiController@import_template')->name('import_template');
        // Route::post('/import', 'EkspedisiController@import')->name('import');
        // Route::get('/export', 'EkspedisiController@export')->name('export');
		Route::post('/getstore', 'DokumenController@getstore')->name('getstore');

    });
    Route::resource('dokumen', 'DokumenController');

    Route::group(['as' => 'customer_other_address.', 'prefix' => '/customer_other_address'], function () {
        Route::post('/getkabupaten', 'CustomerOtherAddressController@getkabupaten')->name('getkabupaten');
        Route::post('/getkecamatan', 'CustomerOtherAddressController@getkecamatan')->name('getkecamatan');
        Route::post('/getkelurahan', 'CustomerOtherAddressController@getkelurahan')->name('getkelurahan');
        Route::post('/getzipcode', 'CustomerOtherAddressController@getzipcode')->name('getzipcode');
        Route::get('/import_template', 'CustomerOtherAddressController@import_template')->name('import_template');
        Route::post('/import', 'CustomerOtherAddressController@import')->name('import');
        Route::get('/{id}/inactive_member', 'CustomerOtherAddressController@inactive_member')->name('inactive_member');
        Route::get('/{id}/active_member', 'CustomerOtherAddressController@active_member')->name('active_member');
        Route::get('/{id}/disabled_member', 'CustomerOtherAddressController@disabled_member')->name('disabled_member');
        Route::get('/{id}/enabled_member', 'CustomerOtherAddressController@enabled_member')->name('enabled_member');
        Route::get('/export', 'CustomerOtherAddressController@export')->name('export');
        Route::get('/import_template2', 'CustomerOtherAddressController@import_template2')->name('import_template2');
        Route::post('/import2', 'CustomerOtherAddressController@import2')->name('import2');
        Route::post('/import2/preview', 'CustomerOtherAddressController@import2_preview')->name('import2_preview');
    });
    Route::resource('customer_other_address', 'CustomerOtherAddressController');

    Route::group(['as' => 'customer_contact.', 'prefix' => '/customer_contact'], function () {
        Route::get('/import_template', 'CustomerContactController@import_template')->name('import_template');
        Route::post('/import', 'CustomerContactController@import')->name('import');
        Route::get('/export', 'CustomerContactController@export')->name('export');
        Route::post('/getstore', 'CustomerContactController@getstore')->name('getstore');
    });
    Route::resource('customer_contact', 'CustomerContactController');

    Route::group(['as' => 'brand_lokal.', 'prefix' => '/brand_lokal'], function () {
        // Route::get('/import_template', 'BrandReferenceController@import_template')->name('import_template');
        // Route::post('/import', 'BrandReferenceController@import')->name('import');
        // Route::get('/export', 'BrandReferenceController@export')->name('export');
    });
    Route::resource('brand_lokal', 'BrandLokalController');

    Route::group(['as' => 'mitra.', 'prefix' => '/mitra'], function () {
        Route::get('/add_customer/{id}', 'MitraController@add_customer')->name('add_customer');
        Route::post('/store_customer', 'MitraController@store_customer')->name('store_customer');
        Route::get('/getCustomers/{id}', 'MitraController@getCustomers')->name('getCustomers');
        Route::get('/template_setting_mitra', 'MitraController@template_setting_mitra')->name('template_setting_mitra');
        Route::post('/setting_saldo_import', 'MitraController@setting_saldo_import')->name('setting_saldo_import');
        Route::get('/show/{id}', 'MitraController@show')->name('show');
    });
    Route::resource('mitra', 'MitraController');

    Route::group(['as' => 'product_project_print.', 'prefix' => '/product_project_print'], function () {
        Route::get('/import_template', 'ProductProjectPrintController@import_template')->name('import_template');
        Route::post('/import', 'ProductProjectPrintController@import')->name('import');
        Route::get('/print', 'ProductProjectPrintController@print')->name('print');
    });
    Route::resource('product_project_print', 'ProductProjectPrintController');
});