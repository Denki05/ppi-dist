<?php

namespace App\Http\Controllers\Superuser\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Entities\Master\Vendor;
use App\Entities\Master\Product;
use App\Entities\Master\ProductPack;
use App\Entities\Penjualan\SalesOrder;
use App\Entities\Setting\UserMenu;
use Auth;
use COM;
use DB;

class ReportForecastSupplierController extends Controller
{
    public function __construct(){
        $this->view = "superuser.report.forecast_supplier.";
        $this->route = "superuser.report.forecast_supplier";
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

    public function index(Request $request)
    {
        if(Auth::user()->is_superuser == 0){
            if(empty($this->access)){
                return redirect()->route('superuser.index')->with('error','Anda tidak punya akses untuk membuka menu terkait');
            }
        }

        $data['vendor'] = Vendor::where('type', 2)->get();
        
        return view($this->view."index", $data);
    }

    public function printReport(Request $request)
    {
        $validated = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'vendor' => 'nullable|string',
            'vendor_name' => 'nullable|string',
        ]);

        $start = $validated['start'];
        $end = $validated['end'];
        $vendor = trim((string) ($validated['vendor'] ?? ($validated['vendor_name'] ?? '')));
        $date = date("Y-m-d-His");

        $my_report = public_path('cr/report/forecasting_principal/forecasting_principal_v2.rpt');
        $exportDir = public_path('cr/report/forecasting_principal/export');
        if (!is_dir($exportDir)) {
            @mkdir($exportDir, 0775, true);
        }
        $fileName = 'forcasting-principal-' . $date . '.pdf';
        $my_pdf = $exportDir . DIRECTORY_SEPARATOR . $fileName;

        if (!class_exists('COM')) {
            return response('Ekstensi COM Crystal Report tidak tersedia di server ini.', 500);
        }

        $my_server = "SERVER 2";
        $my_user = "dev_denki";
        $my_password = "Denki@05121996";
        $my_database = "ppi_araya";
        $COM_Object = "CrystalDesignRunTime.Application";

        try {
            $crapp = new COM($COM_Object);
            $creport = $crapp->OpenReport($my_report, 1);

            $creport->Database->Tables(1)->SetLogOnInfo($my_server, $my_database, $my_user, $my_password);
            $creport->EnableParameterPrompting = false;

            $formula = "ISNULL({Command.tanggal_so})OR{Command.tanggal_so}>=#$start#AND{Command.tanggal_so}<=#$end#";
            if ($vendor !== '' && strtolower($vendor) !== 'all') {
                $escapedVendor = str_replace("'", "''", $vendor);
                $formula .= "AND{Command.nama_vendor}='$escapedVendor'";
            }
            $creport->RecordSelectionFormula = $formula;

            $creport->ExportOptions->DiskFileName = $my_pdf;
            $creport->ExportOptions->PDFExportAllPages = true;
            $creport->ExportOptions->DestinationType = 1; // export to file
            $creport->ExportOptions->FormatType = 31; // PDF type
            $creport->Export(false);

            $creport = null;
            $crapp = null;
        } catch (\Throwable $e) {
            return response('Gagal membuat PDF Crystal Report: ' . $e->getMessage(), 500);
        }

        if (!file_exists($my_pdf)) {
            return response('File PDF hasil Crystal Report tidak ditemukan.', 500);
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response()->file($my_pdf, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $fileName . '"',
        ]);
    }
}