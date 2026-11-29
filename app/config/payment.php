<?php
// app/config/payment.php
// Konfigurasi rekening tujuan Admin (Rekber / Escrow BaThrift)
// Sesuai skema database: rekening tujuan admin disimpan di config PHP.

return [
    'payment_deadline_hours' => 24,
    'admin_accounts' => [
        [
            'bank_name'      => 'BCA',
            'account_number' => '8830-4512-9901',
            'account_holder' => 'PT BATHRIFT REKBER NUSANTARA',
        ],
        [
            'bank_name'      => 'MANDIRI',
            'account_number' => '137-00-9823410-5',
            'account_holder' => 'PT BATHRIFT REKBER NUSANTARA',
        ],
        [
            'bank_name'      => 'BRI',
            'account_number' => '0029-01-004812-30-7',
            'account_holder' => 'PT BATHRIFT REKBER NUSANTARA',
        ],
    ],
];
