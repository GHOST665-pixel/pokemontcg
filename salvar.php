<?php

declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cadastro.php', true, 303);
    exit;
}

function textLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function onlyNumbers(string $value): string
{
    return preg_replace('/\D/', '', $value) ?? '';
}

function redirectToForm(array $errors, array $oldInput, ?string $databaseError = null): void
{
    $_SESSION['cadastro_erros'] = $errors;
    $_SESSION['cadastro_dados'] = $oldInput;

    if ($databaseError !== null) {
        $_SESSION['cadastro_erro_banco'] = $databaseError;
    }

    header('Location: cadastro.php', true, 303);
    exit;
}

$usuario_username = trim((string) ($_POST['usuario_username'] ?? ''));
$usuario_primnome = trim((string) ($_POST['usuario_primnome'] ?? ''));
$usuario_sobrenome = trim((string) ($_POST['usuario_sobrenome'] ?? ''));
$usuario_email = strtolower(trim((string) ($_POST['usuario_email'] ?? '')));
$usuario_telefone = onlyNumbers((string) ($_POST['usuario_telefone'] ?? ''));
$usuario_senha = (string) ($_POST['usuario_senha'] ?? '');
$usuario_senha_confirmacao = (string) ($_POST['usuario_senha_confirmacao'] ?? '');
$submittedToken = (string) ($_POST['csrf_token'] ?? '');
$sessionToken = $_SESSION['csrf_token'] ?? '';

$oldInput = [
    'usuario_username' => $usuario_username,
    'usuario_primnome' => $usuario_primnome,
    'usuario_sobrenome' => $usuario_sobrenome,
    'usuario_email' => $usuario_email,
    'usuario_telefone' => $usuario_telefone,
];
$errors = [];

if (
    !is_string($sessionToken)
    || $sessionToken === ''
    || $submittedToken === ''
    || !hash_equals($sessionToken, $submittedToken)
) {
    $errors['form'] = 'A sessão do formulário expirou. Atualize a página e tente novamente.';
}

if (textLength($usuario_primnome) < 2 || textLength($usuario_primnome) > 45) {
    $errors['usuario_primnome'] = 'Informe o primeiro nome com entre 2 e 45 caracteres.';
}

if (textLength($usuario_sobrenome) < 2 || textLength($usuario_sobrenome) > 90) {
    $errors['usuario_sobrenome'] = 'Informe o sobrenome com entre 2 e 90 caracteres.';
}

if (textLength($usuario_username) < 3 || textLength($usuario_username) > 45) {
    $errors['usuario_username'] = 'Informe um nome de usuário com entre 3 e 45 caracteres.';
}

if (!filter_var($usuario_email, FILTER_VALIDATE_EMAIL) || strlen($usuario_email) > 60) {
    $errors['usuario_email'] = 'Informe um e-mail válido com até 60 caracteres.';
}

if ($usuario_telefone !== '' && !preg_match('/^\d{10,11}$/', $usuario_telefone)) {
    $errors['usuario_telefone'] = 'Quando informado, o telefone deve ter DDD e 10 ou 11 números.';
}

if (strlen($usuario_senha) < 8 || strlen($usuario_senha) > 72) {
    $errors['usuario_senha'] = 'A senha deve ter entre 8 e 72 caracteres.';
} elseif (!preg_match('/[A-Za-z]/', $usuario_senha) || !preg_match('/[0-9]/', $usuario_senha)) {
    $errors['usuario_senha'] = 'A senha deve combinar pelo menos uma letra e um número.';
}

if ($usuario_senha !== $usuario_senha_confirmacao) {
    $errors['usuario_senha_confirmacao'] = 'As senhas não conferem.';
}

if ($errors !== []) {
    redirectToForm($errors, $oldInput);
}

try {
    $config = require __DIR__ . '/config/database.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['database']
    );

    $pdo = new PDO($dsn, (string) $config['username'], (string) $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $statement = $pdo->prepare(
        'INSERT INTO usuario (
            usuario_username,
            usuario_senha,
            usuario_primnome,
            usuario_sobrenome,
            usuario_email,
            usuario_telefone
        ) VALUES (
            :usuario_username,
            :usuario_senha,
            :usuario_primnome,
            :usuario_sobrenome,
            :usuario_email,
            :usuario_telefone
        )'
    );

    $statement->bindValue(':usuario_username', $usuario_username, PDO::PARAM_STR);
    $statement->bindValue(':usuario_senha', hash('sha256', $usuario_senha, true), PDO::PARAM_LOB);
    $statement->bindValue(':usuario_primnome', $usuario_primnome, PDO::PARAM_STR);
    $statement->bindValue(':usuario_sobrenome', $usuario_sobrenome, PDO::PARAM_STR);
    $statement->bindValue(':usuario_email', $usuario_email, PDO::PARAM_STR);

    if ($usuario_telefone === '') {
        $statement->bindValue(':usuario_telefone', null, PDO::PARAM_NULL);
    } else {
        $statement->bindValue(':usuario_telefone', $usuario_telefone, PDO::PARAM_STR);
    }

    $statement->execute();

    session_regenerate_id(true);
    $_SESSION['cadastro_sucesso'] = 'Conta criada com sucesso.';
    header('Location: cadastro.php?cadastro=sucesso', true, 303);
    exit;
} catch (PDOException $exception) {
    $driverErrorCode = (int) ($exception->errorInfo[1] ?? 0);
    $exceptionMessage = strtolower($exception->getMessage());
    $databaseError = null;

    if ($driverErrorCode === 1062 && str_contains($exceptionMessage, 'usuario_username')) {
        $errors['usuario_username'] = 'Este nome de usuário já está cadastrado.';
    } elseif ($driverErrorCode === 1062) {
        $errors['usuario_email'] = 'Já existe uma conta cadastrada com este e-mail.';
    } elseif ($driverErrorCode === 1146) {
        $databaseError = 'A tabela usuario não foi encontrada. Execute database/schema.sql no MySQL Workbench.';
    } elseif ($driverErrorCode === 1049) {
        $databaseError = 'O banco pokemontcg não foi encontrado. Execute database/schema.sql no MySQL Workbench.';
    } elseif ($driverErrorCode === 1054) {
        $databaseError = 'A estrutura da tabela usuario está diferente do banco esperado. Execute database/schema.sql.';
    } else {
        $databaseError = 'Não foi possível conectar ao banco de dados. Verifique as credenciais e se o MySQL está em execução.';
    }

    error_log('Falha no cadastro: ' . $exception->getMessage());
    redirectToForm($errors, $oldInput, $databaseError);
} catch (Throwable $exception) {
    error_log('Falha inesperada no cadastro: ' . $exception->getMessage());
    redirectToForm([], $oldInput, 'Não foi possível concluir o cadastro. Tente novamente.');
}
