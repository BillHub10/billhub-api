<?php

return [

    'no_transactions' => 'The file could not be processed because no transactions were detected.',

    'invalid_format' => 'Invalid file format ":extension" for bank :bank. Allowed format: :allowed.',

    'account_not_company' => 'The account number :account does not belong to the selected company.',

    'unknown_exception' => 'An unexpected error occurred while processing the file: :message',

    'balance_mismatch' => 'Balance mismatch detected. Expected :expected but got :actual on transaction ":description" (:date :time).',

    'bbva_no_account' => 'No BBVA bank account was found for this company.',

    'bbva_assigned' => 'A BBVA account was automatically assigned because this bank does not include an account number.',

    'processed_summary' => 'Processed: :processed, Skipped: :skipped',

    'skip_summary' => 'Skip reasons: :summary',

    'skip_reasons' => [
        'duplicate_checksum' => 'Duplicate transaction detected',
        'invalid_amount'     => 'Invalid amount (zero or null)',
        'exception'          => 'Error processing transaction',
    ],

];
