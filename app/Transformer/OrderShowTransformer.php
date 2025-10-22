<?php

namespace App\Transformer;

use League\Fractal\TransformerAbstract;

class OrderShowTransformer extends TransformerAbstract
{

    public function transform($consignment)
    {
        $status = array();
        $i = 0;
        foreach ($consignment->order_updates->sortByDesc('created_at') as $update) {
            $rmrks = $update->remarks;

            if ($update->current_status == 'Booked') {
                $rmrks = 'Order booked';
            }

            $status[$i]['status'] = $update->current_status;
            $status[$i]['remarks'] = $rmrks;
            $status[$i]['location'] = $update->location;
            $status[$i]['date'] = $update->created_at->toDateTimeString();
            $i++;
        }
        
        $amazonPushStatus = [];
        if (!empty($consignment->amazon_raw_response)) {
            // Failure Case: The raw response column has data.
            $amazonPushStatus['status'] = 'failed';
            // Try to decode the JSON error for a cleaner output.
            $decodedError = json_decode($consignment->amazon_raw_response, true);
            $amazonPushStatus['response'] = $decodedError ?: $consignment->amazon_raw_response;
        } else {
            // Success Case: The raw response column is empty.
            $amazonPushStatus['status'] = 'success';
            $amazonPushStatus['response'] = 'Order pushed to Amazon successfully.';
        }

        return [
            'awb' => $consignment->awb,
            'order_id' => $consignment->order_id,
            'dp_awb' => $consignment->delivery_partner_awb,
            'customer_name' => $consignment->customer_name,
            'current_status' => $consignment->mapped_status,
            'remarks' => $consignment->remarks,
            'last_updated_at' => $consignment->updated_at->toDateTimeString(),
            'amazon_push_status' => $amazonPushStatus,
            'history' => $status,
        ];
    }
}

