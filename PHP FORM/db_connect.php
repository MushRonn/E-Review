<?php
$databaseSettings = [
    'DB_HOST' => getenv('DB_HOST'),
    'DB_USER' => getenv('DB_USER'),
    'DB_PASSWORD' => getenv('DB_PASSWORD'),
    'DB_NAME' => getenv('DB_NAME'),
];

foreach ($databaseSettings as $name => $value) {
    if ($value === false) {
        error_log('Missing required database environment variable: ' . $name);
        http_response_code(500);
        exit('Database configuration is incomplete.');
    }
}

$conn = new mysqli(
    $databaseSettings['DB_HOST'],
    $databaseSettings['DB_USER'],
    $databaseSettings['DB_PASSWORD'],
    $databaseSettings['DB_NAME']
);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database connection is unavailable.');
}

if (!$conn->set_charset('utf8mb4')) {
    error_log('Failed to configure the database character set: ' . $conn->error);
    http_response_code(500);
    exit('Database connection is unavailable.');
}
