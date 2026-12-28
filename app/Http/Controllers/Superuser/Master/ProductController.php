<?php

namespace App\Http\Controllers\Superuser\Master;

use App\DataTables\Master\ProductTable;
use App\DataTables\Master\ProductMaterialTable;
use App\Entities\Master\Product;
use App\Entities\Master\ProductPack;
use App\Entities\Master\ProductCategory;
use App\Entities\Master\ProductType;
use App\Entities\Master\ProductCategoryType;
use App\Entities\Master\ProductMinStock;
use App\Entities\Master\SubBrandReference;
use App\Entities\Master\BrandLokal;
use App\Entities\Master\Vendor;
use App\Entities\Master\VendorProduct;
use App\Entities\Master\CustomerOtherAddress;
use App\Entities\Master\Unit;
use App\Entities\Master\Packaging;
use App\Entities\Master\Warehouse;
use App\Entities\Master\Fragrantica;
use App\Exports\Master\ProductExport;
use App\Exports\Master\ProductImportTemplate;
use App\Exports\Master\ProductUpdateImportTemplate;
use App\Helper\UploadMedia;
use App\Http\Controllers\Controller;
use App\Imports\Master\ProductImport;
use App\Imports\Master\ProductUpdateImport;
use App\Repositories\MasterRepo;
use DB;
use Excel;
use Illuminate\Http\Request;
use App\Entities\Setting\UserMenu;
use Validator;
use Auth;
use PDF;
use COM;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Response;

class ProductController extends Controller
{
    public function __construct(){
        $this->route = "superuser.master.product";
        $this->user_menu = new UserMenu;
        $this->access = null;
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            $access = $this->user_menu;
            $access = $access->where('user_id',$user->id)
                             ->whereHas('menu',function($query2){
                                $query2->where('route_name',$this->route);
                             })
                             ->first();
            $this->access = $access;
            return $next($request);
        });
    }
    
    public function json(Request $request, ProductTable $datatable)
    {
        return $datatable->build($request);
    }

    public function json2(Request $request, ProductMaterialTable $datatable)
    {
        return $datatable->build($request);
    }

    public function index()
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_read == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $data['product'] = Product::get();
        $data['brand_lokal'] = BrandLokal::get();
        $data['kategori'] = ProductCategory::get();

        return view('superuser.master.product.index', $data);
    }

    public function create()
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_create == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $data['brand_ppi'] = BrandLokal::get();
        $data['category'] = ProductCategory::get();
        $data['sub_brand_references'] = MasterRepo::sub_brand_references();
        $data['units'] = Unit::get();
        $data['warehouses'] = MasterRepo::warehouses();
        $data['product_notes'] = Product::noteOptions();
        $data['gender'] = Product::GENDER;
        $data['fragrantica'] = Fragrantica::all();
        $data['factory'] = Vendor::where('type', 2)->get();
        $data['factory_optional'] = Vendor::where('type', 2)->get();
        $data['type'] = ProductType::get();
        $data['pack'] = Packaging::get();

        // dd($data['brand_ppi']);
        return view('superuser.master.product.create', $data);
    }

    public function store(Request $request)
    {
        if ($request->ajax()) {
            $failed = "";

            $validator = Validator::make($request->all(), [
                'brand_name' => 'required',
                'searah' => 'required|integer',
                'category' => 'required|integer',
                'name' => 'required|string',
                'code' => 'required|string',
                'selling_price' => 'nullable|numeric|min:0',
                'description' => 'nullable|string',
                'note' => 'nullable|array',
                'note.*' => 'nullable|string|max:50',
            ]);

            if ($validator->fails()) {
                $response['notification'] = [
                    'alert' => 'block',
                    'type' => 'alert-danger',
                    'header' => 'Error',
                    'content' => $validator->errors()->all(),
                ];
  
                return $this->response(400, $response);
            }

            if ($validator->passes()) {
                DB::beginTransaction();

                try{

                    if($request->brand_name == "Senses"){
                        $code = explode(" ", $request->code);
    
                        $product = new Product;
                        $product->id = $code[1];
                        $product->code = $request->code;
                        $product->brand_name = $request->brand_name;
                        $product->sub_brand_reference_id = $request->searah;
                        $product->category_id = $request->category;
                        $product->type_id = $request->type;
                        $product->vendor_id = $request->factory;
                        $product->vendor_optional_id = $request->optional_factory;
    
                        $product->name = $request->name;
                        $product->material_code = $request->material_code;
                        $product->material_name = $request->material_name;
                        $product->material_code_optional = $request->material_code_optional;
                        $product->material_name_optional = $request->material_name_optional;
                        $product->alias = $request->alias;
                        $product->buying_price = $request->buying_price ?? 0;
                        $product->selling_price = $request->selling_price;
                        $product->description = $request->description;
                        $product->note = $request->note;
                        $product->gender = $request->gender;
                        $product->ratio = $request->ratio;
    
                        if (!empty($request->file('image'))) {
                            $product->image = UploadMedia::image($request->file('image'), Product::$directory_image);
                        }
    
                        if (!empty($request->file('image_hd'))) {
                            $product->image_hd = UploadMedia::image($request->file('image_hd'), Product::$directory_image);
                        }
    
                        $product->status = Product::STATUS['ACTIVE'];
    
                        if ($product->save()) {

                            $warehouse = Warehouse::where('name', 'Gudang Araya')->first();

                            foreach($request->packaging as $row => $val){
                                    $child_product = new ProductPack;
                                    $child_product->id = $product->id.'-'.$val;
                                    $child_product->product_id = $product->id;
                                    $child_product->warehouse_id = $warehouse->id;
                                    $child_product->packaging_id = $val;
                                    $child_product->material_code = $request->material_code;
                                    $child_product->material_name = $request->material_name;
                                    $child_product->code = $request->code;
                                    $child_product->name = $request->name;
                                    $child_product->price = $request->selling_price;
                                    $child_product->stock = 0;
                                    $child_product->gender = $request->gender;
                                    $child_product->note = $request->note;
                                    $child_product->status = ProductPack::STATUS['ACTIVE'];
                                    $child_product->save();

                                    $min_stock = new ProductMinStock;
                                    $min_stock->product_packaging_id = $child_product->id;
                                    $min_stock->warehouse_id = $warehouse->id;
                                    $min_stock->unit_id = 1;
                                    $min_stock->quantity = 0;
                                    $min_stock->selling_price = $child_product->price;
                                    $min_stock->save();
                            }
                        }
                    }else{
                        $get_product = Product::where('id', $request->code)->first();

                        $product = new Product;
                        
                        // if($get_product === null){
                        //     $product->id = $request->code;
                        // }else{
                        //     if($get_product){
                        //         if($get_product->id === $request->code){
                        //             $product->id = $request->code.'/'.+1;
                        //             // dd($product->id);
                        //             // $response['failed'] = 'ID sudah terposting';
                        //         }else{
                        //             $product->id = $request->code;
                        //             // $response['failed'] = 'ID belum terposting';
                        //             // DD($response);
                        //         }
                        //     }
                        // }
                        if($get_product == $request->code){
                            $product->id = $request->code.'/'.+1;
                        }else{
                            $product->id = $request->code;
                        }

                        $product->code = $request->code;
                        $product->brand_name = $request->brand_name;
                        $product->sub_brand_reference_id = $request->searah;
                        $product->category_id = $request->category;
                        $product->type_id = $request->type;
                        $product->vendor_id = $request->factory;
                        $product->vendor_optional_id = $request->factory2;
    
                        $product->name = $request->name;
                        $product->material_code = $request->material_code;
                        $product->material_name = $request->material_name;
                        $product->material_code_optional = $request->material_code_optional;
                        $product->material_name_optional = $request->material_name_optional;
                        $product->alias = $request->alias;
                        $product->buying_price = $request->buying_price ?? 0;
                        $product->selling_price = $request->selling_price;
                        $product->description = $request->description;
                        $product->note = $request->note;
                        $product->gender = $request->gender;
    
                        $product->ratio = $request->ratio;
    
                        if (!empty($request->file('image'))) {
                            $product->image = UploadMedia::image($request->file('image'), Product::$directory_image);
                        }
    
                        if (!empty($request->file('image_hd'))) {
                            $product->image_hd = UploadMedia::image($request->file('image_hd'), Product::$directory_image);
                        }
    
                        $product->status = Product::STATUS['ACTIVE'];
    
                        if ($product->save()) {
    
                            $warehouse = Warehouse::where('name', 'Gudang Araya')->first();

                            foreach($request->packaging as $row => $val){
                                    $child_product = new ProductPack;
                                    $child_product->id = $product->id.'-'.$val;
                                    $child_product->product_id = $product->id;
                                    $child_product->warehouse_id = $warehouse->id;
                                    $child_product->packaging_id = $val;
                                    $child_product->material_code = $request->material_code;
                                    $child_product->material_name = $request->material_name;
                                    $child_product->code = $request->code;
                                    $child_product->name = $request->name;
                                    $child_product->price = $request->selling_price;
                                    $child_product->stock = 0;
                                    $child_product->gender = $request->gender;
                                    $child_product->note = $request->note;
                                    $child_product->status = ProductPack::STATUS['ACTIVE'];
                                    $child_product->save();
    
                                    $min_stock = new ProductMinStock;
                                    $min_stock->product_packaging_id = $child_product->id;
                                    $min_stock->warehouse_id = $warehouse->id;
                                    $min_stock->unit_id = 1;
                                    $min_stock->quantity = 0;
                                    $min_stock->selling_price = $child_product->price;
                                    $min_stock->save();
                            }
                        }
                    }

                    DB::commit();

                    $response['notification'] = [
                        'alert' => 'notify',
                        'type' => 'success',
                        'content' => 'Success',
                    ];

                    $response['redirect_to'] = route('superuser.master.product.index');

                    return $this->response(200, $response);

                }catch (\Exception $e) {
                    DD($e);
                    DB::rollback();
                    $response['notification'] = [
                        'alert' => 'block',
                        'type' => 'alert-danger',
                        'header' => 'Error',
                        'content' => "Internal Server Error",
                    ];

                    return $this->response(400, $response);
                }

                
            }
        }
    }

    public function show($id)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_read == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $decode = base64_decode($id);
        $data['product'] = Product::find($decode);

        return view('superuser.master.product.show', $data);
    }

    public function edit($id)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_update == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $decode = base64_decode($id);

        $data['product'] = Product::find($decode);

        $data['brand_references'] = MasterRepo::brand_references();
        $data['sub_brand_references'] = MasterRepo::sub_brand_references();
        $data['product_categories'] = MasterRepo::product_categories();
        $data['brand_ppi'] = BrandLokal::get();
        $data['merek'] = BrandLokal::get();
        $data['units'] = MasterRepo::units();
        $data['warehouses'] = MasterRepo::warehouses();
        $data['product_notes'] = Product::noteOptions();
        $data['vendor'] = Vendor::where('type', 2)->get();
        $data['type'] = ProductType::get();
        $data['pack'] = Packaging::get();
        
        return view('superuser.master.product.edit', $data);
    }

    public function update(Request $request, $id)
    {
        if ($request->ajax()) {
            $decode = base64_decode($id);

            $product = Product::find($decode);

            if ($product == null) {
                abort(404);
            }

            $validator = Validator::make($request->all(), [
                'brand_name' => 'required|string',
                'searah' => 'required|integer',
                'category' => 'required|integer',

                'code' => 'required|string',
                'name' => 'required|string',
                'material_code' => 'required|string',
                'material_name' => 'required|string',
                // 'alias' => 'required|string',
                // 'buying_price' => 'nullable|numeric|min:0',
                'selling_price' => 'nullable|numeric|min:0',
                // 'description' => 'nullable|string',
                'note' => 'nullable|array',
                'note.*' => 'nullable|string|max:50',

                // 'default_quantity' => 'required|numeric',
                // 'default_unit' => 'required|integer',
                // 'ratio' => 'required|string',
                // 'default_warehouse' => 'required|integer',

                'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                'image_hd' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            ]);

            if ($validator->fails()) {
                $response['notification'] = [
                    'alert' => 'block',
                    'type' => 'alert-danger',
                    'header' => 'Error',
                    'content' => $validator->errors()->all(),
                ];
  
                return $this->response(400, $response);
            }

            if ($validator->passes()) {
                DB::beginTransaction();

                try{

                    $product->brand_name = $request->brand_name;
                    $product->sub_brand_reference_id = $request->searah;
                    $product->category_id = $request->category;
                    $product->type_id = $request->type;

                    $product->code = $request->code;
                    $product->name = $request->name;
                    $product->material_code = $request->material_code;
                    $product->material_name = $request->material_name;
                    $product->alias = $request->alias;
                    $product->buying_price = $request->buying_price ?? 0;
                    $product->selling_price = $request->selling_price;
                    $product->description = $request->description;
                    $product->gender = $request->gender;
                    $product->note = $request->note;

                    $product->default_quantity = $request->default_quantity ?? null;
                    $product->ratio = $request->ratio;

                    if (!empty($request->file('image'))) {
                        if (is_file_exists(Product::$directory_image.$product->image)) {
                            remove_file(Product::$directory_image.$product->image);
                        }
                        $product->image = UploadMedia::image($request->file('image'), Product::$directory_image);
                    }

                    if (!empty($request->file('image_hd'))) {
                        if (is_file_exists(Product::$directory_image.$product->image_hd)) {
                            remove_file(Product::$directory_image.$product->image_hd);
                        }
                        $product->image_hd = UploadMedia::image($request->file('image_hd'), Product::$directory_image);
                    }

                    if ($product->save()) {

                        DB::commit();

                        $response['notification'] = [
                            'alert' => 'notify',
                            'type' => 'success',
                            'content' => 'Success',
                        ];

                        $response['redirect_to'] = route('superuser.master.product.index');

                        return $this->response(200, $response);
                    }

                }catch (\Exception $e) {
                    DD($e);
                    DB::rollback();
                    $response['notification'] = [
                        'alert' => 'block',
                        'type' => 'alert-danger',
                        'header' => 'Error',
                        'content' => "Internal Server Error",
                    ];

                    return $this->response(400, $response);
                }
            }
        }
    }

    public function destroy(Request $request, $id)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_delete == 0){
                abort(405);
            }
        }
        if ($request->ajax()) {
            $product = Product::find($id);

            if ($product === null) {
                abort(404);
            }

            // $product->status = Product::STATUS['DELETED'];
            $product->delete();

            if ($product->save()) {

                $update = ProductPack::where('product_id', $product->id)->update(['deleted_by' => Auth::id(), 'status' => 0]);
                $child = ProductPack::where('product_id', $product->id)->delete();

                $response['redirect_to'] = route('superuser.master.product.index');
                return $this->response(200, $response);
            }
        }
    }

    

    public function destroyMultiple(Request $request)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_delete == 0){
                abort(405);
            }
        }
        if ($request->ajax()) {
            if($request->method() == "POST"){
                $post = $request->all();
                DB::beginTransaction();
                try{
                    $ids = $post['ids'];

                    foreach ($ids as $id) {
                        $product = Product::find($id);

                        if ($product === null) {
                            abort(404);
                        }

                        $product->status = Product::STATUS['DELETED'];

                        if (!$product->save()) {
                            DB::rollback();
                            $data_json["IsError"] = TRUE;
                            $data_json["Message"] = $e->getMessage();
                            goto ResultData;
                        }
                    }

                    DB::commit();
                    $data_json["IsError"] = FALSE;
                    $data_json['redirect_to'] = '#datatable';
                    goto ResultData;
                }catch(\Throwable $e){
                    DB::rollback();
                    $data_json["IsError"] = TRUE;
                    $data_json["Message"] = $e->getMessage();
                    goto ResultData;
                }
            }
        }
        ResultData:
        return response()->json($data_json,200);
    }

    public function import_template()
    {
        $filename = 'master-product-import-template.xlsx';
        return Excel::download(new ProductImportTemplate, $filename);
    }

    public function import(Request $request)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_create == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }
        
        $validator = Validator::make($request->all(), [
            'import_file' => 'required|file|mimes:xls,xlsx|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator->errors()->all());
        }

        if ($validator->passes()) {
            $import = new ProductImport();
            Excel::import($import, $request->import_file);
        
            return redirect()->back()->with(['collect_success' => $import->success, 'collect_error' => $import->error]);
        }
    }

    public function export()
    {
        $filename = 'master-product-' . date('d-m-Y_H-i-s') . '.xlsx';
        return Excel::download(new ProductExport, $filename);
    }

    public function cetakPdf(Request $request)
    {
        // Access
        /*if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_print == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }*/
        /*if (!Auth::guard('superuser')->user()->can('hpp produksi report-print')) {
            return abort(403);
        }*/

        $validator = Validator::make($request->all(), [
            'category' => 'required',
            'jenisReport' => 'required',
        ]);

        if ($validator->fails()) {
            abort(404);
        }

        $longdaCategoryId = ProductCategory::where('name', 'like', 'LONGDA')->get();
        if (isset($longdaCategoryId) && sizeof($longdaCategoryId) > 0) {
            $longdaCategoryId = $longdaCategoryId[0]->id;
        }

        /* senses PL urut nama produk maret
        SELECT CONCAT(master_product_types.name, ';', master_products.code) AS kode, master_products.name, CONCAT(master_brand_references.name, ';', master_sub_brand_references.name) AS searah, master_products.selling_price
        FROM `master_products` 
            JOIN master_product_categories ON master_product_categories.id = master_products.category_id
            JOIN master_product_category_types ON master_product_category_types.category_id = master_products.category_id
            JOIN master_product_types ON master_product_types.id = master_product_category_types.type_id
            JOIN master_brand_references ON master_brand_references.id = master_products.brand_reference_id
            JOIN master_sub_brand_references ON master_sub_brand_references.id = master_products.sub_brand_reference_id AND master_sub_brand_references.brand_reference_id = master_brand_references.id
        WHERE master_product_categories.id = 2 AND master_product_types.id = 7
        ORDER BY master_products.name ASC
        */

        $groupBy = 'tidak';
        if ($request->jenisReport == 'pl') {
            $groupBy = 'tidak';
        } else if ($request->jenisReport == 'pd') {
            $groupBy = 'searah';
        }

        // Overriden by non FF
        if ($request->type == 'nonFF-ALL') {
            $groupBy = 'searah';
        }

        $groupByField = '';
        if ('tidak' !== $groupBy) {
            if ('searah' == $groupBy) {
                $groupByField = 'master_brand_references.name';
            } else if ('type' == $groupBy) {
                $groupByField = 'master_product_types.name';
            }
        }

        $sortBy = 'namaProduk';
        if ($request->jenisReport == 'pl') {
            $sortBy = 'namaProduk';
        } else if ($request->jenisReport == 'pd') {
            $sortBy = 'brand';
        }
        // Overriden by non FF
        if ($request->type == 'nonFF-ALL') {
            $sortBy = 'type';
        }
        $sortByField = '';
        if ('namaProduk' == $sortBy) {
            $sortByField = 'master_products.name';
        } else if ('brand' == $sortBy) {
            $sortByField = 'master_brand_references.name';
        } else if ('type' == $sortBy) {
            $sortByField = 'master_product_types.name';
        }

        $categoryId = $request->category;
        $category = ProductCategory::findOrFail($categoryId);

        $type = null;
        $kodeField = "CONCAT(master_product_types.name, '<br />', master_products.code) AS kode";
        if ('all' !== $request->input('type') && $request->type !== 'nonFF-ALL') {
            $type = ProductType::findOrFail($request->type);
            $kodeField = 'master_products.code AS kode';
        }
        if ($groupByField == 'master_product_types.name' || $request->type == 'nonFF-ALL') {
            $kodeField = 'master_products.code AS kode';
        }

        $searahField = "CONCAT('<strong>', master_brand_references.name, '</strong><br />', master_sub_brand_references.name) AS searah";
        if ($groupByField == 'master_brand_references.name') {
            $searahField = 'master_sub_brand_references.name AS searah';
        }

        $products = Product::selectRaw( ($groupByField != '' ? $groupByField . ' AS group_value, ' : '') . $kodeField . ", master_product_types.name as type, master_products.name, " . $searahField . ", master_products.selling_price, master_brand_references.name as brand, master_sub_brand_references.name as sub_brand")
        ->join('master_product_categories', 'master_product_categories.id', '=', 'master_products.category_id')
        ->join('master_product_types', 'master_product_types.id', '=', 'master_products.type_id')
        ->join('master_brand_references', 'master_brand_references.id', '=', 'master_products.brand_reference_id')
        ->join('master_sub_brand_references', function($join) {
            $join->on('master_sub_brand_references.id', '=', 'master_products.sub_brand_reference_id');
            $join->on('master_sub_brand_references.brand_reference_id', '=', 'master_brand_references.id');
        })
        ->where('master_product_categories.id', $categoryId)
        ->where('master_products.status', 1);

        if ('all' !== $request->input('type') && $request->type !== 'nonFF-ALL') {
            $products =  $products->where('master_product_types.id', $request->input('type'));
        }
        
        if ($request->type == 'nonFF-ALL') {
            $products = $products->where('master_product_types.name', 'like', "Non FF -%");
            $products = $products->orderBy('master_product_types.name','ASC');
        }

        if ('' !== $groupByField) {
            $products =  $products->orderBy($groupByField, 'ASC');
        }

        $products = $products->orderBy($sortByField,'ASC');

        $products = $products->orderBy('master_products.name','ASC');

        $data['banner'] = '';
        if ($request->jenisReport == 'pl') {
            $data['banner'] = $category->image_header_price;
            $data['jenisReportText'] = $category->name . " Price List";
        } else if ($request->jenisReport == 'pd') {
            $data['banner'] = $category->image_header_list;
            $data['jenisReportText'] = $category->name . " Product List";
        }

        $data['typeText'] = '';
        if ('all' !== $request->input('type') && $request->type !== 'nonFF-ALL') {
            $data['typeText'] = $type->name;
        }

        $data['products'] = $products->get();

        $data['request'] = $request;
        $data['groupBy'] = $groupBy;

        $pdf = \App::make('dompdf.wrapper');
        $pdf->getDomPDF()->set_option("enable_php", true);
        if ($request->type === 'nonFF-ALL') {
            $pdf->loadView('superuser.master.product.cetak.pdf-non-ff', $data);
        } else if ($request->category == $longdaCategoryId) {
            $pdf->loadView('superuser.master.product.cetak.pdf-longda', $data);
        } else {
            $pdf->loadView('superuser.master.product.cetak.pdf', $data);
        }
        $pdf->setPaper('a5', 'portait');

        $filename = 'Print Product ' . date('dmY') . '.pdf';
        if ($request->jenisReport == 'pl') {
            $filename = 'Price List';
        } else if ($request->jenisReport == 'pd') {
            $filename = 'Product List';
        }
        $filename .= ' ' . $category->name;
        if ($request->type === 'nonFF-ALL') {
            $filename .= ' nonFF';
        }

        $filename .= ' ' . date('dmY') . '.pdf';

        return $pdf->stream($filename);
    }

    public function cetak() {
        $data['categories'] = MasterRepo::product_categories();
        $data['types'] = MasterRepo::product_types();

        return view('superuser.master.product.cetak.index', $data);
    }

    public function update_cost(Request $request, $child_id)
    {
        if ($request->ajax()) {
            $productChild = ProductPack::find($child_id);

            if ($productChild == null) {
                abort(404);
            }

            $validator = Validator::make($request->all(), [
                'price' => 'required',
                
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()->all()]);
            }

            if ($validator->passes()) {
                DB::beginTransaction();

                $productChild->price = $request->price;

                if ($productChild->save()) {

                    DB::commit();

                    $response['notification'] = [
                        'alert' => 'notify',
                        'type' => 'success',
                        'content' => 'Success',
                    ];

                    $response['redirect_to'] = route('superuser.master.product.index');

                    return $this->response(200, $response);
                }
            }
        }
    }

    Public function get_category(Request $request)
    {
        $brand_lokal_id = $request->brand_lokal_id;

        $category = ProductCategory::where('brand_name', $brand_lokal_id)->get();

        foreach($category as $cat)
        {
            echo "<option value='$cat->id'>$cat->name</option>";
        }
    }

    public function print_product(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'brand_name' => 'required',
            'type_print' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator->errors()->all());
        }

        if ($validator->passes()) {
            $get_brand = $request->brand_name;
            $condition = 0;
            $warehouse = Warehouse::where('id', 2)->first();
            $type_print = $request->type_print;
            $packaging = Packaging::where('pack_name', '0.5 kg Alu')->first();
            $date_print = date("Ymd");

            $filename = $get_brand."-".$type_print.$date_print.'.pdf';

                if($type_print == 'price_list'){
                    if($get_brand == 'Senses'){
                        $my_report = "C:\\xampp\\htdocs\\ppi-dist\public\\cr\\price_list\\senses_pl.rpt";
                    }elseif($get_brand == 'GCF'){
                        $my_report = "C:\\xampp\\htdocs\\ppi-dist\public\\cr\\price_list\\gcf_pl.rpt";
                    }

                    $my_pdf = 'C:\\xampp\\htdocs\\ppi-dist\\public\\cr\\price_list\\export\\'.$filename;
                }elseif($type_print == 'product_list'){
                    if($get_brand == 'Senses'){
                        $my_report = "C:\\xampp\\htdocs\\ppi-dist\public\\cr\\product_list\\pd_senses.rpt";
                    }elseif($get_brand == 'GCF'){
                        $my_report = "C:\\xampp\\htdocs\\ppi-dist\public\\cr\\product_list\\pd_gcf.rpt";
                    }

                    $my_pdf = 'C:\\xampp\\htdocs\\ppi-dist\\public\\cr\\product_list\\export\\'.$filename;
                }

                //- Variables - Server Information 
                $my_server      = "LOCAL"; 
                $my_user        = "root"; 
                $my_password    = ""; 
                $my_database    = "ppi-dist";
                $COM_Object     = "CrystalDesignRunTime.Application";

                //-Create new COM object-depends on your Crystal Report version
                $crapp= New COM($COM_Object) or die("Unable to Create Object");
                $creport = $crapp->OpenReport($my_report,1); // call rpt report

                //- Set database logon info - must have
                $creport->Database->Tables(1)->SetLogOnInfo($my_server, $my_database, $my_user, $my_password);

                //- field prompt or else report will hang - to get through
                $creport->EnableParameterPrompting = FALSE;
                $creport->RecordSelectionFormula = "{master_brand_lokal.brand_name}='$get_brand'AND{master_packaging.pack_name}='$packaging->pack_name'AND{master_products_packaging.condition}=$condition.AND{master_products_packaging.warehouse_id}=$warehouse->id";

                //export to PDF process
                $creport->ExportOptions->DiskFileName=$my_pdf; //export to pdf
                $creport->ExportOptions->PDFExportAllPages=true;
                $creport->ExportOptions->DestinationType=1; // export to file
                $creport->ExportOptions->FormatType=31; // PDF type
                $creport->Export(false);

                //------ Release the variables ------
                $creport = null;
                $crapp = null;
                $ObjectFactory = null;
        
                // $attachment_location = 'C:\\xampp\\htdocs\\ppi-dist\\public\\cr\\price_list\\export\\'.$filename;
                if($type_print == 'price_list'){
                    $attachment_location = 'C:\\xampp\\htdocs\\ppi-dist\\public\\cr\\price_list\\export\\'.$filename;
                }else{
                    $attachment_location = 'C:\\xampp\\htdocs\\ppi-dist\\public\\cr\\product_list\\export\\'.$filename;
                }

                $headers = array('Content-Type: application/pdf',);
                return Response::download($attachment_location, $filename, $headers);
                // header("Content-Description: File Transfer");
                // header("Content-Type: application/octet-stream"); 
                // header("Content-Transfer-Encoding: Binary"); 
                // header("Content-Disposition: attachment; filename=\"". basename($attachment_location) ."\""); 
                // ob_clean();
                // flush();
                // readfile ($fattachment_locationile);
                // exit();

            return redirect()->back();
        }
    }

    public function update_category_type_pack(Request $request)
    {
        // Authorization check
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || empty($this->access->user) || $this->access->can_update == 0) {
                abort(405);
            }
        }

        // Fetch all active product packs
        $product_packs = ProductPack::where('status', 1)->get();

        // Loop through each product pack to calculate fee_cashback and create ProductCategoryType
        foreach ($product_packs as $product_pack) {
            $fee_cashback = $this->calculateFeeCashback($product_pack);

            // Create a new ProductCategoryType record
            ProductCategoryType::create([
                'product_packaging_id' => $product_pack->id,
                'category_id' => $product_pack->category_id,
                'type_id' => $product_pack->type_id ?? null,
                'fee' => $fee_cashback,
            ]);
        }
    }

    private function calculateFeeCashback($product_pack)
    {
        $fee_cashback = 0; // Default value

        // Ensure the related product exists
        $product = $product_pack->product;

        if (!$product) {
            return $fee_cashback; // Return the default value if no product is found
        }

        // Calculate fee_cashback based on product's brand_name
        switch ($product->brand_name) {
            case 'Senses':
                if ($product_pack->category_product_pack && $product_pack->packaging) {
                    if ($product_pack->category_product_pack->name === "100" && $product_pack->packaging->pack_name === "0.1 kg Alu") {
                        $fee_cashback = 1;
                    } elseif ($product_pack->category_product_pack->name === "Regular" && $product_pack->type_product_pack->name !== "R") {
                        $fee_cashback = 2.5;
                    } elseif ($product_pack->category_product_pack->name === "5000") {
                        $fee_cashback = 2.5;
                    } else {
                        $fee_cashback = 2;
                    }
                }
                break;

            case 'GCF':
                if ($product_pack->category_product_pack && in_array($product_pack->category_product_pack->name, ["Premium", "Lifestyle"])) {
                    $fee_cashback = 3;
                }
                break;

            case 'PPI NON FF':
            case 'PPI FF':
                $fee_cashback = 2;
                break;

            case 'Nginden':
                if ($product_pack->category_product_pack && $product_pack->category_product_pack->name === "Seluz") {
                    $fee_cashback = 3;
                }
                break;

            case 'PPI X':
                if ($product_pack->category_product_pack && $product_pack->category_product_pack->name === "NON FF - Ori") {
                    $fee_cashback = 3;
                }
                break;

            default:
                $fee_cashback = 0;
                break;
        }

        return $fee_cashback;
    }

    public function inactiveStatus(Request $request, $id)
    {
        if ($request->ajax()) {
            $decode = base64_decode($id);

            $product = Product::where('id', $decode)->first();
            
            DB::beginTransaction();

            try {
                
                $product->status = Product::STATUS['INACTIVE'];
                if($product->save()){
                    DB::commit();

                    $response['notification'] = [
                        'alert' => 'notify',
                        'type' => 'success',
                        'content' => 'Success',
                    ];

                    $response['redirect_to'] = route('superuser.master.product.index');

                    return $this->response(200, $response);
                }
            } catch (\Throwable $e) {
                dd($e);
                DB::rollback();
                $response['notification'] = [
                    'alert' => 'block',
                    'type' => 'alert-danger',
                    'header' => 'Error',
                    'content' => "Internal Server Error",
                ];

                return $this->response(400, $response);
            }
        }
    }

    public function activeStatus(Request $request, $id)
    {
        if ($request->ajax()) {
            $decode = base64_decode($id);

            $product = Product::where('id', $decode)->first();
            
            DB::beginTransaction();

            try {
                
                $product->status = Product::STATUS['ACTIVE'];
                if($product->save()){
                    DB::commit();

                    $response['notification'] = [
                        'alert' => 'notify',
                        'type' => 'success',
                        'content' => 'Success',
                    ];

                    $response['redirect_to'] = route('superuser.master.product.index');

                    return $this->response(200, $response);
                }
            } catch (\Throwable $e) {
                dd($e);
                DB::rollback();
                $response['notification'] = [
                    'alert' => 'block',
                    'type' => 'alert-danger',
                    'header' => 'Error',
                    'content' => "Internal Server Error",
                ];

                return $this->response(400, $response);
            }
        }
    }

    public function update_ratio(Request $request)
    {
        // Access
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access) || empty($this->access->user) || $this->access->can_create == 0){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }
        
        $validator = Validator::make($request->all(), [
            'import_file' => 'required|file|mimes:xls,xlsx|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator->errors()->all());
        }

        if ($validator->passes()) {
            $import = new ProductUpdateImport();
            Excel::import($import, $request->import_file);
        
            return redirect()->back()->with(['collect_success' => $import->success, 'collect_error' => $import->error]);
        }
    }

    public function update_ratio_template()
    {
        $filename = 'master-product-update-import-template.xlsx';
        return Excel::download(new ProductUpdateImportTemplate, $filename);
    }

    public function update_on_order(Request $request, $id)
    {
        if ($request->ajax()) {
            $decode = base64_decode($id);
            $product = Product::findOrFail($decode);

            DB::beginTransaction();
            try {
                // Lebih rapi: pakai request on_order kalau dikirim dari JS
                if ($request->has('on_order')) {
                    $product->on_order = $request->on_order;
                } else {
                    // fallback: toggle
                    $product->on_order = $product->on_order == Product::ON_ORDER['ORDER']
                        ? Product::ON_ORDER['NON_ORDER']
                        : Product::ON_ORDER['ORDER'];
                }

                $product->save();
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'On Order status updated successfully'
                ]);
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Internal Server Error',
                    'error' => $e->getMessage()
                ], 500);
            }
        }
    }

    /**
     * 1-klik duplikasi 12 produk lama -> produk IVA baru + repoint SO/DO terlist.
     * Idempotent & aman diulang (cek exists, acuan kode SO bukan ID).
     */
    public function duplicateIva()
    {
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || empty($this->access->user) || $this->access->can_create == 0) {
                return redirect()->route('superuser.master.product.index')->with('error', 'Anda tidak punya akses untuk proses ini');
            }
        }

        try {
            $summary = (new \App\Services\Master\ProductIvaDuplicateService)->run();

            return redirect()->route('superuser.master.product.index')->with(
                'success',
                'Duplikasi IVA selesai. Parent baru: ' . $summary['parents']
                . ', Child baru: ' . $summary['childs']
                . ', Min stock: ' . $summary['min_stocks']
                . ', Min ganda dibersihkan: ' . $summary['min_dedup']
                . ', SO diarahkan: ' . $summary['so_items']
                . ', DO diarahkan: ' . $summary['do_items'] . '.'
            );
        } catch (\Throwable $e) {
            return redirect()->route('superuser.master.product.index')->with('error', 'Duplikasi IVA gagal: ' . $e->getMessage());
        }
    }

    public function pageReport()
    {
        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || empty($this->access->user) || $this->access->can_read == 0) {
                return redirect()->route('superuser.index')->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $data['vendor'] = Vendor::where('type', 2)->get();

        return view('superuser.master.product.report', $data);
    }

    public function print_product_material(Request $request)
    {
        // Dompdf butuh ruang lebih untuk ratusan baris material.
        @ini_set('memory_limit', '512M');

        if (Auth::user()->is_superuser == 0) {
            if (empty($this->access) || empty($this->access->user) || $this->access->can_print == 0) {
                return redirect()->route('superuser.index')->with('error', 'Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $rows = (new ProductMaterialTable())->rows($request);

        return PDF::loadView('superuser.master.product.pdf_material', [
            'rows' => $rows,
            'vendorLabel' => $request->filled('vendor') && $request->vendor !== 'all'
                ? 'Sesuai filter vendor'
                : 'Semua vendor',
            'printedAt' => date('d-m-Y H:i'),
        ])->setPaper('a4', 'landscape')
            ->stream('produk-material-' . date('Ymd-His') . '.pdf');
    }
}
