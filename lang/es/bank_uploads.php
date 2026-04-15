<?php

return [

    'no_transactions' => 'El archivo no pudo procesarse porque no se detectaron transacciones.',

    'invalid_format' => 'Formato de archivo ":extension" inválido para el banco :bank. Formato permitido: :allowed.',

    'account_not_company' => 'El número de cuenta :account no pertenece a la empresa seleccionada.',

    'unknown_exception' => 'Ocurrió un error inesperado al procesar el archivo: :message',

    'balance_mismatch' => 'Desbalance detectado. Se esperaba :expected pero se obtuvo :actual en la transacción ":description" (:date :time).',

    'bbva_no_account' => 'No se encontró una cuenta BBVA para esta empresa.',

    'bbva_assigned' => 'Se asignó automáticamente una cuenta BBVA porque este banco no proporciona número de cuenta.',

    'processed_summary' => 'Procesados: :processed, omitidos: :skipped',

    'skip_summary' => 'Motivos de omisión: :summary',

    'skip_reasons' => [
        'duplicate_checksum' => 'Transacción duplicada detectada',
        'invalid_amount'     => 'Monto inválido (cero o nulo)',
        'exception'          => 'Error al procesar la transacción',
    ],

];
