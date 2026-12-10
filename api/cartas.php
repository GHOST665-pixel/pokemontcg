<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/tcgdex.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (usuarioLogadoId() === null) {
    http_response_code(401);
    echo json_encode(['error' => 'Faça login para pesquisar cartas.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $id = trim((string) ($_GET['id'] ?? ''));

    if ($id !== '') {
        $card = buscarCartaTcgdex($id);

        if ($card === null) {
            http_response_code(404);
            echo json_encode(['error' => 'Carta não encontrada na TCGdex.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode(['card' => $card], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $query = trim((string) ($_GET['q'] ?? ''));

    if (strlen($query) < 2) {
        http_response_code(422);
        echo json_encode(['error' => 'Digite pelo menos 2 caracteres para pesquisar.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $cards = buscarCartasTcgdex($query);
    echo json_encode(['cards' => $cards], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    error_log('Erro na integração TCGdex: ' . $exception->getMessage());
    http_response_code(502);
    echo json_encode(['error' => 'Não foi possível consultar a TCGdex agora. Tente novamente.'], JSON_UNESCAPED_UNICODE);
}
