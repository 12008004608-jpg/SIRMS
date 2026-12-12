<?php
// SIRMS - Automatic Local and Live Database Configuration

// Detect current hostname
$hostName = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Remove port number
$hostName = strtolower(explode(':', $hostName)[0]);

// =====================================
// LOCAL XAMPP CONFIGURATION
// =====================================
if ($hostName === 'localhost' || $hostName === '127.0.0.1') {
    $localDbPassword = getenv('SIRMS_DB_PASSWORD');
    if ($localDbPassword === false) {
        $localDbPassword = getenv('SIRMS_DB_PASS') ?: '';
    }

    return [
        'environment' => 'local',
        'host'        => getenv('SIRMS_DB_HOST') ?: '127.0.0.1',
        'port'        => (int) (getenv('SIRMS_DB_PORT') ?: 3307),
        'database'    => getenv('SIRMS_DB_NAME') ?: 'sirms_db',
        'username'    => getenv('SIRMS_DB_USER') ?: 'root',
        'password'    => $localDbPassword,
    ];
}


// =====================================
// LIVE LINUX SERVER CONFIGURATION
// =====================================

elseif ($hostName === '202.144.157.220') {

    return [
        'environment' => 'live',
        'host'        => getenv('SIRMS_DB_HOST') ?: 'localhost',
        'port'        => (int) (getenv('SIRMS_DB_PORT') ?: 3306),
        'database'    => getenv('SIRMS_DB_NAME') ?: '',
        'username'    => getenv('SIRMS_DB_USER') ?: '',
        'password'    => getenv('SIRMS_DB_PASSWORD') ?: ''
    ];

}

// =====================================
// UNKNOWN ENVIRONMENT
// =====================================

else {

    die('SIRMS Error: Unknown server environment.');

}

