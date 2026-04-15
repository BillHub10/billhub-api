<?php

return [

    'regular' => [
        'types' => [

            'credit' => [
                'pending.promotion',
                'received.billing',
                'in_progress.billing',
                'approved.billing',
            ],

            'provisional' => [
                'pending.promotion',
                'received.billing',
                'in_progress.billing',
                'approved.billing',
            ],

            'full' => [
                'pending.promotion',
                'received.verification',
                'in_progress.verification',
                // 'approved.verification',
                'received.billing',
                'in_progress.billing',
                'approved.billing',
                'received.operation',
                'in_progress.operation',
                'approved.operation',
            ],

        ],
    ],

    'internal_bill_request' => [
        'types' => [
            'single' => [
                'in_progress.operation',
                'approved.operation',
                'pending.verification',
                'in_progress.verification',
                'confirmed.verification',
                'approved.verification',
                'pending.billing',
                'in_progress.billing',
                'completed.billing',
            ],
            'package' => [
                'in_progress.treasury',
                'approved.treasury',
                'in_progress.verification',
                'approved.verification',
                'in_progress.billing',
                'completed.billing',
            ],
        ],
    ],

];
