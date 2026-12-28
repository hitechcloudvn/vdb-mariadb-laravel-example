<?php

use Pdo\Mysql;

/*
| vDB MariaDB connection.
|
| Host, port, user and the CA certificate come from the customer portal (https://my.hitechcloud.vn).
| Writes go to DB_HOST (primary); reads go to DB_READ_HOST (a read replica) when it is set.
| "sticky" makes reads that follow a write in the same request use the primary, so a user
| always sees what they just saved even when the replica lags.
*/

$tls = array_filter([
    Mysql::ATTR_SSL_CA => env('DB_SSL_CA'),
    // Verify the certificate chain *and* the host name. Never disable in production.
    Mysql::ATTR_SSL_VERIFY_SERVER_CERT => env('DB_SSL_CA') ? (bool) env('DB_SSL_VERIFY', true) : null,
], static fn ($value) => $value !== null);

return [

    'default' => env('DB_CONNECTION', 'mariadb'),

    'connections' => [

        'mariadb' => [
            'driver' => 'mariadb',
            'read' => [
                'host' => array_values(array_filter(array_map('trim', explode(',', (string) (env('DB_READ_HOST') ?: env('DB_HOST', '127.0.0.1')))))),
                'port' => env('DB_READ_PORT') ?: env('DB_PORT', '3306'),
            ],
            'write' => [
                'host' => [env('DB_HOST', '127.0.0.1')],
                'port' => env('DB_PORT', '3306'),
            ],
            'sticky' => true,
            'database' => env('DB_DATABASE', 'notes'),
            'username' => env('DB_USERNAME', 'app'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => '',
            'charset' => 'utf8mb4',
            // Vietnamese sort order; ignores tone marks and case (xin chao = Xin chào).
            'collation' => env('DB_COLLATION', 'utf8mb4_uca1400_vietnamese_ai_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => 'InnoDB',
            'options' => $tls + [
                PDO::ATTR_TIMEOUT => (int) env('DB_CONNECT_TIMEOUT', 5),
            ],
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
