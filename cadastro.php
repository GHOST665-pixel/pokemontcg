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

function escapeHtml(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatTelefone(string $usuario_telefone): string
{
    if (strlen($usuario_telefone) === 11) {
        return sprintf(
            '(%s) %s-%s',
            substr($usuario_telefone, 0, 2),
            substr($usuario_telefone, 2, 5),
            substr($usuario_telefone, 7, 4)
        );
    }

    if (strlen($usuario_telefone) === 10) {
        return sprintf(
            '(%s) %s-%s',
            substr($usuario_telefone, 0, 2),
            substr($usuario_telefone, 2, 4),
            substr($usuario_telefone, 6, 4)
        );
    }

    return $usuario_telefone;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

$errors = isset($_SESSION['cadastro_erros']) && is_array($_SESSION['cadastro_erros'])
    ? $_SESSION['cadastro_erros']
    : [];
$oldInput = isset($_SESSION['cadastro_dados']) && is_array($_SESSION['cadastro_dados'])
    ? $_SESSION['cadastro_dados']
    : [];
$successMessage = isset($_SESSION['cadastro_sucesso'])
    ? (string) $_SESSION['cadastro_sucesso']
    : null;
$databaseError = isset($_SESSION['cadastro_erro_banco'])
    ? (string) $_SESSION['cadastro_erro_banco']
    : null;

unset(
    $_SESSION['cadastro_erros'],
    $_SESSION['cadastro_dados'],
    $_SESSION['cadastro_sucesso'],
    $_SESSION['cadastro_erro_banco']
);

$usuario_username = (string) ($oldInput['usuario_username'] ?? '');
$usuario_primnome = (string) ($oldInput['usuario_primnome'] ?? '');
$usuario_sobrenome = (string) ($oldInput['usuario_sobrenome'] ?? '');
$usuario_email = (string) ($oldInput['usuario_email'] ?? '');
$usuario_telefone = (string) ($oldInput['usuario_telefone'] ?? '');
$token = csrfToken();
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Crie sua conta no DexFolio e organize sua coleção de cartas em um fichário digital 3×3." />
    <meta name="theme-color" content="#17131d" />
    <title>Criar conta — DexFolio</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="cadastro.css" />
  </head>

  <body class="cadastro-page">
    <div class="page-glow page-glow--orange" aria-hidden="true"></div>
    <div class="page-glow page-glow--purple" aria-hidden="true"></div>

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
      <section class="cadastro-layout" aria-labelledby="cadastro-title">
        <div class="cadastro-intro">
          <span class="cadastro-kicker"><span aria-hidden="true">✦</span> Sua coleção, do seu jeito</span>
          <h1 id="cadastro-title">Comece a organizar o que importa.</h1>
          <p class="cadastro-intro__text">
            Crie sua conta para guardar sua coleção, reorganizar cartas entre as folhas e
            acompanhar valores sem perder o seu fichário de verdade.
          </p>

          <ul class="cadastro-benefits">
            <li>
              <span aria-hidden="true">01</span>
              <div><strong>Organize em 3×3</strong><p>Visualize cada folha como no fichário físico.</p></div>
            </li>
            <li>
              <span aria-hidden="true">02</span>
              <div><strong>Encontre rapidamente</strong><p>Busque por nome, set, número ou raridade.</p></div>
            </li>
            <li>
              <span aria-hidden="true">03</span>
              <div><strong>Acompanhe valores</strong><p>Consulte os totais Liga e Myp da coleção.</p></div>
            </li>
          </ul>
        </div>

        <div class="cadastro-card">
          <div class="cadastro-card__heading">
            <span>Criar conta</span>
            <h2>Seu próximo fichário começa aqui.</h2>
            <p>Preencha os dados abaixo. Leva menos de um minuto.</p>
          </div>

          <?php if ($successMessage !== null): ?>
            <div class="cadastro-alert cadastro-alert--success" role="status">
              <span aria-hidden="true">✓</span>
              <p><?= escapeHtml($successMessage) ?> <a href="login.php">Entrar</a></p>
            </div>
          <?php endif; ?>

          <?php if ($databaseError !== null): ?>
            <div class="cadastro-alert cadastro-alert--error" role="alert">
              <span aria-hidden="true">!</span>
              <p><?= escapeHtml($databaseError) ?></p>
            </div>
          <?php endif; ?>

          <?php if (isset($errors['form'])): ?>
            <div class="cadastro-alert cadastro-alert--error" role="alert">
              <span aria-hidden="true">!</span>
              <p><?= escapeHtml($errors['form']) ?></p>
            </div>
          <?php elseif ($errors !== []): ?>
            <div class="cadastro-alert cadastro-alert--error" role="alert">
              <span aria-hidden="true">!</span>
              <p>Revise os campos destacados e tente novamente.</p>
            </div>
          <?php endif; ?>

          <form class="cadastro-form" method="post" action="salvar.php">
            <input type="hidden" name="csrf_token" value="<?= escapeHtml($token) ?>" />

            <div class="form-row">
              <div class="form-field">
                <label for="usuario_primnome">Primeiro nome</label>
                <input
                  class="form-control<?= isset($errors['usuario_primnome']) ? ' is-invalid' : '' ?>"
                  id="usuario_primnome"
                  name="usuario_primnome"
                  type="text"
                  value="<?= escapeHtml($usuario_primnome) ?>"
                  minlength="2"
                  maxlength="45"
                  autocomplete="given-name"
                  placeholder="Seu primeiro nome"
                  required
                  <?= isset($errors['usuario_primnome']) ? 'aria-invalid="true" aria-describedby="usuario_primnome-error"' : '' ?>
                />
                <?php if (isset($errors['usuario_primnome'])): ?>
                  <span class="form-error" id="usuario_primnome-error"><?= escapeHtml($errors['usuario_primnome']) ?></span>
                <?php endif; ?>
              </div>

              <div class="form-field">
                <label for="usuario_sobrenome">Sobrenome</label>
                <input
                  class="form-control<?= isset($errors['usuario_sobrenome']) ? ' is-invalid' : '' ?>"
                  id="usuario_sobrenome"
                  name="usuario_sobrenome"
                  type="text"
                  value="<?= escapeHtml($usuario_sobrenome) ?>"
                  minlength="2"
                  maxlength="90"
                  autocomplete="family-name"
                  placeholder="Seu sobrenome"
                  required
                  <?= isset($errors['usuario_sobrenome']) ? 'aria-invalid="true" aria-describedby="usuario_sobrenome-error"' : '' ?>
                />
                <?php if (isset($errors['usuario_sobrenome'])): ?>
                  <span class="form-error" id="usuario_sobrenome-error"><?= escapeHtml($errors['usuario_sobrenome']) ?></span>
                <?php endif; ?>
              </div>
            </div>

            <div class="form-field">
              <label for="usuario_username">Nome de usuário</label>
              <input
                class="form-control<?= isset($errors['usuario_username']) ? ' is-invalid' : '' ?>"
                id="usuario_username"
                name="usuario_username"
                type="text"
                value="<?= escapeHtml($usuario_username) ?>"
                minlength="3"
                maxlength="45"
                autocomplete="username"
                placeholder="Escolha um nome de usuário"
                required
                <?= isset($errors['usuario_username']) ? 'aria-invalid="true" aria-describedby="usuario_username-error"' : '' ?>
              />
              <?php if (isset($errors['usuario_username'])): ?>
                <span class="form-error" id="usuario_username-error"><?= escapeHtml($errors['usuario_username']) ?></span>
              <?php endif; ?>
            </div>

            <div class="form-field">
              <label for="usuario_email">E-mail</label>
              <input
                class="form-control<?= isset($errors['usuario_email']) ? ' is-invalid' : '' ?>"
                id="usuario_email"
                name="usuario_email"
                type="email"
                value="<?= escapeHtml($usuario_email) ?>"
                maxlength="60"
                autocomplete="email"
                inputmode="email"
                placeholder="voce@exemplo.com"
                required
                <?= isset($errors['usuario_email']) ? 'aria-invalid="true" aria-describedby="usuario_email-error"' : '' ?>
              />
              <?php if (isset($errors['usuario_email'])): ?>
                <span class="form-error" id="usuario_email-error"><?= escapeHtml($errors['usuario_email']) ?></span>
              <?php endif; ?>
            </div>

            <div class="form-field">
              <label for="usuario_telefone">Telefone (opcional)</label>
              <input
                class="form-control<?= isset($errors['usuario_telefone']) ? ' is-invalid' : '' ?>"
                id="usuario_telefone"
                name="usuario_telefone"
                type="tel"
                value="<?= escapeHtml(formatTelefone($usuario_telefone)) ?>"
                maxlength="15"
                inputmode="tel"
                autocomplete="tel"
                placeholder="(11) 99999-9999"
                <?= isset($errors['usuario_telefone']) ? 'aria-invalid="true" aria-describedby="usuario_telefone-error"' : '' ?>
              />
              <?php if (isset($errors['usuario_telefone'])): ?>
                <span class="form-error" id="usuario_telefone-error"><?= escapeHtml($errors['usuario_telefone']) ?></span>
              <?php endif; ?>
            </div>

            <div class="form-field">
              <label for="usuario_senha">Senha</label>
              <input
                class="form-control<?= isset($errors['usuario_senha']) ? ' is-invalid' : '' ?>"
                id="usuario_senha"
                name="usuario_senha"
                type="password"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                placeholder="Crie uma senha segura"
                required
                <?= isset($errors['usuario_senha']) ? 'aria-invalid="true" aria-describedby="password-help usuario_senha-error"' : 'aria-describedby="password-help"' ?>
              />
              <span class="form-help" id="password-help">Use pelo menos 8 caracteres, uma letra e um número.</span>
              <?php if (isset($errors['usuario_senha'])): ?>
                <span class="form-error" id="usuario_senha-error"><?= escapeHtml($errors['usuario_senha']) ?></span>
              <?php endif; ?>
            </div>

            <div class="form-field">
              <label for="usuario_senha_confirmacao">Confirme sua senha</label>
              <input
                class="form-control<?= isset($errors['usuario_senha_confirmacao']) ? ' is-invalid' : '' ?>"
                id="usuario_senha_confirmacao"
                name="usuario_senha_confirmacao"
                type="password"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                placeholder="Repita sua senha"
                required
                <?= isset($errors['usuario_senha_confirmacao']) ? 'aria-invalid="true" aria-describedby="usuario_senha_confirmacao-error"' : '' ?>
              />
              <?php if (isset($errors['usuario_senha_confirmacao'])): ?>
                <span class="form-error" id="usuario_senha_confirmacao-error"><?= escapeHtml($errors['usuario_senha_confirmacao']) ?></span>
              <?php endif; ?>
            </div>

            <button class="button button--primary cadastro-submit" type="submit">
              Criar minha conta
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
            </button>

            <p class="cadastro-privacy">Sua senha é armazenada como hash SHA-256, nunca em texto puro.</p>
          </form>
        </div>
      </section>
    </main>

    <footer class="cadastro-footer">
      <p>© 2026 DexFolio. Sua coleção, melhor organizada.</p>
    </footer>
  </body>
</html>
