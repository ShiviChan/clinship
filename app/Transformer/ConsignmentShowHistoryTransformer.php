<?php 
namespace App\Transformer;
 
use League\Fractal\TransformerAbstract;
 
class ConsignmentShowHistoryTransformer extends TransformerAbstract {
 
    public function transform($consignment) {
		
        return [
        'awb' => $consignment->awb,
        'order_id' => $consignment->order_id,
        'current_status' => $consignment->current_status,
		'history' => $consignment->consignment_updates

        ];
    }
 }
