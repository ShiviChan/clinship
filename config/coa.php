<?php

//file : app/config/constants.php



return [

    'status' => 

    [
        'bag created for branch' => 'In Transit To BRANCH',

        'bag created for hub' => 'In Transit To HUB',

        'bag verified at branch' => 'Out for Delivery',

        'bag verified at hub' => 'In Transit To BRANCH',

        'in scan - hub' => 'Send To BRANCH',

        'in transit to branch' => 'Receive At BRANCH',

        'in transit to hub' => 'Receive At HUB',

        'out for delivery' => 'Delevered / Attempted',

        'process to be rto' => 'Mark RTO And RTO OFD',

        'rto - received by hub' => 'RTO OFD And RTO Delivered',

        'rto - transit to hub' => 'RTO OFD And RTO Delivered',

        'shipment received at branch' => 'Out for Delivery',

        'shipment received at hub' => 'In Transit To BRANCH',    

        'undelivered' => 'Attempted / RTO'
    ],

    'undelivered' => [

        'address not located and customer not contactable'  => 'NDR calling / Process to be RTO Request / RTO',

        'address pincode mismatch' => 'NDR calling / Process to be RTO Request / RTO',

        'cod amount mismatch' => 'NDR calling / Process to be RTO Request / RTO',

        'cod not ready' => 'OFD / Attempt',

        'could not attempt' => 'OFD/Attempt',

        'customer asking for future delivery' => 'OFD/Attempt on Requested Date',

        'customer forcibly open the shipment and refused to accept the delivery' => 'NDR calling / Process to be RTO Request / RTO',

        'customer not contactable' => 'NDR calling / OFD',

        'house locked' => 'OFD / Attempt',

        'incomplete address' => 'NDR calling / OFD',

        'misroute' => 'In Transit to HUB / BRANCH',

        'order cancelled by client' => 'NDR calling / Process to be RTO Request / RTO',

        'order cancelled by customer' => 'NDR calling / Process to be RTO Request / RTO',

        'out of delivery area' => 'NDR calling / Process to be RTO Request / RTO',

        'shipment lost' => 'Lost Update',

        'vehicle breakdown could not attempt' => 'OFD / Attempt'
    ]

];