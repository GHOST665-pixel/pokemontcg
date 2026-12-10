<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/tcgdex.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

$usuarioId = exigeLogin();
$pdo = db();

function redirecionaFichario(string $destino): never
{
    header('Location: ' . $destino, true, 303);
    exit;
}

function tamanhoTexto(string $valor): int
{
    return function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
}

function ficharioDoUsuario(PDO $pdo, int $ficharioId, int $usuarioId): ?array
{
    $statement = $pdo->prepare('SELECT * FROM fichario WHERE fichario_id = :id AND usuario_id = :usuario_id LIMIT 1');
    $statement->execute([':id' => $ficharioId, ':usuario_id' => $usuarioId]);
    $fichario = $statement->fetch();

    return $fichario ?: null;
}

if (!csrfValido($_POST['csrf_token'] ?? null)) {
    defineMensagem('erro', 'A sessão expirou. Atualize a página e tente novamente.');
    redirecionaFichario('perfil.php');
}

$action = (string) ($_POST['action'] ?? '');

try {
    if ($action === 'create') {
        $nome = trim((string) ($_POST['fichario_nome'] ?? ''));
        $espacos = filter_input(INPUT_POST, 'fichario_espacos', FILTER_VALIDATE_INT);

        if ($nome === '') {
            $nome = 'Meu fichário';
        }

        if (tamanhoTexto($nome) > 80) {
            throw new InvalidArgumentException('O nome do fichário deve ter até 80 caracteres.');
        }

        if (!in_array($espacos, [60, 155, 200], true)) {
            throw new InvalidArgumentException('Selecione um tamanho válido para o fichário.');
        }

        $statement = $pdo->prepare(
            'INSERT INTO fichario (fichario_nome, fichario_espacos, fichario_publico, usuario_id)
             VALUES (:nome, :espacos, 1, :usuario_id)'
        );
        $statement->execute([
            ':nome' => $nome,
            ':espacos' => $espacos,
            ':usuario_id' => $usuarioId,
        ]);

        $ficharioId = (int) $pdo->lastInsertId();
        defineMensagem('sucesso', 'Fichário criado em branco. Agora você pode adicionar cartas.');
        redirecionaFichario('fichario.php?id=' . $ficharioId);
    }

    $ficharioId = filter_input(INPUT_POST, 'fichario_id', FILTER_VALIDATE_INT);

    if (!$ficharioId || $ficharioId < 1) {
        throw new InvalidArgumentException('Fichário inválido.');
    }

    $fichario = ficharioDoUsuario($pdo, $ficharioId, $usuarioId);

    if ($fichario === null) {
        throw new InvalidArgumentException('Fichário não encontrado ou sem permissão de acesso.');
    }

    if ($action === 'rename') {
        $nome = trim((string) ($_POST['fichario_nome'] ?? ''));

        if ($nome === '') {
            $nome = 'Meu fichário';
        }

        if (tamanhoTexto($nome) > 80) {
            throw new InvalidArgumentException('O nome do fichário deve ter até 80 caracteres.');
        }

        $statement = $pdo->prepare('UPDATE fichario SET fichario_nome = :nome WHERE fichario_id = :id AND usuario_id = :usuario_id');
        $statement->execute([':nome' => $nome, ':id' => $ficharioId, ':usuario_id' => $usuarioId]);
        defineMensagem('sucesso', 'Nome do fichário atualizado.');
        redirecionaFichario('fichario.php?id=' . $ficharioId);
    }

    if ($action === 'delete_binder') {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM carta WHERE fichario_id = :id')->execute([':id' => $ficharioId]);
        $pdo->prepare('DELETE FROM fichario WHERE fichario_id = :id AND usuario_id = :usuario_id')->execute([
            ':id' => $ficharioId,
            ':usuario_id' => $usuarioId,
        ]);
        $pdo->commit();

        defineMensagem('sucesso', 'Fichário excluído.');
        redirecionaFichario('perfil.php');
    }

    $slot = filter_input(INPUT_POST, 'slot', FILTER_VALIDATE_INT);

    if ($slot === false || $slot < 0 || $slot >= (int) $fichario['fichario_espacos']) {
        throw new InvalidArgumentException('A posição escolhida não pertence a este fichário.');
    }

    if ($action === 'delete_card') {
        $statement = $pdo->prepare('DELETE FROM carta WHERE fichario_id = :fichario_id AND carta_slot = :slot');
        $statement->execute([':fichario_id' => $ficharioId, ':slot' => $slot]);
        defineMensagem('sucesso', 'Carta removida do fichário.');
        redirecionaFichario('fichario.php?id=' . $ficharioId);
    }

    if ($action === 'save_card') {
        $apiId = trim((string) ($_POST['carta_api_id'] ?? ''));
        $card = buscarCartaTcgdex($apiId);

        if ($card === null) {
            throw new InvalidArgumentException('A carta informada não foi encontrada na TCGdex.');
        }

        $dadosJson = json_encode($card['raw'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $statement = $pdo->prepare(
            'INSERT INTO carta (
                carta_nome, carta_slot, carta_titulo, carta_imagem, carta_raridade,
                carta_colecao, carta_numero, carta_dados, fichario_id
            ) VALUES (
                :api_id, :slot, :titulo, :imagem, :raridade, :colecao, :numero, :dados, :fichario_id
            )
            ON DUPLICATE KEY UPDATE
                carta_nome = VALUES(carta_nome),
                carta_titulo = VALUES(carta_titulo),
                carta_imagem = VALUES(carta_imagem),
                carta_raridade = VALUES(carta_raridade),
                carta_colecao = VALUES(carta_colecao),
                carta_numero = VALUES(carta_numero),
                carta_dados = VALUES(carta_dados)'
        );
        $statement->execute([
            ':api_id' => $card['id'],
            ':slot' => $slot,
            ':titulo' => $card['name'],
            ':imagem' => $card['image'],
            ':raridade' => $card['rarity'],
            ':colecao' => $card['set'],
            ':numero' => $card['localId'],
            ':dados' => $dadosJson,
            ':fichario_id' => $ficharioId,
        ]);

        defineMensagem('sucesso', 'Carta salva no fichário.');
        redirecionaFichario('fichario.php?id=' . $ficharioId);
    }

    throw new InvalidArgumentException('Ação inválida.');
} catch (InvalidArgumentException $exception) {
    defineMensagem('erro', $exception->getMessage());
} catch (Throwable $exception) {
    error_log('Erro na edição do fichário: ' . $exception->getMessage());
    defineMensagem('erro', 'Não foi possível concluir a operação. Verifique o banco de dados e a conexão com a TCGdex.');
}

$destino = isset($ficharioId) && $ficharioId ? 'fichario.php?id=' . $ficharioId : 'perfil.php';
redirecionaFichario($destino);
