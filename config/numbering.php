<?php

return [
    /*
     * Pemisah kode divisi, departemen, dan sub departemen di dalam nomor surat.
     * '-' menghasilkan 00001/SKP/YTP/OPS-ICT-DEV/JKT/I/2026 (selalu tujuh segmen).
     * '/' menghasilkan 00001/SKP/YTP/OPS/ICT/DEV/JKT/I/2026.
     */
    'unit_separator' => env('NUMBERING_UNIT_SEPARATOR', '-'),
];
