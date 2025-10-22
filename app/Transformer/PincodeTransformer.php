<?php 
namespace App\Transformer;
 
use League\Fractal\TransformerAbstract;
 
class PincodeTransformer extends TransformerAbstract {
 
    public function transform($checkPincode) {
        return [
		'status' => "Success",		
        'pincode' => $checkPincode->pincode,
        'message' => "Serviceable Pincode",
        ];
    }
 }
