<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use Excel;
use Auth;
use PDF;
use DB;
use File;
use App\packing_inventory;
use App\tmmin_interval_scan;
use App\po_hdr;
use App\po_det;
use App\section;
use App\vendor;
use App\vendor_address;


class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    public function kanbanInventory(){
        $data['status'] = 'true';

        return view('inventory.kanban')->with($data);
    }

    public function uploadData(){

        return view('inventory.uploadData');
    }

    public function uploadDataPros(Request $request){
        ini_set("pcre.backtrack_limit", "1000000000");

        if(Input::hasFile('dataorder')){
            $path = Input::file('dataorder')->getRealPath();
            $data = Excel::load($path, function($reader) {
            })->get();

            $uniq = rand();

            if(!empty($data) && $data->count()){
                foreach ($data as $key) {
                    if($key['qtypcs'] > 0){
                        $add = new packing_inventory;

                        $add->date_upload = date('Y-m-d');
                        $add->part_no = $key['part_no'];
                        $add->address = $key['address'];
                        $add->qty = $key['qtypcs'];
                        $add->year = date('Y', strtotime($key['yyyear']));
                        $add->month = date('mm', strtotime($key['mmmonth']));
                        $add->start = $key['start'];
                        $add->end = $key['end'];
                        $add->output = $key['part_no'].'+'.$key['address'].'+'.$key['yyyear'].'+';
                        $add->uniq = $uniq;
                        $add->created_user = Auth::user()->name;
                        $add->save();
                    }
                }

                //ambil data trus buat pdf
                $data['kanban'] = packing_inventory::where('uniq', $uniq)
                                                    ->get();

                $pdf = PDF::loadView('inventory.kanban', $data);
                return $pdf->download('kanbaninventory'.date('Y/m/d').'.pdf');
            }
        }else{
            dd('Gagal Upload');
        }
    }

    public function updateIntervalScanPros(){
        $data['interval'] = tmmin_interval_scan::get();

        $data['active'] = tmmin_interval_scan::where('status', 1)
                                            ->first();

        $data['msg'] = 'x';

        return view('scanpage.setIntervalScan')->with($data);

    }

    public function updateIntervalTimePros(Request $request){
        $update = tmmin_interval_scan::where('status', 1)
                                    ->update(['status' => 0]);

        $updateTime = tmmin_interval_scan::where('id_interval', $request->intervalpilih)
                                        ->update(['status' => 1]);

        $data['msg'] = 'true';

         $data['interval'] = tmmin_interval_scan::get();

        $data['active'] = tmmin_interval_scan::where('status', 1)
                                            ->first();

        return view('scanpage.setIntervalScan')->with($data);
    }

    public function rePrintPO($pono) {
        $data = [
            'polist'    => DB::table('po_hdr')
                                ->leftJoin('po_det', 'po_hdr.PO_NO', '=', 'po_det.PO_NO')
                                ->leftJoin('section', 'po_hdr.REQUESTOR', '=', 'section.SECTION_ID')
                                ->leftJoin('vendor', 'po_hdr.VEN_ID', '=', 'vendor.VEN_ID')
                                ->leftJoin('vendor_address', 'vendor.VEN_ID', '=', 'vendor_address.VEN_ID')
                                ->where('po_hdr.PO_NO', $pono)
                                ->orderBy('po_det.PO_LINE_NO', 'ASC')
                                ->get(['section.SECTION_NAME', 'po_hdr.PO_DATE', 'po_hdr.PO_NO', 'po_hdr.PR_NO', 'po_det.PAYMENT_TERM', 'po_hdr.VEN_ID', 'vendor.VEN_NAME', 'vendor_address.ADDR1', 'vendor_address.ADDR2', 'vendor_address.ADDR3', 'vendor_address.ATND', 'po_det.DELIVERY_TO', 'po_det.RECEIVE_BY', 'po_det.PO_LINE_NO', 'po_det.PART_NAME', 'po_det.QTY_ORDER', 'po_det.UM', 'po_det.PRICE', 'po_hdr.CURR', 'po_hdr.QUOTATION_NO', 'po_det.DP1', 'po_det.DP2', 'po_det.DP3', 'po_det.DP4', 'vendor_address.TELP', 'po_hdr.REQUESTOR']),
            'pono'      => $pono,
        ];
        // dd($data);
        // return view('account_payable.pr.printPO')->with($data);

        $pdf = PDF::loadview('printPRPO.printPO', $data);
        return $pdf->stream();
    }
}
