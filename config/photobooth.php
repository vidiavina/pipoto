<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Frame photobooth
    |--------------------------------------------------------------------------
    |
    | Setiap frame berukuran 600 x 1800 px dan punya 3 slot foto.
    | "image"   : gambar frame asli (untuk thumbnail pilihan frame).
    | "overlay" : versi transparan dari frame yang sama; bagian slot foto
    |             dibuat transparan supaya foto bisa ditaruh di bawahnya
    |             dan dekorasi frame tetap terlihat di atas foto.
    | "slots"   : posisi [x, y, lebar, tinggi] tiap slot foto dalam px.
    |
    */

    'frames' => [
        1 => [
            'name' => 'Mint Polka',
            'image' => 'frames/frame-1.svg',
            'overlay' => 'frames/frame-1-overlay.svg',
            'slots' => [
                [40, 194, 520, 319],
                [40, 580, 520, 319],
                [40, 965, 520, 319],
            ],
        ],
        2 => [
            'name' => 'Pink Gingham',
            'image' => 'frames/frame-2.svg',
            'overlay' => 'frames/frame-2-overlay.svg',
            'slots' => [
                [29, 222, 542, 384],
                [29, 683, 542, 383],
                [29, 1143, 542, 384],
            ],
        ],
        3 => [
            'name' => 'Frutiger Sky',
            'image' => 'frames/frame-3.svg',
            'overlay' => 'frames/frame-3-overlay.svg',
            'slots' => [
                [31, 193, 538, 400],
                [31, 665, 538, 400],
                [31, 1137, 538, 400],
            ],
        ],
    ],
];
