(() => {
  "use strict";

  const collection = window.COLLECTION;

  if (!collection) {
    const showcase = document.querySelector("[data-home-showcase]");
    if (showcase) {
      showcase.classList.add("showcase-grid--empty");
      showcase.textContent = "Não foi possível carregar a coleção.";
    }
    return;
  }

  const cards = collection.items
    .filter((item) => item.kind === "card")
    .slice()
    .sort(
      (first, second) =>
        Number(first.page) - Number(second.page) ||
        Number(first.row) - Number(second.row) ||
        Number(first.column) - Number(second.column),
    );

  const rarityCodes = [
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
    { code: "P", label: "Promocional", matches: ["promocional", "promo"] },
  ];

  const currencyFormatter = new Intl.NumberFormat("pt-BR", {
    style: "currency",
    currency: "BRL",
  });

  function normalize(value) {
    return String(value || "")
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .toLowerCase()
      .trim();
  }

  function rarityCode(item) {
    const rarity = normalize(item.rarity);
    return rarityCodes.find((group) => group.matches.includes(rarity))?.code || "";
  }

  function rarityLabel(item) {
    const rarity = normalize(item.rarity);
    return rarityCodes.find((group) => group.matches.includes(rarity))?.label || item.rarity;
  }

  function formatBRL(value) {
    return currencyFormatter.format(Number(value) || 0);
  }

  function createImage(item, { alt = "", loading = "lazy" } = {}) {
    const image = document.createElement("img");
    image.src = item.image;
    image.alt = alt;
    image.loading = loading;
    image.decoding = "async";
    return image;
  }

  function initialsFor(item) {
    const words = String(item.name || "DexFolio")
      .split(/\s+/)
      .filter(Boolean);
    return words
      .slice(0, 2)
      .map((word) => word[0])
      .join("")
      .toUpperCase();
  }

  function markImageState(card, image, item) {
    const reveal = () => card.classList.add("is-loaded");

    if (image.complete && image.naturalWidth > 0) {
      reveal();
      return;
    }

    image.addEventListener("load", reveal, { once: true });
    image.addEventListener(
      "error",
      () => {
        card.classList.add("is-loaded", "is-fallback");
        card.dataset.initials = initialsFor(item);
        image.hidden = true;
      },
      { once: true },
    );
  }

  function createMockCard(item, index) {
    const card = document.createElement("div");
    card.className = "mock-card";
    card.style.setProperty("--delay", String(index));

    const image = createImage(item, {
      alt: "",
      loading: index < 9 ? "eager" : "lazy",
    });
    if (index < 4) image.fetchPriority = "high";

    const badge = document.createElement("span");
    badge.className = "mock-card__badge";
    badge.textContent = rarityCode(item);

    card.append(image, badge);
    markImageState(card, image, item);
    return card;
  }

  function renderMockGrid(target, items) {
    if (!target) return;

    const fragment = document.createDocumentFragment();
    items.slice(0, 9).forEach((item, index) => {
      fragment.append(createMockCard(item, index));
    });
    target.replaceChildren(fragment);
  }

  function renderPhone(target, items) {
    if (!target) return;

    const fragment = document.createDocumentFragment();
    items.slice(0, 9).forEach((item) => {
      const image = createImage(item, { alt: "", loading: "lazy" });
      fragment.append(image);
    });
    target.replaceChildren(fragment);
  }

  function createShowcaseCard(item) {
    const link = document.createElement("a");
    link.className = "showcase-card";
    link.href = "collection.html";

    const imageWrap = document.createElement("div");
    imageWrap.className = "showcase-card__image-wrap";

    const image = createImage(item, { alt: "", loading: "lazy" });
    image.className = "showcase-card__image";
    markImageState(imageWrap, image, item);

    const body = document.createElement("div");
    body.className = "showcase-card__body";

    const name = document.createElement("strong");
    name.textContent = item.name;

    const details = document.createElement("span");
    details.textContent = `${item.set || "Coleção"} · ${rarityLabel(item)}`;

    const price = document.createElement("span");
    price.className = "showcase-card__price";
    price.textContent = formatBRL(item.priceLiga);

    body.append(name, details, price);
    imageWrap.append(image);
    link.append(imageWrap, body);
    return link;
  }

  function renderShowcase(target) {
    if (!target) return;

    const featured = cards
      .slice()
      .sort(
        (first, second) =>
          Number(Boolean(second.marked)) - Number(Boolean(first.marked)) ||
          Number(second.priceLiga || 0) - Number(first.priceLiga || 0),
      )
      .slice(0, 8);

    const fragment = document.createDocumentFragment();
    featured.forEach((item) => fragment.append(createShowcaseCard(item)));
    target.replaceChildren(fragment);
  }

  function renderMetrics() {
    const countTarget = document.querySelector("[data-home-count]");
    const totalTarget = document.querySelector("[data-home-total]");

    if (countTarget) countTarget.textContent = String(cards.length);

    if (totalTarget) {
      const totalLiga = cards
        .filter((item) => item.marked)
        .reduce((sum, item) => sum + Number(item.priceLiga || 0), 0);
      totalTarget.textContent = formatBRL(totalLiga);
    }
  }

  renderMockGrid(document.querySelector('[data-home-page="left"]'), cards);
  renderMockGrid(document.querySelector('[data-home-page="right"]'), cards.slice(9));
  renderPhone(document.querySelector("[data-home-phone]"), cards);
  renderShowcase(document.querySelector("[data-home-showcase]"));
  renderMetrics();
})();
