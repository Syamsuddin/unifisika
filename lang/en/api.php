<?php

// API v1 error envelope messages (docs/14). Language follows the `bahasa` parameter.
return [
    'errors' => [
        'validation_failed' => 'Invalid parameters.',
        'not_found' => 'Not found.',
        'method_not_allowed' => 'Method not allowed. API v1 only accepts GET.',
        'too_many_requests' => 'Too many requests. Try again shortly.',
        'http_error' => 'The request could not be processed.',
        'server_error' => 'A server error occurred.',
    ],
    'set' => [
        'too_many' => 'A set may contain at most :max theories.',
        'invalid' => 'Invalid slug: :slugs.',
        'unknown' => 'Unknown theory: :slugs.',
        'empty' => 'The set contains only supporting mathematics theories, which are not counted.',
    ],
];
