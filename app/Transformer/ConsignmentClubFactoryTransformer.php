<?php 
namespace App\Transformer;
 
use League\Fractal\TransformerAbstract;
 
class ConsignmentClubFactoryTransformer extends TransformerAbstract {
 
    public function transform($responseApi) {
        
        return $responseApi;
    }
 }
