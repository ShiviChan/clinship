<?php

namespace App\Http\Controllers;

use DB;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use EllipseSynergie\ApiResponse\Contracts\Response;
use App\Transformer\ConsignmentClubFactoryTransformer;

class ClientNdrController extends Controller
{
    protected $respose;

    public function __construct(Response $response)
    {
        $this->response = $response;
    }

    public function index(Request $request)
    {
        $valid_keys = array('Gu49dh4Gwri87xEk7Hw0','6R13bYPzfBaVbQbtgvSm','1n7xJH1tsfg55J433X6H');
        if (!isset($request->api_key) || $request->api_key == '') {
            return $this->response->errorNotFound('API key is require field');
        }
        if (!in_array(trim($request->api_key), $valid_keys)) {
            return $this->response->errorNotFound('Invalid API key');
        }
        if (!isset($request->customer_code) || $request->customer_code == '') {
            return $this->response->errorNotFound('Customer code is require field.');
        }
        if (!isset($request->awb) || $request->awb == '') {
            return $this->response->errorNotFound('AWB no. is require field.');
        }
        if (!isset($request->order_no) || $request->order_no == '') {
            return $this->response->errorNotFound('Order no. is require field.');
        }
        if (!isset($request->ndr_instruction) || $request->ndr_instruction == '') {
            return $this->response->errorNotFound('Ndr instruction. is require field.');
        }



        $consignment = DB::table('consignments')->where('customer_name', $request->customer_code)->where('awb', $request->awb)->first();
        if (!$consignment) {
            return $this->response->errorNotFound("No order associated with $request->awb for $request->customer_code");
        }
        DB::table('consignment_ndr')->insert([
            'consignment_id' => $consignment->id,
            'order_no' => $request->order_no,
            'awb' => $consignment->awb,
            'ndr_instruction' => $request->ndr_instruction,
            'remarks' => $request->remarks,
            'customer_name' => $request->customer_name,
            'contact_no' => $request->contact_no,
            'address' => $request->address,
            'pincode' => $request->pincode,
            'next_attempt_date' => $request->next_attempt_date,
            'customers_interaction' => $request->customers_interaction,
            'delivery_attempts' => $request->delivery_attempts,
            'pickup_date' => $request->pickup_date,
            'created_at' => Carbon::now()->toDateTimeString(),
        ]);
        $mobiles = explode(" / ", $consignment->mobile);
        $newPhone = '';
        if (isset($request->contact_no) && $request->contact_no != '') {
            if (count($mobiles) >= 3) {
                $newPhone = $request->contact_no . ' / ' . $mobiles[1];
            } else {
                $newPhone = $request->contact_no . ' / ' . $mobiles[1];
            }
        }
        DB::table('consignments')->where('awb', $consignment->awb)->update(
            array(
                'has_ndr' => '1',
                'pincode' => (isset($request->pincode) && $request->pincode != '') ? $request->pincode : $consignment->pincode,
                'consignee_address' => (isset($request->address) && $request->address != '') ? $request->address : $consignment->consignee_address,
                'mobile' => ($newPhone != '') ? $newPhone : $consignment->mobile,

            )
        );

        $data = array(
            'order_no' => $request->order_no, 'awb' => $request->awb,
            'ndr_instruction' => $request->ndr_instruction, 'remarks' => $request->remarks,
            'customer_name' => $request->customer_name, 'contact_no' => $request->contact_no,
            'address' => $request->address, 'pincode' => $request->pincode,
            'next_attempt_date' => $request->next_attempt_date, 'customers_interaction' => $request->customers_interaction,
            'delivery_attempts' => $request->delivery_attempts, 'pickup_date' => $request->pickup_date

        );
        $responseApi = array('messsage' => 'NDR records updated successfully', 'success' => 'true', 'data' => $data);
        return $this->response->withArray($responseApi);
    }
}
