<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Broadcaster
    |--------------------------------------------------------------------------
    |
    | Đồ án dùng "reverb" - WebSocket server chính thức của Laravel,
    | chạy nội bộ (không cần dịch vụ bên thứ 3 như Pusher).
    | Nếu chưa cài package, tạm để "log" để hệ thống vẫn chạy bình
    | thường (event chỉ được ghi log thay vì bắn qua socket).
    |
    */

    'default' => env('BROADCAST_CONNECTION', 'log'),

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                'host' => env('REVERB_HOST'),
                'port' => env('REVERB_PORT', 443),
                'scheme' => env('REVERB_SCHEME', 'https'),
                'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
            ],
            'client_options' => [
                // Guzzle client options: https://docs.guzzlephp.org/en/stable/request-options.html
            ],
        ],

        'support-reverb' => [
            'driver' => 'reverb',
            'key' => env('SUPPORT_REVERB_APP_KEY', env('REVERB_APP_KEY')),
            'secret' => env('SUPPORT_REVERB_APP_SECRET', env('REVERB_APP_SECRET')),
            'app_id' => env('SUPPORT_REVERB_APP_ID', env('REVERB_APP_ID')),
            'options' => [
                'host' => env('SUPPORT_REVERB_HOST', env('REVERB_HOST')),
                'port' => env('SUPPORT_REVERB_PORT', env('REVERB_PORT', 443)),
                'scheme' => env('REVERB_SCHEME', 'https'),
                'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
            ],
            'client_options' => ['connect_timeout' => 0.4, 'timeout' => 0.8],
        ],

        'pusher' => [
            'driver' => 'pusher',
            'key' => env('PUSHER_APP_KEY'),
            'secret' => env('PUSHER_APP_SECRET'),
            'app_id' => env('PUSHER_APP_ID'),
            'options' => [
                'cluster' => env('PUSHER_APP_CLUSTER'),
                'host' => env('PUSHER_HOST') ?: 'api-' . env('PUSHER_APP_CLUSTER', 'mt1') . '.pusher.com',
                'port' => env('PUSHER_PORT', 443),
                'scheme' => env('PUSHER_SCHEME', 'https'),
                'encrypted' => true,
                'useTLS' => env('PUSHER_SCHEME', 'https') === 'https',
            ],
            'client_options' => [
                // Guzzle client options: https://docs.guzzlephp.org/en/stable/request-options.html
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
