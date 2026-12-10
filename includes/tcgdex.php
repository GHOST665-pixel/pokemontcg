<?php

declare(strict_types=1);

function tcgdexGet(string $path): ?array
{
    $url = 'https://api.tcgdex.net/v2/' . ltrim($path, '/');
    $status = 0;
    $body = false;

    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 2,
            CURLOPT_USERAGENT => 'DexFolio/1.0 (trabalho escolar)',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($body === false) {
            throw new RuntimeException('Falha ao consultar a TCGdex: ' . $curlError);
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 15,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\nUser-Agent: DexFolio/1.0\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $context);

        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
            $status = (int) $matches[1];
        }

        if ($body === false) {
            throw new RuntimeException('Não foi possível acessar a TCGdex.');
        }
    }

    if ($status === 404) {
        return null;
    }

    if ($status < 200 || $status >= 300) {
        throw new RuntimeException('A TCGdex respondeu com HTTP ' . $status . '.');
    }

    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    return is_array($data) ? $data : null;
}

function imagemTcgdex(mixed $image): ?string
{
    if (!is_string($image) || trim($image) === '') {
        return null;
    }

    return rtrim($image, '/') . '/high.webp';
}

function normalizaCartaResumo(array $card): array
{
    return [
        'id' => (string) ($card['id'] ?? ''),
        'localId' => (string) ($card['localId'] ?? ''),
        'name' => (string) ($card['name'] ?? $card['id'] ?? ''),
        'image' => imagemTcgdex($card['image'] ?? null),
    ];
}

function buscarCartasTcgdex(string $query): array
{
    $query = trim($query);

    if (strlen($query) < 2) {
        return [];
    }

    foreach (['pt', 'en'] as $language) {
        $path = $language . '/cards?' . http_build_query([
            'name' => $query,
            'pagination:page' => 1,
            'pagination:itemsPerPage' => 24,
        ]);
        $cards = tcgdexGet($path) ?? [];

        if ($cards !== []) {
            return array_values(array_map('normalizaCartaResumo', array_slice($cards, 0, 24)));
        }
    }

    return [];
}

function buscarCartaTcgdex(string $id): ?array
{
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $id)) {
        return null;
    }

    $card = null;

    foreach (['pt', 'en'] as $language) {
        $card = tcgdexGet($language . '/cards/' . rawurlencode($id));

        if (is_array($card)) {
            break;
        }
    }

    if (!is_array($card) || empty($card['id'])) {
        return null;
    }

    return [
        'id' => (string) $card['id'],
        'localId' => (string) ($card['localId'] ?? ''),
        'name' => (string) ($card['name'] ?? $card['id']),
        'image' => imagemTcgdex($card['image'] ?? null),
        'rarity' => isset($card['rarity']) ? (string) $card['rarity'] : null,
        'set' => isset($card['set']['name']) ? (string) $card['set']['name'] : null,
        'category' => isset($card['category']) ? (string) $card['category'] : null,
        'hp' => isset($card['hp']) ? (int) $card['hp'] : null,
        'types' => array_values(array_map('strval', (array) ($card['types'] ?? []))),
        'raw' => $card,
    ];
}
