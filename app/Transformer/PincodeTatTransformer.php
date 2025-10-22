<?php

namespace App\Transformer;

use League\Fractal\TransformerAbstract;

class PincodeTatTransformer extends TransformerAbstract
{

    public function transform($data)
    {
        return [
            'status' => "Success",
            'hrs' => $data['hours'],
            'edd' => $data['date']
        ];
    }
}
