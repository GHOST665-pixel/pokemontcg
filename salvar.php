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

function isValidCpf(string $cpf): bool
{
    if (!preg_match('/^\d{11}$/', $cpf) || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    for ($position = 9; $position < 11; $position++) {
        $sum = 0;

        for ($index = 0; $index < $position; $index++) {
            $sum += (int) $cpf[$index] * (($position + 1) - $index);
        }

        $digit = ((10 * $sum) % 11) % 10;

        if ((int) $cpf[$position] !== $digit) {
            return false;
        }
    }

    return true;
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

$name = trim((string) ($_POST['name'] ?? ''));
$cpf = onlyNumbers((string) ($_POST['cpf'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$contact = onlyNumbers((string) ($_POST['contact'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
$submittedToken = (string) ($_POST['csrf_token'] ?? '');
$sessionToken = $_SESSION['csrf_token'] ?? '';

$oldInput = [
    'name' => $name,
    'cpf' => $cpf,
    'email' => $email,
    'contact' => $contact,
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

if (textLength($name) < 2 || textLength($name) > 70) {
    $errors['name'] = 'Informe um nome com entre 2 e 70 caracteres.';
}

if (!isValidCpf($cpf)) {
    $errors['cpf'] = 'Informe um CPF válido com 11 números.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 70) {
    $errors['email'] = 'Informe um e-mail válido com até 70 caracteres.';
}

if (!preg_match('/^\d{10,11}$/', $contact)) {
    $errors['contact'] = 'Informe um telefone com DDD, contendo 10 ou 11 números.';
}

if (strlen($password) < 8 || strlen($password) > 72) {
    $errors['password'] = 'A senha deve ter entre 8 e 72 caracteres.';
} elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $errors['password'] = 'A senha deve combinar pelo menos uma letra e um número.';
}

if ($password !== $passwordConfirmation) {
    $errors['password_confirmation'] = 'As senhas não conferem.';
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

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if ($passwordHash === false) {
        throw new RuntimeException('Não foi possível gerar o hash da senha.');
    }

    $statement = $pdo->prepare(
        'INSERT INTO USUARIO
            (NOME_USUARIO, CPF_USUARIO, EMAIL_USUARIO, CONTATO_USUARIO, SENHA_USUARIO)
         VALUES
            (:name, :cpf, :email, :contact, :password_hash)'
    );
    $statement->execute([
        ':name' => $name,
        ':cpf' => $cpf,
        ':email' => $email,
        ':contact' => $contact,
        ':password_hash' => $passwordHash,
    ]);

    session_regenerate_id(true);
    $_SESSION['cadastro_sucesso'] = 'Conta criada com sucesso. Você já pode acessar o DexFolio.';
    header('Location: cadastro.php?cadastro=sucesso', true, 303);
    exit;
} catch (PDOException $exception) {
    $driverErrorCode = (int) ($exception->errorInfo[1] ?? 0);
    $exceptionMessage = strtolower($exception->getMessage());
    $databaseError = null;

    if ($driverErrorCode === 1062 && str_contains($exceptionMessage, 'cpf')) {
        $errors['cpf'] = 'Este CPF já está cadastrado.';
    } elseif ($driverErrorCode === 1062) {
        $errors['email'] = 'Já existe uma conta cadastrada com este e-mail.';
    } elseif ($driverErrorCode === 1146) {
        $databaseError = 'A tabela USUARIO não foi encontrada. Execute database/schema.sql no MySQL Workbench.';
    } elseif ($driverErrorCode === 1049) {
        $databaseError = 'O banco POKEMON não foi encontrado. Execute database/schema.sql no MySQL Workbench.';
    } elseif ($driverErrorCode === 1054) {
        $databaseError = 'A estrutura da tabela USUARIO está desatualizada. Execute database/migration-usuario.sql.';
    } else {
        $databaseError = 'Não foi possível conectar ao banco de dados. Verifique as credenciais e se o MySQL está em execução.';
    }

    error_log('Falha no cadastro: ' . $exception->getMessage());
    redirectToForm($errors, $oldInput, $databaseError);
} catch (Throwable $exception) {
    error_log('Falha inesperada no cadastro: ' . $exception->getMessage());
    redirectToForm([], $oldInput, 'Não foi possível concluir o cadastro. Tente novamente.');
}
