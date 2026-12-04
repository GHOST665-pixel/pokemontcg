(() => {
  "use strict";

  const collection = window.COLLECTION;
  if (!collection) {
    document.body.innerHTML = '<p style="padding:2rem;color:#fff">Não foi possível carregar a coleção.</p>';
    return;
  }

  const { binder, items = [], pages = [] } = collection;
  const totalPages = Number(binder.leafCount) || 20;
  const cardItems = items.filter((item) => item.kind === "card");
  const itemById = new Map(items.map((item) => [item.id, item]));

  const rarityGroups = [
    { code: "C", label: "Comum", matches: ["common", "comum"] },
    { code: "U", label: "Incomum", matches: ["uncommon", "incomum"] },
    { code: "R", label: "Rara", matches: ["rara", "rare", "rare secreta"] },
    { code: "RR", label: "Dupla Rara", matches: ["dupla rara", "double rare"] },
    { code: "UR", label: "Ultra Rara", matches: ["ultra rara", "ultra rare"] },
    { code: "SR", label: "Rara Secreta", matches: ["rara secreta", "secret rare"] },
    { code: "IR", label: "Ilustração Rara", matches: ["ilustracao rara", "illustration rare"] },
    {
      code: "SIR",
      label: "Ilustração Especial Rara",
      matches: ["ilustracao rara especial", "ilustracao especial rara"],
    },
    { code: "HR", label: "Hiper Rara", matches: ["hiper rara", "hyper rare"] },
    { code: "Promo", label: "Promocional", matches: ["promocional", "promo"] },
  ];

  const storageKeys = {
    layout: "dexfolio-layout-v1",
    monochrome: "dexfolio-monochrome-v1",
    view: "dexfolio-view-v1",
  };

  const state = {
    view: loadPreference(storageKeys.view) === "page" ? "page" : "book",
    spreadIndex: 0,
    page: 1,
    monochrome: loadPreference(storageKeys.monochrome) === "true",
    activeRarity: "all",
    search: "",
    draggedItemId: null,
    modalItemId: null,
    isTurning: false,
  };

  const initialLayout = {};
  items.forEach((item) => {
    initialLayout[slotKey(item.page, item.slot)] = item.id;
  });

  let layout = loadLayout();

  const elements = {
    bookArea: document.getElementById("bookArea"),
    bookPages: document.getElementById("bookPages"),
    bookTurnLayer: document.getElementById("bookTurnLayer"),
    fullscreenBook: document.getElementById("fullscreenBook"),
    fullscreenPages: document.getElementById("fullscreenPages"),
    fullscreenTurnLayer: document.getElementById("fullscreenTurnLayer"),
    fullscreenViewer: document.getElementById("fullscreenViewer"),
    viewerStatus: document.getElementById("viewerStatus"),
    pageStatus: document.getElementById("pageStatus"),
    fullscreenStatus: document.getElementById("fullscreenStatus"),
    rarityStrip: document.getElementById("rarityStrip"),
    cardGrid: document.getElementById("cardGrid"),
    emptyState: document.getElementById("emptyState"),
    cardsResultLabel: document.getElementById("cardsResultLabel"),
    filterNotice: document.getElementById("filterNotice"),
    filterName: document.getElementById("filterName"),
    cardSearch: document.getElementById("cardSearch"),
    cardModal: document.getElementById("cardModal"),
    modalContent: document.getElementById("modalContent"),
    toast: document.getElementById("toast"),
    previousButtons: [
      document.getElementById("previousPage"),
      document.getElementById("previousPageBottom"),
      document.getElementById("fullscreenPrevious"),
    ],
    nextButtons: [
      document.getElementById("nextPage"),
      document.getElementById("nextPageBottom"),
      document.getElementById("fullscreenNext"),
    ],
    colorButtons: [document.getElementById("colorToggle"), document.getElementById("fullscreenColorToggle")],
    viewButtons: Array.from(document.querySelectorAll("[data-view]")),
  };

  function normalize(value) {
    return String(value || "")
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .toLowerCase()
      .trim();
  }

  function rarityGroupFor(item) {
    if (!item || item.kind !== "card") return null;
    const rarity = normalize(item.rarity);
    return rarityGroups.find((group) => group.matches.includes(rarity)) || null;
  }

  function rarityCodeFor(item) {
    return rarityGroupFor(item)?.code || "";
  }

  function rarityLabelFor(item) {
    return rarityGroupFor(item)?.label || item.rarity || "Registro";
  }

  function slotKey(page, slot) {
    return `${page}:${slot}`;
  }

  function loadPreference(key) {
    try {
      return window.localStorage.getItem(key);
    } catch {
      return null;
    }
  }

  function savePreference(key, value) {
    try {
      window.localStorage.setItem(key, value);
    } catch {
      // The site still works when storage is unavailable.
    }
  }

  function loadLayout() {
    try {
      const stored = window.localStorage.getItem(storageKeys.layout);
      if (!stored) return { ...initialLayout };
      const parsed = JSON.parse(stored);
      return parsed && typeof parsed === "object" ? parsed : { ...initialLayout };
    } catch {
      return { ...initialLayout };
    }
  }

  function saveLayout() {
    savePreference(storageKeys.layout, JSON.stringify(layout));
  }

  function formatBRL(value) {
    return new Intl.NumberFormat("pt-BR", {
      style: "currency",
      currency: "BRL",
    }).format(Number(value) || 0);
  }

  function escapeHtml(value) {
    const amp = String.fromCharCode(38);
    return String(value ?? "")
      .replace(/&/g, amp + "amp;")
      .replace(/</g, amp + "lt;")
      .replace(/>/g, amp + "gt;")
      .replace(/"/g, amp + "quot;")
      .replace(/'/g, amp + "#039;");
  }

  function itemAt(page, slot) {
    const id = layout[slotKey(page, slot)];
    return id ? itemById.get(id) || null : null;
  }

  function locationForItem(itemId) {
    const entry = Object.entries(layout).find(([, id]) => id === itemId);
    if (!entry) {
      const original = items.find((item) => item.id === itemId);
      return original ? { page: original.page, slot: original.slot } : null;
    }
    const [page, slot] = entry[0].split(":").map(Number);
    return { page, slot };
  }

  function getVisiblePages() {
    if (state.view === "page") return [state.page];
    return [state.spreadIndex * 2 + 1, state.spreadIndex * 2 + 2];
  }

  function renderStats() {
    const markedCards = cardItems.filter((item) => item.marked);
    const totalLiga = markedCards.reduce((sum, item) => sum + Number(item.priceLiga || 0), 0);
    const totalMyp = markedCards.reduce((sum, item) => sum + Number(item.priceMyp || 0), 0);

    document.getElementById("formatStat").textContent = `${binder.grid} • ${totalPages} folhas`;
    document.getElementById("ligaStat").textContent = formatBRL(totalLiga);
    document.getElementById("mypStat").textContent = formatBRL(totalMyp);
    document.getElementById("cardsStat").textContent = `${cardItems.length} cartas`;
  }

  function renderRarityStrip() {
    const counts = new Map(rarityGroups.map((group) => [group.code, 0]));
    cardItems.forEach((item) => {
      const code = rarityCodeFor(item);
      if (code) counts.set(code, counts.get(code) + 1);
    });

    elements.rarityStrip.innerHTML = rarityGroups
      .map((group) => {
        const active = state.activeRarity === group.code ? " is-active" : "";
        const pressed = state.activeRarity === group.code ? "true" : "false";
        return `
          <button class="rarity-chip${active}" type="button" data-rarity="${group.code}" aria-pressed="${pressed}">
            <span class="rarity-chip__mark rarity-badge--${group.code}">${group.code}</span>
            <span class="rarity-chip__count">${counts.get(group.code)}</span>
            <span class="rarity-chip__code">${escapeHtml(group.label)}</span>
          </button>
        `;
      })
      .join("");
  }

  function renderPage(pageNumber, side = "left") {
    const page = Number(pageNumber);
    const pageMeta = pages.find((entry) => Number(entry.number) === page);
    const rows = Number(pageMeta?.rows) || 3;
    const columns = Number(pageMeta?.columns) || 3;
    const slots = [];

    for (let slot = 0; slot < rows * columns; slot += 1) {
      const item = itemAt(page, slot);
      const slotNumber = page === 0 ? slot + 1 : (page - 1) * 9 + slot + 1;

      if (!item) {
        slots.push(`
          <div class="pocket pocket--empty" data-page="${page}" data-slot="${slot}" role="button" tabindex="0" aria-label="Slot vazio ${slotNumber}">
            <div class="pocket__empty">
              <small>Slot</small>
              <strong>#${slotNumber}</strong>
            </div>
          </div>
        `);
        continue;
      }

      const group = rarityGroupFor(item);
      const code = group?.code || "";
      const label = item.kind === "image" ? item.name : `${item.name}, ${rarityLabelFor(item)}`;
      slots.push(`
        <div
          class="pocket pocket--filled"
          data-page="${page}"
          data-slot="${slot}"
          data-item-id="${item.id}"
          data-rarity="${code}"
          draggable="true"
          role="button"
          tabindex="0"
          aria-label="${escapeHtml(label)}"
        >
          <img class="pocket__image" src="${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}" loading="lazy" draggable="false" />
          ${code ? `<span class="pocket__rarity rarity-badge--${code}">${code}</span>` : ""}
          ${item.marked ? '<span class="pocket__marked" title="Incluída no total"></span>' : ""}
        </div>
      `);
    }

    return `
      <section class="binder-page binder-page--${side}" data-rendered-page="${page}">
        <div class="binder-page__header">
          <span class="binder-page__number">Página ${page}</span>
          <span class="binder-page__brand">DexFolio 3×3</span>
        </div>
        <div class="pocket-grid">${slots.join("")}</div>
      </section>
    `;
  }

  function renderSpread() {
    const left = state.spreadIndex * 2 + 1;
    const right = left + 1;
    return `<div class="book-spread">${renderPage(left, "left")}${renderPage(right, "right")}</div>`;
  }

  function renderSinglePage() {
    return `<div class="single-page-wrap">${renderPage(state.page, "right")}</div>`;
  }

  function renderViewer() {
    const viewerContent = state.view === "book" ? renderSpread() : renderSinglePage();
    elements.bookPages.innerHTML = viewerContent;
    elements.fullscreenPages.innerHTML = viewerContent;
    applyPocketFilter();
    updateNavigationState();
  }

  function updateNavigationState() {
    const visiblePages = getVisiblePages();
    const atStart = state.view === "book" ? state.spreadIndex === 0 : state.page === 1;
    const atEnd = state.view === "book" ? state.spreadIndex * 2 + 2 >= totalPages : state.page >= totalPages;
    const label = state.view === "book" ? `Páginas ${visiblePages[0]}–${visiblePages[1]}` : `Página ${visiblePages[0]}`;

    elements.viewerStatus.textContent = `${label} de ${totalPages}`;
    elements.pageStatus.textContent = label;
    elements.fullscreenStatus.textContent = `${label} de ${totalPages}`;
    elements.previousButtons.forEach((button) => {
      if (button) button.disabled = atStart || state.isTurning;
    });
    elements.nextButtons.forEach((button) => {
      if (button) button.disabled = atEnd || state.isTurning;
    });
  }

  function applyPocketFilter() {
    const pockets = document.querySelectorAll(".pocket[data-rarity]");
    pockets.forEach((pocket) => {
      const rarity = pocket.dataset.rarity;
      const matches = state.activeRarity === "all" || rarity === state.activeRarity;
      pocket.classList.toggle("is-dimmed", !matches);
      pocket.classList.toggle("is-match", state.activeRarity !== "all" && matches);
    });

    const activeGroup = rarityGroups.find((group) => group.code === state.activeRarity);
    elements.filterNotice.hidden = state.activeRarity === "all";
    elements.filterName.textContent = activeGroup ? activeGroup.label.toLowerCase() : "todas as raridades";
  }

  function renderCardGrid() {
    const query = normalize(state.search);
    const visibleCards = cardItems.filter((item) => {
      const matchesRarity = state.activeRarity === "all" || rarityCodeFor(item) === state.activeRarity;
      const haystack = normalize([item.name, item.set, item.number, item.rarity].join(" "));
      const matchesSearch = !query || haystack.includes(query);
      return matchesRarity && matchesSearch;
    });

    elements.cardGrid.innerHTML = visibleCards
      .map((item) => {
        const group = rarityGroupFor(item);
        const code = group?.code || "";
        const location = locationForItem(item.id);
        const pageLabel = !location ? "—" : location.page === 0 ? "Capa" : `Página ${location.page}`;
        const price = Number(item.priceLiga || 0);

        return `
          <button class="card-tile" type="button" data-item-id="${item.id}" draggable="true" aria-label="Ver detalhes de ${escapeHtml(item.name)}">
            <div class="card-tile__image-wrap">
              <img class="card-tile__image" src="${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}" loading="lazy" draggable="false" />
              ${code ? `<span class="card-tile__badge rarity-badge--${code}">${code}</span>` : ""}
            </div>
            <div class="card-tile__body">
              <span class="card-tile__name">${escapeHtml(item.name)}</span>
              <span class="card-tile__set">${escapeHtml(item.set)} · ${escapeHtml(item.number || "—")}</span>
              <span class="card-tile__meta">
                <span class="card-tile__page">${pageLabel}</span>
                <span class="card-tile__price">${price ? formatBRL(price) : "—"}</span>
              </span>
            </div>
          </button>
        `;
      })
      .join("");

    elements.emptyState.hidden = visibleCards.length !== 0;
    elements.cardsResultLabel.textContent =
      visibleCards.length === cardItems.length
        ? `${cardItems.length} cartas na coleção`
        : `Mostrando ${visibleCards.length} de ${cardItems.length} cartas`;
  }

  function setView(view) {
    if (state.isTurning) return;
    if (view !== "book" && view !== "page") return;
    if (state.view === view) return;

    if (view === "page") {
      state.page = Math.min(totalPages, state.spreadIndex * 2 + 1);
    } else {
      state.spreadIndex = Math.floor((state.page - 1) / 2);
    }

    state.view = view;
    savePreference(storageKeys.view, view);
    elements.viewButtons.forEach((button) => {
      button.classList.toggle("is-active", button.dataset.view === view);
    });
    renderViewer();
  }

  function getNavigationTarget(direction) {
    if (state.view === "book") {
      const lastSpread = Math.ceil(totalPages / 2) - 1;
      const spreadIndex = Math.max(0, Math.min(lastSpread, state.spreadIndex + direction));
      return { spreadIndex, page: spreadIndex * 2 + 1 };
    }

    return {
      spreadIndex: state.spreadIndex,
      page: Math.max(1, Math.min(totalPages, state.page + direction)),
    };
  }

  function commitNavigation(target) {
    if (state.view === "book") {
      state.spreadIndex = target.spreadIndex;
    } else {
      state.page = target.page;
    }
    renderViewer();
  }

  function createTurnLeaf(surface, target, direction) {
    const renderedPages = surface.pages.querySelectorAll(".binder-page");
    const isReverse = direction < 0;
    const frontPage = state.view === "book" ? (isReverse ? renderedPages[0] : renderedPages[1]) : renderedPages[0];
    if (!frontPage) return null;

    const targetPageNumber =
      state.view === "book"
        ? isReverse
          ? target.spreadIndex * 2 + 2
          : target.spreadIndex * 2 + 1
        : target.page;
    const targetSide = state.view === "book" ? (isReverse ? "right" : "left") : "right";
    const layerRect = surface.layer.getBoundingClientRect();
    const pageRect = frontPage.getBoundingClientRect();
    const leaf = document.createElement("div");

    leaf.className = `page-turn${isReverse ? " page-turn--reverse" : ""}`;
    leaf.style.left = `${pageRect.left - layerRect.left}px`;
    leaf.style.top = `${pageRect.top - layerRect.top}px`;
    leaf.style.width = `${pageRect.width}px`;
    leaf.style.height = `${pageRect.height}px`;
    leaf.innerHTML = `
      <div class="page-turn__face page-turn__face--front">${frontPage.outerHTML}</div>
      <div class="page-turn__face page-turn__face--back">${renderPage(targetPageNumber, targetSide)}</div>
      <div class="page-turn__shade"></div>
    `;

    return leaf;
  }

  function animatePageTurn(target, direction) {
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reducedMotion) {
      commitNavigation(target);
      return;
    }

    const duration = 760;
    const fullscreenIsOpen = !elements.fullscreenViewer.hidden;
    const surface = fullscreenIsOpen
      ? { pages: elements.fullscreenPages, layer: elements.fullscreenTurnLayer }
      : { pages: elements.bookPages, layer: elements.bookTurnLayer };

    elements.bookTurnLayer.replaceChildren();
    elements.fullscreenTurnLayer.replaceChildren();
    state.isTurning = true;
    updateNavigationState();
    document.querySelector(".binder-stage")?.classList.add("is-page-turning");
    elements.fullscreenViewer.classList.add("is-page-turning");

    const leaf = createTurnLeaf(surface, target, direction);
    if (!leaf) {
      state.isTurning = false;
      document.querySelector(".binder-stage")?.classList.remove("is-page-turning");
      elements.fullscreenViewer.classList.remove("is-page-turning");
      commitNavigation(target);
      return;
    }

    surface.layer.append(leaf);

    let committed = false;
    let finished = false;
    let fallbackTimer;

    const finish = () => {
      if (finished) return;
      finished = true;
      window.clearTimeout(commitTimer);
      window.clearTimeout(fallbackTimer);

      if (!committed) {
        committed = true;
        commitNavigation(target);
      }

      leaf.remove();
      state.isTurning = false;
      document.querySelector(".binder-stage")?.classList.remove("is-page-turning");
      elements.fullscreenViewer.classList.remove("is-page-turning");
      updateNavigationState();
    };

    const commitTimer = window.setTimeout(() => {
      if (committed || finished) return;
      committed = true;
      commitNavigation(target);
    }, duration * 0.46);

    leaf.addEventListener(
      "animationend",
      (event) => {
        if (event.animationName === "page-turn-forward" || event.animationName === "page-turn-backward") {
          finish();
        }
      },
      { once: false },
    );

    fallbackTimer = window.setTimeout(finish, duration + 140);
  }

  function navigate(direction) {
    if (state.isTurning) return;

    const target = getNavigationTarget(direction);
    const unchanged = state.view === "book" ? target.spreadIndex === state.spreadIndex : target.page === state.page;
    if (unchanged) return;

    animatePageTurn(target, direction);
  }

  function setRarity(code) {
    state.activeRarity = state.activeRarity === code ? "all" : code;
    renderRarityStrip();
    applyPocketFilter();
    renderCardGrid();
  }

  function clearRarity() {
    state.activeRarity = "all";
    renderRarityStrip();
    applyPocketFilter();
    renderCardGrid();
  }

  function setMonochrome(enabled) {
    state.monochrome = enabled;
    document.body.classList.toggle("is-monochrome", enabled);
    elements.colorButtons.forEach((button) => {
      if (!button) return;
      button.setAttribute("aria-pressed", String(enabled));
      const text = button.querySelector("span");
      if (text) text.textContent = enabled ? "P&B" : "Colorido";
    });
    savePreference(storageKeys.monochrome, String(enabled));
  }

  function moveItem(itemId, targetPage, targetSlot) {
    const item = itemById.get(itemId);
    if (!item) return;

    const source = locationForItem(itemId);
    const targetKey = slotKey(targetPage, targetSlot);
    const targetItemId = layout[targetKey];

    if (source && source.page === Number(targetPage) && source.slot === Number(targetSlot)) return;

    Object.keys(layout).forEach((key) => {
      if (layout[key] === itemId) delete layout[key];
    });

    if (targetItemId && source) {
      layout[slotKey(source.page, source.slot)] = targetItemId;
    }

    layout[targetKey] = itemId;
    saveLayout();
    renderViewer();
    renderCardGrid();
    showToast(`“${item.name}” movido para a página ${targetPage}.`);
  }

  function openModal(itemId) {
    const item = itemById.get(itemId);
    if (!item) return;

    state.modalItemId = itemId;
    const group = rarityGroupFor(item);
    const location = locationForItem(itemId);
    const typeText = Array.isArray(item.types) ? item.types.join(" / ") : "";

    elements.modalContent.innerHTML = `
      <div class="modal-card">
        <img class="modal-card__image" src="${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}" />
      </div>
      <div class="modal-details">
        <span class="modal-details__eyebrow">${escapeHtml(item.set || "Biblioteca")} · ${escapeHtml(item.number || "—")}</span>
        <h2 id="modalTitle">${escapeHtml(item.name)}</h2>
        <p class="modal-details__set">${escapeHtml(item.set || "Registro da coleção")}</p>

        <div class="modal-details__badges">
          ${group ? `<span class="detail-badge"><span class="rarity-chip__mark rarity-badge--${group.code}">${group.code}</span>${escapeHtml(group.label)}</span>` : ""}
          ${typeText ? `<span class="detail-badge">${escapeHtml(typeText)}</span>` : ""}
          ${item.hp ? `<span class="detail-badge">${escapeHtml(item.hp)} HP</span>` : ""}
          ${location ? `<span class="detail-badge">${location.page === 0 ? "Capa" : `Página ${location.page}`} · Slot ${location.slot + 1}</span>` : ""}
        </div>

        <div class="modal-prices">
          <div class="modal-price modal-price--liga">
            <small>Liga</small>
            <strong>${formatBRL(item.priceLiga)}</strong>
          </div>
          <div class="modal-price modal-price--myp">
            <small>Myp</small>
            <strong>${formatBRL(item.priceMyp)}</strong>
          </div>
        </div>

        <div class="modal-details__actions">
          <button class="button button--primary" type="button" data-go-page="${item.id}">Ver no fichário</button>
          <button class="button button--ghost" type="button" data-copy-name="${escapeHtml(item.name)}">Copiar nome</button>
        </div>
      </div>
    `;

    elements.cardModal.hidden = false;
    document.body.classList.add("modal-open");
    elements.cardModal.querySelector(".modal__close")?.focus();
  }

  function closeModal() {
    elements.cardModal.hidden = true;
    state.modalItemId = null;
    document.body.classList.remove("modal-open");
  }

  function openFullscreen() {
    elements.fullscreenViewer.hidden = false;
    document.body.classList.add("modal-open");
    renderViewer();
    document.getElementById("closeFullscreen")?.focus();
  }

  function closeFullscreen() {
    elements.fullscreenViewer.hidden = true;
    document.body.classList.remove("modal-open");
  }

  let toastTimer;
  function showToast(message) {
    window.clearTimeout(toastTimer);
    elements.toast.textContent = message;
    elements.toast.hidden = false;
    toastTimer = window.setTimeout(() => {
      elements.toast.hidden = true;
    }, 3200);
  }

  async function copyName(name) {
    try {
      await navigator.clipboard.writeText(name);
      showToast(`“${name}” copiado para a área de transferência.`);
    } catch {
      showToast("Não foi possível copiar automaticamente.");
    }
  }

  async function goToItemPage(itemId) {
    const location = locationForItem(itemId);
    if (!location) return;

    closeModal();
    if (location.page >= 1 && location.page <= totalPages) {
      state.view = "page";
      state.page = location.page;
      savePreference(storageKeys.view, "page");
      elements.viewButtons.forEach((button) => {
        button.classList.toggle("is-active", button.dataset.view === "page");
      });
      renderViewer();
      document.getElementById("fichario")?.scrollIntoView({ behavior: "smooth", block: "start" });
      showToast(`Abrindo a página ${location.page}.`);
    } else {
      showToast("Esta carta está posicionada na capa.");
    }
  }

  function drawRoundedRect(context, x, y, width, height, radius) {
    const r = Math.min(radius, width / 2, height / 2);
    context.beginPath();
    context.moveTo(x + r, y);
    context.arcTo(x + width, y, x + width, y + height, r);
    context.arcTo(x + width, y + height, x, y + height, r);
    context.arcTo(x, y + height, x, y, r);
    context.arcTo(x, y, x + width, y, r);
    context.closePath();
  }

  function loadImageForExport(url) {
    return new Promise((resolve) => {
      const image = new Image();
      image.crossOrigin = "anonymous";
      image.onload = () => resolve(image);
      image.onerror = () => resolve(null);
      image.src = url;
    });
  }

  async function drawPageForExport(context, pageNumber, x, y, width, height) {
    context.save();
    context.fillStyle = "#1c1723";
    drawRoundedRect(context, x, y, width, height, 20);
    context.fill();

    context.fillStyle = "#ffffff";
    context.font = "700 28px Inter, sans-serif";
    context.fillText(`DEXFOLIO · PÁGINA ${pageNumber}`, x + 32, y + 44);
    context.fillStyle = "#a79eae";
    context.font = "600 17px Inter, sans-serif";
    context.fillText("Coleção @o.colecionador", x + 32, y + 72);

    const gap = 20;
    const top = y + 94;
    const availableWidth = width - 64;
    const availableHeight = height - 120;
    const cellWidth = (availableWidth - gap * 2) / 3;
    const cellHeight = (availableHeight - gap * 2) / 3;

    for (let slot = 0; slot < 9; slot += 1) {
      const item = itemAt(pageNumber, slot);
      const column = slot % 3;
      const row = Math.floor(slot / 3);
      const cellX = x + 32 + column * (cellWidth + gap);
      const cellY = top + row * (cellHeight + gap);
      const image = item ? await loadImageForExport(item.image) : null;

      context.save();
      drawRoundedRect(context, cellX, cellY, cellWidth, cellHeight, 13);
      context.clip();

      if (image) {
        const scale = Math.max(cellWidth / image.width, cellHeight / image.height);
        const drawWidth = image.width * scale;
        const drawHeight = image.height * scale;
        context.drawImage(image, cellX + (cellWidth - drawWidth) / 2, cellY + (cellHeight - drawHeight) / 2, drawWidth, drawHeight);
      } else {
        context.fillStyle = "#17131d";
        context.fillRect(cellX, cellY, cellWidth, cellHeight);
        context.fillStyle = "#756b7d";
        context.font = "700 14px Inter, sans-serif";
        context.textAlign = "center";
        context.fillText(item ? item.name : `SLOT #${(pageNumber - 1) * 9 + slot + 1}`, cellX + cellWidth / 2, cellY + cellHeight / 2);
        context.textAlign = "left";
      }
      context.restore();
    }

    context.restore();
  }

  async function exportCurrentView() {
    const pagesToExport = getVisiblePages();
    const isBook = state.view === "book";
    const canvas = document.createElement("canvas");
    const pageWidth = isBook ? 820 : 1200;
    const pageHeight = isBook ? 1140 : 1680;
    canvas.width = isBook ? pageWidth * 2 + 80 : pageWidth;
    canvas.height = pageHeight + 40;

    const context = canvas.getContext("2d");
    if (!context) {
      showToast("Seu navegador não permitiu exportar a página.");
      return;
    }

    const gradient = context.createLinearGradient(0, 0, canvas.width, canvas.height);
    gradient.addColorStop(0, "#211a29");
    gradient.addColorStop(1, "#0e0b12");
    context.fillStyle = gradient;
    context.fillRect(0, 0, canvas.width, canvas.height);

    showToast("Preparando a imagem...");
    for (let index = 0; index < pagesToExport.length; index += 1) {
      const x = isBook ? 20 + index * (pageWidth + 40) : 20;
      await drawPageForExport(context, pagesToExport[index], x, 20, pageWidth, pageHeight);
    }

    try {
      const blob = await new Promise((resolve) => canvas.toBlob(resolve, "image/png", 0.95));
      if (!blob) throw new Error("Blob unavailable");
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = `dexfolio-pagina-${pagesToExport.join("-")}.png`;
      link.click();
      window.setTimeout(() => URL.revokeObjectURL(url), 1500);
      showToast("PNG exportado com sucesso.");
    } catch {
      showToast("Não foi possível exportar. Algumas imagens bloquearam a geração do PNG.");
    }
  }

  function attachDragEvents(container) {
    container.addEventListener("dragstart", (event) => {
      const draggable = event.target.closest("[data-item-id][draggable='true']");
      if (!draggable) return;
      state.draggedItemId = draggable.dataset.itemId;
      event.dataTransfer.effectAllowed = "move";
      event.dataTransfer.setData("text/plain", state.draggedItemId);
      draggable.classList.add("is-dragging");
    });

    container.addEventListener("dragover", (event) => {
      const pocket = event.target.closest(".pocket");
      if (!pocket || !state.draggedItemId) return;
      event.preventDefault();
      event.dataTransfer.dropEffect = "move";
      pocket.classList.add("is-drag-over");
    });

    container.addEventListener("dragleave", (event) => {
      const pocket = event.target.closest(".pocket");
      if (pocket && !pocket.contains(event.relatedTarget)) {
        pocket.classList.remove("is-drag-over");
      }
    });

    container.addEventListener("drop", (event) => {
      const pocket = event.target.closest(".pocket");
      if (!pocket) return;
      event.preventDefault();
      pocket.classList.remove("is-drag-over");
      const itemId = state.draggedItemId || event.dataTransfer.getData("text/plain");
      if (itemId) moveItem(itemId, Number(pocket.dataset.page), Number(pocket.dataset.slot));
      state.draggedItemId = null;
    });

    container.addEventListener("dragend", () => {
      state.draggedItemId = null;
      container.querySelectorAll(".is-drag-over, .is-dragging").forEach((element) => {
        element.classList.remove("is-drag-over", "is-dragging");
      });
    });
  }

  elements.viewButtons.forEach((button) => {
    button.addEventListener("click", () => setView(button.dataset.view));
  });

  elements.rarityStrip.addEventListener("click", (event) => {
    const button = event.target.closest("[data-rarity]");
    if (button) setRarity(button.dataset.rarity);
  });

  document.getElementById("clearRarity").addEventListener("click", clearRarity);
  document.getElementById("clearRarityInline").addEventListener("click", clearRarity);

  elements.previousButtons.forEach((button) => button?.addEventListener("click", () => navigate(-1)));
  elements.nextButtons.forEach((button) => button?.addEventListener("click", () => navigate(1)));

  elements.colorButtons.forEach((button) => button?.addEventListener("click", () => setMonochrome(!state.monochrome)));

  document.getElementById("resetLayout").addEventListener("click", () => {
    layout = { ...initialLayout };
    saveLayout();
    renderViewer();
    renderCardGrid();
    showToast("Posições restauradas para a coleção original.");
  });

  document.getElementById("exportButton").addEventListener("click", exportCurrentView);
  document.getElementById("closeFullscreen").addEventListener("click", closeFullscreen);
  document.getElementById("fullscreenNative").addEventListener("click", async () => {
    try {
      await document.documentElement.requestFullscreen();
    } catch {
      showToast("O navegador não permitiu ativar a tela cheia nativa.");
    }
  });

  document.querySelectorAll("[data-expand]").forEach((button) => button.addEventListener("click", openFullscreen));

  document.querySelectorAll("[data-demo-action]").forEach((button) => {
    button.addEventListener("click", () => {
      showToast(button.dataset.demoAction === "login" ? "O acesso estará disponível em uma próxima etapa." : "A criação de conta é uma demonstração visual.");
    });
  });

  elements.cardSearch.addEventListener("input", (event) => {
    state.search = event.target.value;
    renderCardGrid();
  });

  elements.cardGrid.addEventListener("click", (event) => {
    const card = event.target.closest("[data-item-id]");
    if (card) openModal(card.dataset.itemId);
  });

  elements.bookArea.addEventListener("click", (event) => {
    const pocket = event.target.closest(".pocket[data-item-id]");
    if (pocket) openModal(pocket.dataset.itemId);
  });

  elements.fullscreenBook.addEventListener("click", (event) => {
    const pocket = event.target.closest(".pocket[data-item-id]");
    if (pocket) openModal(pocket.dataset.itemId);
  });

  document.addEventListener("click", (event) => {
    if (event.target.closest("[data-close-modal]")) closeModal();
    const goButton = event.target.closest("[data-go-page]");
    if (goButton) goToItemPage(goButton.dataset.goPage);
    const copyButton = event.target.closest("[data-copy-name]");
    if (copyButton) copyName(copyButton.dataset.copyName);
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      if (!elements.cardModal.hidden) closeModal();
      else if (!elements.fullscreenViewer.hidden) closeFullscreen();
      return;
    }

    const tagName = document.activeElement?.tagName;
    const isTyping = tagName === "INPUT" || tagName === "TEXTAREA" || tagName === "SELECT";

    if (event.key === "/" && !isTyping) {
      event.preventDefault();
      elements.cardSearch.focus();
      return;
    }

    if (!isTyping && elements.cardModal.hidden && elements.fullscreenViewer.hidden) {
      if (event.key === "ArrowLeft") navigate(-1);
      if (event.key === "ArrowRight") navigate(1);
    }

    if ((event.key === "Enter" || event.key === " ") && event.target.matches(".pocket[data-item-id]")) {
      event.preventDefault();
      openModal(event.target.dataset.itemId);
    }
  });

  document.addEventListener(
    "error",
    (event) => {
      if (event.target instanceof HTMLImageElement) {
        event.target.style.opacity = "0";
      }
    },
    true,
  );

  attachDragEvents(elements.bookArea);
  attachDragEvents(elements.fullscreenBook);
  attachDragEvents(elements.cardGrid);

  elements.viewButtons.forEach((button) => {
    button.classList.toggle("is-active", button.dataset.view === state.view);
  });

  setMonochrome(state.monochrome);
  renderStats();
  renderRarityStrip();
  renderViewer();
  renderCardGrid();
})();
