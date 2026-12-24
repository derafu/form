<?php

declare(strict_types=1);

// A quantity: a whole number of 1 or more.
return [
    'schema' => [
        'type' => 'object',
        'properties' => [
            'quantity' => ['type' => 'integer', 'minimum' => 1],
        ],
        'required' => ['quantity'],
    ],
    'options' => ['csrf_protection' => false],
];
