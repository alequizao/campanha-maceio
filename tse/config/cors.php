<?php

return [
    'paths'                 => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods'       => ['GET','POST','OPTIONS'],
    'allowed_origins'       => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers'       => ['*'],
    'exposed_headers'       => [],
    'max_age'               => 3600,
    'supports_credentials'  => false,
];
