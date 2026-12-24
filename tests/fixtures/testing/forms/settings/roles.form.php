<?php

declare(strict_types=1);

// Two roles or more, each of them one of the roles that can be given.
return [
    'schema' => [
        'type' => 'object',
        'properties' => [
            'roles' => [
                'type' => 'array',
                'minItems' => 2,
                'items' => ['type' => 'string', 'enum' => ['admin', 'member']],
            ],
        ],
        'required' => ['roles'],
    ],
    'options' => ['csrf_protection' => false],
];
