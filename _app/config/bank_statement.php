<?php

declare(strict_types=1);

/*
 * The header names a bank export must carry (H-06, ODM-31a). They are the column titles of Turkish bank exports, so they are
 * data of the file and are not translated.
 */
return [
    'columns' => ['booked_on' => 'Tarih', 'amount' => 'Tutar', 'description' => 'Açıklama', 'payer' => 'Gönderen'],
];
