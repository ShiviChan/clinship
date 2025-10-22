<?php

namespace App\Transformer;

use League\Fractal\TransformerAbstract;

class DoPickupTransformer extends TransformerAbstract
{

    public function transform($consignment)
    {
        return [
            'status' => "Success",
            'message' => "Marked For Pickup",
            'awb' => $consignment->awb
        ];
    }
}
