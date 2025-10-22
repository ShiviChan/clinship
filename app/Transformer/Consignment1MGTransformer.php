<?php 
namespace App\Transformer;
 
use League\Fractal\TransformerAbstract;
 
class Consignment1MGTransformer extends TransformerAbstract {
 
    public function transform($allDatas) {
    	//echo "<pre>";print_r($allDatas);die;
        return [
		'message' => "Data Successfully Inserted",		
        'awb' => $allDatas[0]->awb,
        'order_id' => $allDatas[0]->order_id,
        'customer_name' => $allDatas[0]->customer_name,
        'city_code' => $allDatas[1],
        ];
    }
 }
