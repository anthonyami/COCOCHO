<?php
return [
    'host' => getenv('DB_HOST') ?: getenv('TIDB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: getenv('TIDB_PORT') ?: '3306',
    'database' => getenv('DB_NAME') ?: getenv('TIDB_DATABASE') ?: 'cococho',
    'username' => getenv('DB_USER') ?: getenv('TIDB_USER') ?: 'root',
    'password' => getenv('DB_PASS') ?: getenv('TIDB_PASSWORD') ?: '',
];
