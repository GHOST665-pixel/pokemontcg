<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$usuarioId = exigeLogin();
$ficharioId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$ficharioId || $ficharioId < 1) {
    http_response_code(404);
    exit('Fichário não encontrado.');
}

$pdo = db();
$statement = $pdo->prepare('SELECT * FROM fichario WHERE fichario_id = :id AND usuario_id = :usuario_id LIMIT 1');
$statement->execute([':id' => $ficharioId, ':usuario_id' => $usuarioId]);
$fichario = $statement->fetch();

if (!$fichario) {
    http_response_code(404);
    exit('Fichário não encontrado ou sem permissão de acesso.');
}

$statement = $pdo->prepare('SELECT * FROM carta WHERE fichario_id = :fichario_id ORDER BY carta_slot ASC');
$statement->execute([':fichario_id' => $ficharioId]);
$cartasPorSlot = [];

foreach ($statement->fetchAll() as $carta) {
    $cartasPorSlot[(int) $carta['carta_slot']] = $carta;
}

$totalCartas = count($cartasPorSlot);
$flash = consomeMensagem();
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Edite seu fichário Pokémon TCG com cartas da TCGdex." />
    <meta name="theme-color" content="#17131d" />
    <title><?= e($fichario['fichario_nome']) ?> — DexFolio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="fichario.css" />
    <script src="fichario.js" defer></script>
  </head>
  <body class="editor-page">
    <header class="site-header">
      <div class="header-inner">
        <a class="brand" href="index.html" aria-label="DexFolio — página inicial">
          <span class="brand-ball" aria-hidden="true"><span class="brand-ball__half"></span><span class="brand-ball__line"></span><span class="brand-ball__button"></span></span>
          <span class="brand-copy"><strong>DexFolio</strong><small>Seu fichário de cartas</small></span>
        </a>
        <nav class="profile-nav" aria-label="Navegação da conta">
          <a href="perfil.php">Meus fichários</a>
          <a href="logout.php">Sair</a>
        </nav>
      </div>
    </header>

    <main class="editor-container">
      <a class="editor-back" href="perfil.php">← Voltar para meus fichários</a>

      <section class="editor-hero">
        <div>
          <span class="profile-kicker">Editor do fichário</span>
          <h1><?= e($fichario['fichario_nome']) ?></h1>
          <p>
            <?= $totalCartas ?> de <?= (int) $fichario['fichario_espacos'] ?> espaços preenchidos.
            Clique em um espaço para adicionar ou trocar uma carta.
          </p>
        </div>
        <div class="editor-capacity">
          <strong><?= (int) $fichario['fichario_espacos'] ?></strong>
          <span>espaços</span>
        </div>
      </section>

      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <section class="editor-tools" aria-label="Configurações do fichário">
        <form class="rename-binder-form" method="post" action="fichario-acao.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="action" value="rename" />
          <input type="hidden" name="fichario_id" value="<?= (int) $ficharioId ?>" />
          <label class="profile-field">
            <span>Nome do fichário</span>
            <input name="fichario_nome" type="text" maxlength="80" value="<?= e($fichario['fichario_nome']) ?>" placeholder="Meu fichário" />
          </label>
          <button class="button button--outline" type="submit">Salvar nome</button>
        </form>

        <form method="post" action="fichario-acao.php" data-confirm-delete="true">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="action" value="delete_binder" />
          <input type="hidden" name="fichario_id" value="<?= (int) $ficharioId ?>" />
          <button class="button button--danger" type="submit">Excluir fichário</button>
        </form>
      </section>

      <section class="binder-editor" aria-label="Espaços do fichário">
        <div class="binder-editor__heading">
          <h2>Cartas</h2>
          <span>Os dados são salvos no MySQL e o identificador vem da TCGdex.</span>
        </div>

        <div class="binder-slots">
          <?php for ($slot = 0; $slot < (int) $fichario['fichario_espacos']; $slot++): ?>
            <?php $carta = $cartasPorSlot[$slot] ?? null; ?>
            <?php if ($carta): ?>
              <button
                class="binder-slot binder-slot--filled"
                type="button"
                id="slot-<?= $slot ?>"
                data-slot="<?= $slot ?>"
                data-card="true"
                data-title="<?= e($carta['carta_titulo']) ?>"
                data-api-id="<?= e($carta['carta_nome']) ?>"
                data-image="<?= e($carta['carta_imagem'] ?? '') ?>"
                data-rarity="<?= e($carta['carta_raridade'] ?? '') ?>"
                data-set="<?= e($carta['carta_colecao'] ?? '') ?>"
                data-local-id="<?= e($carta['carta_numero'] ?? '') ?>"
                aria-label="Editar <?= e($carta['carta_titulo']) ?> no espaço <?= $slot + 1 ?>"
              >
                <span class="binder-slot__number"><?= $slot + 1 ?></span>
                <?php if (!empty($carta['carta_imagem'])): ?>
                  <img src="<?= e($carta['carta_imagem']) ?>" alt="<?= e($carta['carta_titulo']) ?>" loading="lazy" decoding="async" />
                <?php else: ?>
                  <span class="binder-slot__placeholder">Sem imagem</span>
                <?php endif; ?>
                <span class="binder-slot__info">
                  <strong><?= e($carta['carta_titulo']) ?></strong>
                  <small><?= e($carta['carta_nome']) ?></small>
                </span>
              </button>
            <?php else: ?>
              <button
                class="binder-slot binder-slot--empty"
                type="button"
                id="slot-<?= $slot ?>"
                data-slot="<?= $slot ?>"
                aria-label="Adicionar carta no espaço <?= $slot + 1 ?>"
              >
                <span class="binder-slot__number"><?= $slot + 1 ?></span>
                <span class="binder-slot__plus" aria-hidden="true">+</span>
                <span class="binder-slot__empty-label">Adicionar</span>
              </button>
            <?php endif; ?>
          <?php endfor; ?>
        </div>
      </section>

      <p class="editor-api-note">Busca de cartas fornecida pela <a href="https://tcgdex.dev/" target="_blank" rel="noopener noreferrer">TCGdex</a>.</p>
    </main>

    <dialog class="card-dialog" id="cardDialog" aria-labelledby="dialogTitle">
      <div class="card-dialog__header">
        <div>
          <span id="dialogSlot">Espaço</span>
          <h2 id="dialogTitle">Adicionar carta</h2>
        </div>
        <button class="dialog-close" id="closeDialog" type="button" aria-label="Fechar">×</button>
      </div>

      <p class="card-dialog__current" id="currentCard" hidden></p>

      <form class="card-search" id="cardSearchForm" role="search">
        <label class="profile-field">
          <span>Buscar na TCGdex</span>
          <input id="cardSearchInput" type="search" minlength="2" placeholder="Ex.: Pikachu, Charizard..." autocomplete="off" />
        </label>
        <button class="button button--primary" type="submit">Buscar</button>
      </form>

      <div class="card-search__status" id="cardSearchStatus" role="status">Digite pelo menos 2 caracteres.</div>
      <div class="card-results" id="cardResults"></div>

      <div class="card-dialog__footer">
        <button class="button button--danger" id="removeCardButton" type="button" hidden>Remover carta atual</button>
        <button class="button button--ghost" id="cancelDialog" type="button">Cancelar</button>
      </div>
    </dialog>

    <form id="saveCardForm" method="post" action="fichario-acao.php" hidden>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
      <input type="hidden" name="action" value="save_card" />
      <input type="hidden" name="fichario_id" value="<?= (int) $ficharioId ?>" />
      <input type="hidden" name="slot" id="saveSlot" />
      <input type="hidden" name="carta_api_id" id="saveApiId" />
    </form>

    <form id="deleteCardForm" method="post" action="fichario-acao.php" hidden>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
      <input type="hidden" name="action" value="delete_card" />
      <input type="hidden" name="fichario_id" value="<?= (int) $ficharioId ?>" />
      <input type="hidden" name="slot" id="deleteSlot" />
    </form>
  </body>
</html>
