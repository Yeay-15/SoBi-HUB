<?php

return [

    /*
    | Kompresi gambar lampiran (Fase 3b-2b-2). Berlaku untuk JPG/PNG/WebP; PDF tidak disentuh.
    | Gambar diperkecil hanya bila sisi terpanjangnya melebihi max_edge (tidak pernah diperbesar),
    | EXIF (termasuk lokasi GPS) dibuang setelah rotasi dikoreksi. Bila hasil tidak lebih kecil
    | dan ukuran tidak berubah, file asli disimpan apa adanya.
    */
    'image' => [
        'enabled' => (bool) env('SOBIHUB_IMAGE_COMPRESS', true),
        'max_edge' => (int) env('SOBIHUB_IMAGE_MAX_EDGE', 2000),
        'quality' => (int) env('SOBIHUB_IMAGE_QUALITY', 82),
    ],

    /*
    | Impor CSV pengeluaran.
    */
    'import' => [
        'max_rows' => 500,
        'max_kb' => 1024,
        'ttl_minutes' => 30,
    ],

    /*
    | Pulihkan dari backup.
    */
    'restore' => [
        'max_mb' => 200,               // ukuran ZIP unggahan (batas PHP upload_max_filesize/post_max_size tetap berlaku)
        'max_uncompressed_mb' => 1024, // pelindung zip-bomb
        'ttl_minutes' => 60,           // ZIP sementara yang tidak dikonfirmasi dibuang
    ],

];
