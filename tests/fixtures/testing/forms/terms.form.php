<?php

declare(strict_types=1);

// The terms: a box that must be checked, and a signature that is cast to a
// text with the other name of its cast.
return [
    'schema' => [
        'type' => 'object',
        'properties' => [
            'accept' => ['type' => 'boolean', 'const' => true],
            'signature' => ['type' => 'string'],
        ],
    ],
    'rules' => [
        'signature' => ['cast' => 'str'],
    ],
    'options' => ['csrf_protection' => false],
];
