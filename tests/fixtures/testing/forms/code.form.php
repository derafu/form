<?php

declare(strict_types=1);

// A code of 2 letters or more, without the spaces around it and in capitals,
// that is AB or CD.
return [
    'schema' => [
        'type' => 'object',
        'properties' => [
            'code' => ['type' => 'string'],
        ],
    ],
    'rules' => [
        'code' => [
            'transform' => ['uppercase'],
            'sanitize' => ['trim'],
            'validate' => ['min_length:2', 'regex:/^[A-Z]+$/', 'in:AB,CD'],
        ],
    ],
    'options' => ['csrf_protection' => false],
];
