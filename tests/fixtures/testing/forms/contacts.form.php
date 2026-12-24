<?php

declare(strict_types=1);

// A list of contacts, each of them with an email.
return [
    'schema' => [
        'type' => 'object',
        'properties' => [
            'contacts' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'email' => ['type' => 'string', 'format' => 'email'],
                    ],
                    'required' => ['email'],
                ],
            ],
        ],
    ],
    'options' => ['csrf_protection' => false],
];
