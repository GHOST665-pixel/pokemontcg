<?php

declare(strict_types=1);

/**
 * Configuração local do MySQL.
 *
 * As credenciais podem ser definidas por variáveis de ambiente (DB_HOST,
 * DB_PORT, DB_NAME, DB_USER e DB_PASS) ou em config/database.local.php.
 */

$config = [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_NAME') ?: 'pokemontcg',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASS') ?: '',
];

$localConfigPath = __DIR__ . '/database.local.php';

if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;

    if (!is_array($localConfig)) {
        throw new RuntimeException('config/database.local.php deve retornar um array.');
    }

    $config = array_merge($config, $localConfig);
}

return $config;
