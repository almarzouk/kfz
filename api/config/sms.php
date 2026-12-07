<?php

return [
    'driver' => env('SMS_DRIVER', 'fake'),

    'seven_io' => [
        'api_key' => env('SEVEN_IO_API_KEY'),
        'sender' => env('SEVEN_IO_SENDER', 'WerkstattOS'),
        'webhook_secret' => env('SEVEN_IO_WEBHOOK_SECRET'),
    ],
];
