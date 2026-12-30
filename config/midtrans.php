<?php

return [
    // Isi lewat environment variable, jangan ditulis di sini.
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'production' => env('MIDTRANS_ENV', 'sandbox') === 'production',
];
