<?php

declare(strict_types=1);

// A name of 2 characters or more, and an optional email.
return [
    'schema' => [
        'type' => 'object',
        'properties' => [
            'name' => ['type' => 'string', 'minLength' => 2],
            'email' => ['type' => 'string', 'format' => 'email'],
        ],
        'required' => ['name'],
    ],
    'options' => ['csrf_protection' => false],
];
