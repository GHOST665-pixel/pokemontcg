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

function formatCpf(string $cpf): string
{
    if (strlen($cpf) !== 11) {
        return $cpf;
    }

    return sprintf(
        '%s.%s.%s-%s',
        substr($cpf, 0, 3),
        substr($cpf, 3, 3),
        substr($cpf, 6, 3),
        substr($cpf, 9, 2)
    );
}

function formatContact(string $contact): string
{
    if (strlen($contact) === 11) {
        return sprintf('(%s) %s-%s', substr($contact, 0, 2), substr($contact, 2, 5), substr($contact, 7, 4));
    }

    if (strlen($contact) === 10) {
        return sprintf('(%s) %s-%s', substr($contact, 0, 2), substr($contact, 2, 4), substr($contact, 6, 4));
    }

    return $contact;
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

$name = (string) ($oldInput['name'] ?? '');
$cpf = (string) ($oldInput['cpf'] ?? '');
$email = (string) ($oldInput['email'] ?? '');
$contact = (string) ($oldInput['contact'] ?? '');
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
              <p><?= escapeHtml($successMessage) ?></p>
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

            <div class="form-field">
              <label for="name">Nome</label>
              <input
                class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                id="name"
                name="name"
                type="text"
                value="<?= escapeHtml($name) ?>"
                minlength="2"
                maxlength="70"
                autocomplete="name"
                placeholder="Como você quer ser chamado?"
                required
                <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>
              />
              <?php if (isset($errors['name'])): ?>
                <span class="form-error" id="name-error"><?= escapeHtml($errors['name']) ?></span>
              <?php endif; ?>
            </div>

            <div class="form-row">
              <div class="form-field">
                <label for="cpf">CPF</label>
                <input
                  class="form-control<?= isset($errors['cpf']) ? ' is-invalid' : '' ?>"
                  id="cpf"
                  name="cpf"
                  type="text"
                  value="<?= escapeHtml(formatCpf($cpf)) ?>"
                  maxlength="14"
                  inputmode="numeric"
                  autocomplete="off"
                  placeholder="000.000.000-00"
                  required
                  <?= isset($errors['cpf']) ? 'aria-invalid="true" aria-describedby="cpf-error"' : '' ?>
                />
                <?php if (isset($errors['cpf'])): ?>
                  <span class="form-error" id="cpf-error"><?= escapeHtml($errors['cpf']) ?></span>
                <?php endif; ?>
              </div>

              <div class="form-field">
                <label for="contact">Contato</label>
                <input
                  class="form-control<?= isset($errors['contact']) ? ' is-invalid' : '' ?>"
                  id="contact"
                  name="contact"
                  type="tel"
                  value="<?= escapeHtml(formatContact($contact)) ?>"
                  maxlength="15"
                  inputmode="tel"
                  autocomplete="tel"
                  placeholder="(11) 99999-9999"
                  required
                  <?= isset($errors['contact']) ? 'aria-invalid="true" aria-describedby="contact-error"' : '' ?>
                />
                <?php if (isset($errors['contact'])): ?>
                  <span class="form-error" id="contact-error"><?= escapeHtml($errors['contact']) ?></span>
                <?php endif; ?>
              </div>
            </div>

            <div class="form-field">
              <label for="email">E-mail</label>
              <input
                class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                id="email"
                name="email"
                type="email"
                value="<?= escapeHtml($email) ?>"
                maxlength="70"
                autocomplete="email"
                inputmode="email"
                placeholder="voce@exemplo.com"
                required
                <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>
              />
              <?php if (isset($errors['email'])): ?>
                <span class="form-error" id="email-error"><?= escapeHtml($errors['email']) ?></span>
              <?php endif; ?>
            </div>

            <div class="form-field">
              <label for="password">Senha</label>
              <input
                class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                id="password"
                name="password"
                type="password"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                placeholder="Crie uma senha segura"
                required
                <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-help password-error"' : 'aria-describedby="password-help"' ?>
              />
              <span class="form-help" id="password-help">Use pelo menos 8 caracteres, uma letra e um número.</span>
              <?php if (isset($errors['password'])): ?>
                <span class="form-error" id="password-error"><?= escapeHtml($errors['password']) ?></span>
              <?php endif; ?>
            </div>

            <div class="form-field">
              <label for="password_confirmation">Confirme sua senha</label>
              <input
                class="form-control<?= isset($errors['password_confirmation']) ? ' is-invalid' : '' ?>"
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                placeholder="Repita sua senha"
                required
                <?= isset($errors['password_confirmation']) ? 'aria-invalid="true" aria-describedby="password-confirmation-error"' : '' ?>
              />
              <?php if (isset($errors['password_confirmation'])): ?>
                <span class="form-error" id="password-confirmation-error"><?= escapeHtml($errors['password_confirmation']) ?></span>
              <?php endif; ?>
            </div>

            <button class="button button--primary cadastro-submit" type="submit">
              Criar minha conta
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
            </button>

            <p class="cadastro-privacy">Sua senha é protegida com hash e nunca é armazenada em texto puro.</p>
          </form>
        </div>
      </section>
    </main>

    <footer class="cadastro-footer">
      <p>© 2026 DexFolio. Sua coleção, melhor organizada.</p>
    </footer>
  </body>
</html>
