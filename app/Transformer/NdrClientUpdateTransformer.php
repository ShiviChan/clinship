<?php 
namespace App\Transformer;
 
use League\Fractal\TransformerAbstract;
 
class NdrClientUpdateTransformer extends TransformerAbstract {
 
    public function transform($consignment) {
        return [
		'message' => "Data Successfully Updated.",		
        'awb' => $consignment->awb,
        'current_status' => $consignment->current_status,
        'remarks' => $consignment->remarks,
        'updated_at' => $consignment->updated_at,
        ];
    }
 }