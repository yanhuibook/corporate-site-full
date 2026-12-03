<?php
return [
    'name' => env('SESSION_NAME', 'corporate_session'),
    'type' => 'file',
    'store' => null,
    'expire' => (int) env('SESSION_EXPIRE', 7200),
    'prefix' => '',
    'auto_start' => true,
    'httponly' => true,
    'secure' => false,
    'samesite' => 'Lax',
];
