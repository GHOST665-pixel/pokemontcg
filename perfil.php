<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$usuarioId = exigeLogin();
$pdo = db();

$statement = $pdo->prepare('SELECT usuario_username, usuario_primnome, usuario_sobrenome, usuario_email FROM usuario WHERE usuario_id = :id LIMIT 1');
$statement->execute([':id' => $usuarioId]);
$usuario = $statement->fetch();

$statement = $pdo->prepare(
    'SELECT f.fichario_id, f.fichario_nome, f.fichario_espacos, f.fichario_publico,
            f.fichario_criado, COUNT(c.carta_id) AS total_cartas
     FROM fichario f
     LEFT JOIN carta c ON c.fichario_id = f.fichario_id
     WHERE f.usuario_id = :usuario_id
     GROUP BY f.fichario_id
     ORDER BY f.fichario_criado DESC, f.fichario_id DESC'
);
$statement->execute([':usuario_id' => $usuarioId]);
$ficharios = $statement->fetchAll();
$flash = consomeMensagem();
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Gerencie seus fichários Pokémon TCG." />
    <meta name="theme-color" content="#17131d" />
    <title>Meu perfil — DexFolio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="fichario.css" />
  </head>
  <body class="profile-page">
    <header class="site-header">
      <div class="header-inner">
        <a class="brand" href="index.html" aria-label="DexFolio — página inicial">
          <span class="brand-ball" aria-hidden="true"><span class="brand-ball__half"></span><span class="brand-ball__line"></span><span class="brand-ball__button"></span></span>
          <span class="brand-copy"><strong>DexFolio</strong><small>Seu fichário de cartas</small></span>
        </a>
        <nav class="profile-nav" aria-label="Navegação da conta">
          <a href="collection.html">Demonstração</a>
          <a class="is-active" href="perfil.php">Meus fichários</a>
          <a href="logout.php">Sair</a>
        </nav>
      </div>
    </header>

    <main class="profile-container">
      <section class="profile-hero">
        <div>
          <span class="profile-kicker">Área do usuário</span>
          <h1>Olá, <?= e($usuario['usuario_primnome'] ?? $_SESSION['usuario_nome'] ?? 'colecionador') ?>.</h1>
          <p>Crie fichários em branco, escolha a capacidade e adicione cartas da TCGdex.</p>
        </div>
        <div class="profile-user-card">
          <strong>@<?= e($usuario['usuario_username'] ?? '') ?></strong>
          <span><?= e($usuario['usuario_email'] ?? '') ?></span>
        </div>
      </section>

      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <section class="profile-create" aria-labelledby="create-title">
        <div class="profile-section-heading">
          <span>Novo fichário</span>
          <h2 id="create-title">Comece com um fichário em branco.</h2>
          <p>O nome é opcional. Se ficar vazio, usaremos “Meu fichário”.</p>
        </div>

        <form class="create-binder-form" method="post" action="fichario-acao.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="action" value="create" />

          <label class="profile-field">
            <span>Nome do fichário</span>
            <input name="fichario_nome" type="text" maxlength="80" placeholder="Meu fichário" />
          </label>

          <label class="profile-field">
            <span>Tamanho</span>
            <select name="fichario_espacos" required>
              <option value="60">Pequeno — 60 cartas</option>
              <option value="155">Médio — 155 cartas</option>
              <option value="200">Grande — 200 cartas</option>
            </select>
          </label>

          <button class="button button--primary" type="submit">Criar fichário</button>
        </form>
      </section>

      <section class="profile-binders" aria-labelledby="binders-title">
        <div class="profile-section-heading profile-section-heading--row">
          <div>
            <span>Sua coleção</span>
            <h2 id="binders-title">Meus fichários</h2>
          </div>
          <strong><?= count($ficharios) ?> <?= count($ficharios) === 1 ? 'fichário' : 'fichários' ?></strong>
        </div>

        <?php if ($ficharios === []): ?>
          <div class="profile-empty">
            <span aria-hidden="true">+</span>
            <h3>Nenhum fichário por aqui ainda.</h3>
            <p>Use o formulário acima para criar o primeiro.</p>
          </div>
        <?php else: ?>
          <div class="binder-list">
            <?php foreach ($ficharios as $fichario): ?>
              <article class="binder-list-card">
                <div class="binder-list-card__icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M4 5.5A3.5 3.5 0 0 1 7.5 2H12v17H7.5A3.5 3.5 0 0 0 4 22V5.5ZM20 5.5A3.5 3.5 0 0 0 16.5 2H12v17h4.5A3.5 3.5 0 0 1 20 22V5.5Z" /></svg>
                </div>
                <div class="binder-list-card__body">
                  <h3><?= e($fichario['fichario_nome']) ?></h3>
                  <p>
                    <?= (int) $fichario['total_cartas'] ?> de <?= (int) $fichario['fichario_espacos'] ?> espaços preenchidos
                  </p>
                  <div class="binder-progress" aria-hidden="true">
                    <span style="width: <?= e((string) min(100, ((int) $fichario['total_cartas'] / max(1, (int) $fichario['fichario_espacos'])) * 100)) ?>%"></span>
                  </div>
                  <small>
                    <?= $fichario['fichario_publico'] ? 'Público' : 'Privado' ?> ·
                    Criado em <?= e(date('d/m/Y', strtotime((string) $fichario['fichario_criado']))) ?>
                  </small>
                </div>
                <a class="button button--outline" href="fichario.php?id=<?= (int) $fichario['fichario_id'] ?>">Abrir e editar</a>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </body>
</html>
