<?php

return [

    'company' => [
        'reasons' => [
            '32d_positive_1m'        => 'Positive opinion not older than 1 month',
            '32d_positive_6m'        => 'Positive opinion between 2 and 6 months',
            '32d_positive_7m'        => 'Positive opinion older than 6 months',
            '32d_negative_due_3m'    => 'Negative opinion with debts up to 3 months',
            '32d_negative_due_6m'    => 'Negative opinion with debts between 4 and 6 months',
            '32d_negative_7m'        => 'Negative opinion with debts over 6 months',
            'approved'               => 'Documents have been approved',
            'created'                => 'Company has been created',
            'article_69'             => 'Blacklist (Article 69). :status.',
            'article_69b'            => 'Blacklist (Article 69-B). :status.',
            'removed_from_blacklist' => 'Removed from blacklist',
        ],
    ],

    'sat' => [
        'article_69' => [
            'statuses' => [
                'enforceable' => 'Enforceable',
                'finalized' => 'Finalized',
                'sentenced' => 'Sentenced',
                'unlocatable' => 'Unlocatable',
            ],
        ],
        'article_69b' => [
            'statuses' => [
                'alleged' => 'Alleged',
                'cleared' => 'Cleared',
                'definitive' => 'Definitive',
                'favorable_sentence' => 'Favorable sentence',
            ],
        ],
    ],

    'documents' => [
        'id' => 'ID',
        'power_of_attorney' => 'Power of attorney',
        'articles_of_incorporation' => 'Articles of incorporation',
        'proof_of_address' => 'Proof of address',
        'bank_account_cover' => 'Bank account cover',
        'csf' => 'Tax situation certificate',
        '32d' => 'Opinion (32D)',
        '32d_clarification_letter' => 'Clarification letter',
        'sat_impugnation' => 'Impugnation',
        'sat_payment_acknowledgment' => 'Payment acknowledgment',
    ],

    'document_requests' => [
        'descriptions' => [
            'created' => 'Carga inicial',
        ],
    ],

    'exports' => [
        'company-status-log' => [
            'filename' => 'report.xlsx',
            'headings' => [
                'rfc' => 'RFC',
                'name' => 'Name',
                'status' => 'Status',
                'blacklist' => 'Blacklist',
                'blacklist_status' => 'Blacklist status',
                'reason' => 'Reason',
                'causer' => 'Causer',
                'created_at' => 'Created at',
            ],

            'statuses' => [
                'pending' => 'Pending',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
            ],

            'reasons' => [
                'created'  => 'Created',
                'migrated' => 'Migrated',
            ],

            'blacklists' => [
                'article69' => 'Article 69',
                'article69b' => 'Article 69-B',
            ],

            'blacklists-statuses' => [
                'alleged' => 'Alleged',
                'cleared' => 'Cleared',
                'definitive' => 'Definitive',
                'enforceable' => 'Enforceable',
                'favorable-sentence' => 'Favorable sentence',
                'finalized' => 'Finalized',
                'sentenced' => 'Sentenced',
                'unlocatable' => 'Unlocatable',
            ],
        ],
    ],

];
