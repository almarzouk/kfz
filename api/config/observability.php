<?php

return [
    'critical_channels' => [
        [
            'key' => 'sms',
            'label' => 'SMS',
            'config_key' => 'sms.driver',
            'invalid' => ['fake'],
            'requires' => ['sms.seven_io.api_key'],
        ],
        [
            'key' => 'payment',
            'label' => 'Payment',
            'config_key' => 'billing.stripe.fake',
            'invalid' => [true],
            'requires' => ['billing.stripe.secret'],
        ],
        [
            'key' => 'mail',
            'label' => 'Mail',
            'config_key' => 'mail.default',
            'invalid' => ['log', 'array'],
            'requires' => [],
        ],
        [
            'key' => 'pdf',
            'label' => 'PDF rendering',
            'config_key' => 'services.gotenberg.url',
            'invalid' => [''],
            'requires' => [],
        ],
        [
            'key' => 'storage',
            'label' => 'Object storage',
            'config_key' => 'filesystems.default',
            'invalid' => ['local'],
            'requires' => [
                'filesystems.disks.s3.key',
                'filesystems.disks.s3.secret',
                'filesystems.disks.s3.bucket',
            ],
        ],
    ],
];
