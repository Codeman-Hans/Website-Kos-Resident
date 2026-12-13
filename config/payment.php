<?php
/**
 * Payment configuration placeholders.
 *
 * Add real values to your .env file. The configuration works with
 * Laravel's configuration cache.
 */
return [
    // Nama bank atau penyedia pembayaran.
    'bank_name' => env('BANK_NAME', ''),

    // Nomor rekening atau akun penerima.
    'account_number' => env('BANK_ACCOUNT_NUMBER', ''),

    // Nama pemilik rekening.
    'account_holder' => env('BANK_ACCOUNT_HOLDER', ''),

    // Nomor WhatsApp admin (angka saja, optional).
    'admin_whatsapp' => env('ADMIN_WHATSAPP', ''),
];
