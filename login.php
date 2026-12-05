<?php

declare(strict_types=1);

session_start();

if (!empty($_SESSION['usuario_id'])) {
    header('Location: collection.html');
    exit;
}

function escapeHtml(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$usuario_email = '';
$error = null;
$databaseError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_email = strtolower(trim((string) ($_POST['usuario_email'] ?? '')));
    $usuario_senha = (string) ($_POST['usuario_senha'] ?? '');

    if (!filter_var($usuario_email, FILTER_VALIDATE_EMAIL) || $usuario_senha === '') {
        $error = 'Informe um e-mail válido e uma senha.';
    } else {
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
                'SELECT usuario_id, usuario_username, usuario_primnome, usuario_sobrenome, usuario_email
                 FROM usuario
                 WHERE usuario_email = :usuario_email AND usuario_senha = :usuario_senha
                 LIMIT 1'
            );
            $statement->bindValue(':usuario_email', $usuario_email, PDO::PARAM_STR);
            $statement->bindValue(':usuario_senha', hash('sha256', $usuario_senha, true), PDO::PARAM_LOB);
            $statement->execute();
            $usuario = $statement->fetch();

            if ($usuario) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int) $usuario['usuario_id'];
                $_SESSION['usuario_username'] = $usuario['usuario_username'];
                $_SESSION['usuario_nome'] = $usuario['usuario_primnome'] . ' ' . $usuario['usuario_sobrenome'];
                $_SESSION['usuario_email'] = $usuario['usuario_email'];

                header('Location: collection.html');
                exit;
            }

            $error = 'E-mail ou senha incorretos.';
        } catch (PDOException $exception) {
            error_log('Erro no login: ' . $exception->getMessage());
            $databaseError = 'Não foi possível conectar ao banco de dados. Verifique se o MySQL está em execução.';
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Acesse sua conta no DexFolio." />
    <meta name="theme-color" content="#17131d" />
    <title>Entrar — DexFolio</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="cadastro.css" />
  </head>

  <body class="cadastro-page">
    <header class="site-header cadastro-header">
      <div class="header-inner">
        <a class="brand" href="index.html" aria-label="DexFolio — página inicial">
          <span class="brand-ball" aria-hidden="true">
            <span class="brand-ball__half"></span>
            <span class="brand-ball__line"></span>
            <span class="brand-ball__button"></span>
          </span>
          <span class="brand-copy">
            <strong>DexFolio</strong>
            <small>Seu fichário de cartas</small>
          </span>
        </a>
        <a class="button button--ghost cadastro-header__back" href="index.html">Voltar para a home</a>
      </div>
    </header>

    <main class="cadastro-main">
      <section class="cadastro-layout" aria-labelledby="login-title">
        <div class="cadastro-intro">
          <span class="cadastro-kicker"><span aria-hidden="true">✦</span> Bem-vindo de volta</span>
          <h1 id="login-title">Sua coleção está esperando.</h1>
          <p class="cadastro-intro__text">
            Entre com seu e-mail e sua senha para acessar seu fichário digital.
          </p>
        </div>

        <div class="cadastro-card">
          <div class="cadastro-card__heading">
            <span>Entrar</span>
            <h2>Acesse sua conta</h2>
            <p>Use os dados cadastrados para continuar.</p>
          </div>

          <?php if ($error !== null): ?>
            <div class="cadastro-alert cadastro-alert--error" role="alert">
              <span aria-hidden="true">!</span>
              <p><?= escapeHtml($error) ?></p>
            </div>
          <?php endif; ?>

          <?php if ($databaseError !== null): ?>
            <div class="cadastro-alert cadastro-alert--error" role="alert">
              <span aria-hidden="true">!</span>
              <p><?= escapeHtml($databaseError) ?></p>
            </div>
          <?php endif; ?>

          <form class="cadastro-form" method="post" action="login.php">
            <div class="form-field">
              <label for="usuario_email">E-mail</label>
              <input
                class="form-control"
                id="usuario_email"
                name="usuario_email"
                type="email"
                value="<?= escapeHtml($usuario_email) ?>"
                maxlength="60"
                autocomplete="email"
                placeholder="voce@exemplo.com"
                required
              />
            </div>

            <div class="form-field">
              <label for="usuario_senha">Senha</label>
              <input
                class="form-control"
                id="usuario_senha"
                name="usuario_senha"
                type="password"
                maxlength="72"
                autocomplete="current-password"
                placeholder="Digite sua senha"
                required
              />
            </div>

            <button class="button button--primary cadastro-submit" type="submit">Entrar</button>
          </form>

          <p class="cadastro-privacy">
            Ainda não tem conta? <a href="cadastro.php">Criar conta</a>
          </p>
        </div>
      </section>
    </main>
  </body>
</html>
