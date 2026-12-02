let books = [];
let activeSuggestion = -1;
let activeCategory = "all";
let csrfToken = "";

const form = document.getElementById("book-search-form");
const input = document.getElementById("book-search");
const suggestions = document.getElementById("search-suggestions");
const status = document.getElementById("search-status");
const results = document.getElementById("search-results");
const detail = document.getElementById("book-detail");
const reservationBookId = document.getElementById("reservation-book-id");
const reservedBooks = document.getElementById("reserved-books");
const cartMessage = document.getElementById("cart-message");
const cartEmpty = document.getElementById("cart-empty");
const catalogGrid = document.getElementById("catalog-grid");
const catalogFilters = document.getElementById("catalog-filters");
const catalogCount = document.getElementById("catalog-count");
const catalogEmpty = document.getElementById("catalog-empty");
const checkoutCart = document.getElementById("checkout-cart");

function openBook(book) {
  window.location.href = `kirja.html?id=${encodeURIComponent(book.id)}`;
}

function createBookCard(book, isCatalog = false) {
  const card = document.createElement("a");
  card.className = isCatalog ? "book catalog-book" : "book";
  card.dataset.bookId = String(book.id);
  card.href = `kirja.html?id=${encodeURIComponent(book.id)}`;

  if (isCatalog) {
    card.dataset.category = book.genre;
  }

  if (book.image) {
    const image = document.createElement("img");
    image.className = "book-cover";
    image.src = book.image;
    image.alt = `${book.title} -kirjan kansi`;
    image.loading = "lazy";
    card.append(image);
  } else {
    const coverPlaceholder = document.createElement("div");
    coverPlaceholder.className = "book-cover";
    coverPlaceholder.setAttribute("aria-hidden", "true");
    card.append(coverPlaceholder);
  }

  const info = document.createElement("div");
  if (isCatalog) {
    info.className = "catalog-book-info";
    const category = document.createElement("span");
    category.className = "book-category";
    category.textContent = book.genre;
    info.append(category);
  }

  const title = document.createElement("h3");
  title.textContent = book.title;
  info.append(title);

  if (isCatalog) {
    const quantity = document.createElement("p");
    quantity.className = "book-quantity";
    quantity.textContent = `Kirjastossa: ${book.quantity} kpl`;
    info.append(quantity);
  }

  const details = document.createElement("p");
  details.textContent = isCatalog
    ? book.author
    : [book.author, book.genre].filter(Boolean).join(" · ");
  info.append(details);
  card.append(info);
  return card;
}

function renderFeaturedBooks() {
  const featuredBooks = document.getElementById("featured-books");
  if (!featuredBooks) {
    return;
  }

  featuredBooks.replaceChildren(
    ...books.slice(0, 4).map((book) => createBookCard(book)),
  );
}

function renderCatalog() {
  if (!catalogGrid || !catalogFilters) {
    return;
  }

  const genres = [...new Set(books.map((book) => book.genre))];
  const filters = [{ value: "all", label: "Kaikki" }].concat(
    genres.map((genre) => ({ value: genre, label: genre })),
  );

  catalogFilters.replaceChildren(
    ...filters.map((filter) => {
      const count =
        filter.value === "all"
          ? books.length
          : books.filter((book) => book.genre === filter.value).length;
      const button = document.createElement("button");
      const badge = document.createElement("span");
      button.className = "catalog-filter";
      button.type = "button";
      button.dataset.categoryFilter = filter.value;
      button.setAttribute("aria-pressed", "false");
      button.append(document.createTextNode(`${filter.label} `));
      badge.textContent = count;
      button.append(badge);
      return button;
    }),
  );

  catalogGrid.replaceChildren(
    ...books.map((book) => createBookCard(book, true)),
  );
  applyCatalogFilter(activeCategory);
}

function applyCatalogFilter(category) {
  if (!catalogGrid || !catalogFilters) {
    return;
  }

  activeCategory = category;
  let visibleCount = 0;

  catalogFilters.querySelectorAll("[data-category-filter]").forEach((button) => {
    const isActive = button.dataset.categoryFilter === category;
    button.classList.toggle("is-active", isActive);
    button.setAttribute("aria-pressed", String(isActive));
  });

  catalogGrid.querySelectorAll(".catalog-book").forEach((book) => {
    const isVisible =
      category === "all" || book.dataset.category === category;
    book.hidden = !isVisible;
    visibleCount += Number(isVisible);
  });

  if (catalogCount) {
    catalogCount.textContent =
      category === "all"
        ? `${visibleCount} kirjaa kokoelmassa`
        : `Näytetään ${visibleCount} ${visibleCount === 1 ? "kirja" : "kirjaa"}`;
  }

  if (catalogEmpty) {
    catalogEmpty.hidden = visibleCount > 0;
  }
}

function renderShowcase() {
  const showcase = document.getElementById("catalog-showcase");
  if (!showcase) {
    return;
  }

  const classes = [
    "showcase-cover-back",
    "showcase-cover-front",
    "showcase-cover-side",
  ];
  const images = books.filter((book) => book.image).slice(0, classes.length);
  showcase.replaceChildren(
    ...images.map((book, index) => {
      const image = document.createElement("img");
      image.className = `showcase-cover ${classes[index]}`;
      image.src = book.image;
      image.alt = "";
      return image;
    }),
  );
}

function renderBookDetail() {
  const bookId = new URLSearchParams(window.location.search).get("id");
  const book = books.find((item) => String(item.id) === bookId);
  const notFound = document.getElementById("book-not-found");
  const backLink = document.getElementById("book-back-link");

  if (document.referrer && backLink) {
    try {
      const previousPage = new URL(document.referrer);
      if (previousPage.origin === window.location.origin) {
        backLink.href = previousPage.href;
      }
    } catch {
      backLink.href = "index.php";
    }
  }

  if (!book) {
    if (notFound) {
      notFound.hidden = false;
    }
    return;
  }

  const image = document.getElementById("book-detail-image");
  image.hidden = !book.image;
  if (book.image) {
    image.src = book.image;
    image.alt = `${book.title} -kirjan kansi`;
  }

  document.title = `${book.title} – Posionmäen kirjasto`;
  document.getElementById("book-detail-title").textContent = book.title;
  document.getElementById("book-detail-author").textContent = book.author;
  document.getElementById("book-detail-genre").textContent = book.genre;
  document.getElementById("book-detail-description").textContent =
    book.description;
  document.getElementById("book-detail-quantity").textContent =
    `Kirjastossa: ${book.quantity} kpl`;
  if (reservationBookId) {
    reservationBookId.value = book.id;
  }
  detail.hidden = false;
  const isReadMode = new URLSearchParams(window.location.search).get("read") === "1";
  const reservationForm = document.getElementById("reservation-form");
  if (isReadMode) {
    if (reservationForm) {
      reservationForm.remove();
    }
    loadReservedStory(book.id);
  } else {
    document.getElementById("book-story").hidden = true;
    if (reservationForm) {
      reservationForm.hidden = false;
    }
  }
}

async function loadReservedStory(bookId) {
  const storySection = document.getElementById("book-story");
  const storyText = document.getElementById("book-story-text");
  const pagination = document.getElementById("story-pagination");
  const previousButton = document.getElementById("story-prev");
  const nextButton = document.getElementById("story-next");
  const pageStatus = document.getElementById("story-page-status");
  if (!storySection || !storyText || !pagination) {
    return;
  }

  storySection.hidden = true;
  try {
    const response = await fetch(`tarina.php?book_id=${encodeURIComponent(bookId)}`);
    if (response.status === 403 || response.status === 401) {
      return;
    }
    if (!response.ok) {
      throw new Error(`Tarinan lataus epäonnistui (${response.status}).`);
    }
    const data = await response.json();
    const story = (data.story || "").trim();
    const words = story ? story.split(/\s+/) : [];
    const wordsPerPage = 300;
    const pages = [];

    for (let index = 0; index < words.length; index += wordsPerPage) {
      pages.push(words.slice(index, index + wordsPerPage).join(" "));
    }

    if (pages.length === 0) {
      storyText.textContent = "";
      pagination.hidden = true;
      storySection.hidden = false;
      return;
    }

    let currentPage = 0;
    const renderPage = () => {
      storyText.textContent = pages[currentPage];
      pageStatus.textContent = `Sivu ${currentPage + 1} / ${pages.length}`;
      previousButton.disabled = currentPage === 0;
      nextButton.disabled = currentPage === pages.length - 1;
      pagination.hidden = pages.length === 1;
    };

    previousButton.onclick = () => {
      if (currentPage > 0) {
        currentPage -= 1;
        renderPage();
      }
    };
    nextButton.onclick = () => {
      if (currentPage < pages.length - 1) {
        currentPage += 1;
        renderPage();
      }
    };

    renderPage();
    storySection.hidden = false;
  } catch (error) {
    console.error(error);
  }
}

function normalize(value) {
  return value
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLocaleLowerCase("fi")
    .trim();
}

function getBookFields(book) {
  return [book.title, book.author, book.genre].filter(Boolean);
}

function findBooks(query) {
  const searchTerm = normalize(query);
  return books.filter((book) =>
    getBookFields(book).some((field) => normalize(field).includes(searchTerm)),
  );
}

function closeSuggestions() {
  if (!suggestions || !input) {
    return;
  }

  suggestions.hidden = true;
  input.setAttribute("aria-expanded", "false");
  input.removeAttribute("aria-activedescendant");
  activeSuggestion = -1;
}

function setActiveSuggestion(index) {
  const options = suggestions.querySelectorAll('[role="option"]');
  if (!options.length) {
    return;
  }

  activeSuggestion = (index + options.length) % options.length;
  options.forEach((option, optionIndex) => {
    const isActive = optionIndex === activeSuggestion;
    option.setAttribute("aria-selected", String(isActive));
    if (isActive) {
      input.setAttribute("aria-activedescendant", option.id);
      option.scrollIntoView({ block: "nearest" });
    }
  });
}

function renderSuggestions(matches) {
  suggestions.replaceChildren();
  activeSuggestion = -1;

  matches.slice(0, 6).forEach((book, index) => {
    const option = document.createElement("li");
    const title = document.createElement("span");
    const details = document.createElement("small");

    option.className = "search-suggestion";
    option.id = `search-suggestion-${index}`;
    option.dataset.bookId = String(book.id);
    option.setAttribute("role", "option");
    option.setAttribute("aria-selected", "false");
    title.textContent = book.title;
    details.textContent = [book.author, book.genre]
      .filter(Boolean)
      .join(" · ");
    option.append(title, details);
    suggestions.append(option);
  });

  suggestions.hidden = matches.length === 0;
  input.setAttribute("aria-expanded", String(matches.length > 0));
}

function renderResults(matches) {
  results.replaceChildren();

  matches.forEach((book) => {
    const result = document.createElement("a");
    const title = document.createElement("h2");
    const details = document.createElement("p");

    result.className = "search-result";
    result.dataset.bookId = String(book.id);
    result.href = `kirja.html?id=${encodeURIComponent(book.id)}`;
    title.textContent = book.title;
    details.textContent = [book.author, book.genre]
      .filter(Boolean)
      .join(" · ");
    result.append(title, details);
    results.append(result);
  });

  results.hidden = matches.length === 0;
}

function submitSearch() {
  const query = input.value.trim();
  closeSuggestions();
  renderResults([]);

  if (!query) {
    status.textContent = "Kirjoita kirjan nimi, tekijä tai aihe.";
    status.classList.add("is-error");
    return;
  }

  status.classList.remove("is-error");
  const matches = findBooks(query);
  renderResults(matches);
  status.textContent = matches.length
    ? `Löytyi ${matches.length} ${matches.length === 1 ? "kirja" : "kirjaa"}.`
    : "Hakusanalla ei löytynyt kirjoja.";
}

async function loadCart() {
  const response = await fetch("kori.php");
  if (!response.ok) {
    throw new Error(`Ostoskorin lataus epäonnistui (${response.status}).`);
  }
  return response.json();
}

function renderCart(cart) {
  csrfToken = cart.csrfToken || csrfToken;

  if (!cart.loggedIn) {
    if (cartMessage) {
      cartMessage.textContent = "Kirjaudu sisään nähdäksesi omat kirjat.";
    }
    if (cartEmpty) {
      cartEmpty.hidden = false;
      cartEmpty.textContent = "Omien kirjojen näkeminen vaatii kirjautumisen. ";
      const loginLink = document.createElement("a");
      loginLink.href = "kirjaudu.html";
      loginLink.textContent = "Kirjaudu sisään";
      cartEmpty.append(loginLink);
    }
    return;
  }

  document.querySelectorAll(".cart-link").forEach((link) => {
    link.hidden = false;
  });
  document.querySelectorAll("[data-cart-count]").forEach((count) => {
    count.textContent = cart.count;
  });

  if (!reservedBooks) {
    return;
  }

  cartMessage.textContent = `Korissa ${cart.count} ${
    cart.count === 1 ? "kirja" : "kirjaa"
  }.`;
  cartEmpty.hidden = cart.count > 0;
  if (checkoutCart) {
    checkoutCart.hidden = cart.count === 0;
  }
  reservedBooks.replaceChildren(...cart.books.map(createReservedBookCard));
}

function createReservedBookCard(book) {
  const card = document.createElement("article");
  card.className = "book catalog-book reserved-book";

  if (book.image) {
    const image = document.createElement("img");
    image.className = "book-cover";
    image.src = book.image;
    image.alt = `${book.title} -kirjan kansi`;
    image.loading = "lazy";
    card.append(image);
  } else {
    const coverPlaceholder = document.createElement("div");
    coverPlaceholder.className = "book-cover";
    coverPlaceholder.setAttribute("aria-hidden", "true");
    card.append(coverPlaceholder);
  }

  const info = document.createElement("div");
  const genre = document.createElement("span");
  const title = document.createElement("h3");
  const quantity = document.createElement("p");
  const author = document.createElement("p");
  const actions = document.createElement("div");
  const readButton = document.createElement("a");
  const removeButton = document.createElement("button");

  info.className = "catalog-book-info";
  genre.className = "book-category";
  genre.textContent = book.genre;
  title.textContent = book.title;
  quantity.className = "book-quantity";
  quantity.textContent = `Kirjastossa: ${book.quantity} kpl`;
  author.textContent = book.author;
  info.append(genre, title, quantity, author);

  actions.className = "reserved-book-actions";
  readButton.className = "cart-read-button";
  readButton.href = `kirja.html?id=${encodeURIComponent(book.id)}&read=1#book-story`;
  readButton.textContent = "Lue kirja";

  removeButton.className = "cart-remove-button";
  removeButton.type = "button";
  removeButton.dataset.removeBook = String(book.id);
  removeButton.setAttribute("aria-label", `Poista ${book.title} omista kirjoista`);
  removeButton.textContent = "Poista";

  actions.append(readButton, removeButton);
  card.append(info, actions);
  return card;
}

async function loadReservedStoryEditor(bookId, textarea, statusElement) {
  try {
    const response = await fetch(`tarina.php?book_id=${encodeURIComponent(bookId)}`);
    if (!response.ok) {
      throw new Error(`Tarinan lataus epäonnistui (${response.status}).`);
    }
    const data = await response.json();
    textarea.value = data.story || "";
  } catch (error) {
    console.error(error);
    statusElement.textContent = "Tarinan lataaminen epäonnistui.";
  }
}

async function saveReservedStory(bookId, button) {
  const textarea = document.getElementById(`story-${bookId}`);
  const statusElement = textarea?.parentElement.querySelector(".reserved-story-status");
  if (!textarea || !statusElement) {
    return;
  }

  button.disabled = true;
  statusElement.textContent = "Tallennetaan...";

  try {
    const response = await fetch("tarina.php", {
      method: "POST",
      body: new URLSearchParams({
        book_id: bookId,
        story: textarea.value,
        csrf_token: csrfToken,
      }),
    });
    if (!response.ok) {
      const data = await response.json();
      throw new Error(data.error || `Tarinan tallennus epäonnistui (${response.status}).`);
    }
    await response.json();
    statusElement.textContent = "Tarina tallennettu.";
  } catch (error) {
    console.error(error);
    statusElement.textContent =
      error.message || "Tarinan tallentaminen epäonnistui.";
  } finally {
    button.disabled = false;
  }
}

async function removeBookFromCart(bookId, button) {
  button.disabled = true;

  try {
    const response = await fetch("kori.php", {
      method: "POST",
      body: new URLSearchParams({
        action: "remove",
        book_id: bookId,
        csrf_token: csrfToken,
      }),
    });

    if (!response.ok) {
      throw new Error(`Kirjan poistaminen epäonnistui (${response.status}).`);
    }

    renderCart(await response.json());
  } catch (error) {
    console.error(error);
    button.disabled = false;
    cartMessage.textContent =
      "Kirjan poistaminen epäonnistui. Yritä myöhemmin uudelleen.";
  }
}

async function placeFinalOrder() {
  if (!checkoutCart) {
    return;
  }

  checkoutCart.disabled = true;
  cartMessage.textContent = "Käsitellään lopullista tilausta...";

  try {
    const response = await fetch("kori.php", {
      method: "POST",
      body: new URLSearchParams({
        action: "checkout",
        csrf_token: csrfToken,
      }),
    });
    const data = await response.json();
    if (!response.ok) {
      throw new Error(data.error || "Tilauksen tekeminen epäonnistui.");
    }

    renderCart(data);
    cartMessage.textContent = "Lopullinen tilaus tehtiin onnistuneesti.";
  } catch (error) {
    console.error(error);
    cartMessage.textContent =
      error.message || "Tilauksen tekeminen epäonnistui.";
  } finally {
    if (checkoutCart) {
      checkoutCart.disabled = false;
    }
  }
}

async function initializeBooks() {
  const response = await fetch("kirjat.php", { cache: "no-store" });
  if (!response.ok) {
    throw new Error(`Kirjojen lataus epäonnistui (${response.status}).`);
  }

  csrfToken = response.headers.get("X-CSRF-Token") || "";
  books = await response.json();
  if (!Array.isArray(books)) {
    throw new Error("Kirjapalvelin palautti virheellisen vastauksen.");
  }

  renderFeaturedBooks();
  renderCatalog();
  renderShowcase();
  if (detail) {
    renderBookDetail();
  }
  const csrfInput = document.getElementById("reservation-csrf-token");
  if (csrfInput) {
    csrfInput.value = csrfToken;
  }
}

initializeBooks().catch((error) => {
  console.error(error);
  if (catalogCount) {
    catalogCount.textContent = "Kirjojen lataaminen epäonnistui.";
  }
  if (status) {
    status.textContent = "Kirjojen lataaminen epäonnistui.";
  }
  const notFound = document.getElementById("book-not-found");
  if (notFound) {
    notFound.textContent = "Kirjan tietojen lataaminen epäonnistui.";
    notFound.hidden = false;
  }
});

loadCart()
  .then(renderCart)
  .catch((error) => {
    console.error(error);
    if (cartMessage) {
      cartMessage.textContent =
        "Ostoskorin lataus epäonnistui. Yritä myöhemmin uudelleen.";
    }
  });

if (reservedBooks) {
  reservedBooks.addEventListener("click", (event) => {
    const button = event.target.closest("[data-remove-book]");
    if (button) {
      removeBookFromCart(button.dataset.removeBook, button);
    }
  });
}

if (checkoutCart) {
  checkoutCart.addEventListener("click", placeFinalOrder);
}

if (catalogFilters) {
  catalogFilters.addEventListener("click", (event) => {
    const button = event.target.closest("[data-category-filter]");
    if (button) {
      applyCatalogFilter(button.dataset.categoryFilter);
    }
  });
}

if (suggestions) {
  suggestions.addEventListener("click", (event) => {
    const option = event.target.closest("[data-book-id]");
    const book = books.find(
      (item) => String(item.id) === option?.dataset.bookId,
    );
    if (book) {
      openBook(book);
    }
  });
}

document.addEventListener("click", (event) => {
  if (form && !form.contains(event.target)) {
    closeSuggestions();
  }
});

if (form && input && suggestions && status && results) {
  input.addEventListener("input", () => {
    const query = input.value.trim();
    renderResults([]);

    if (!query) {
      closeSuggestions();
      status.textContent = "Kirjoita kirjan nimi, tekijä tai aihe.";
      status.classList.add("is-error");
      return;
    }

    status.classList.remove("is-error");
    const matches = findBooks(query);
    renderSuggestions(matches);
    status.textContent = matches.length
      ? `${Math.min(matches.length, 6)} hakuehdotusta.`
      : "Hakusanalla ei löytynyt kirjoja.";
  });

  input.addEventListener("keydown", (event) => {
    if (event.key === "ArrowDown" && !suggestions.hidden) {
      event.preventDefault();
      setActiveSuggestion(activeSuggestion + 1);
    } else if (event.key === "ArrowUp" && !suggestions.hidden) {
      event.preventDefault();
      setActiveSuggestion(
        activeSuggestion < 0
          ? suggestions.querySelectorAll('[role="option"]').length - 1
          : activeSuggestion - 1,
      );
    } else if (
      event.key === "Enter" &&
      activeSuggestion >= 0 &&
      !suggestions.hidden
    ) {
      event.preventDefault();
      const option = suggestions.querySelectorAll('[role="option"]')[
        activeSuggestion
      ];
      const book = books.find(
        (item) => String(item.id) === option.dataset.bookId,
      );
      if (book) {
        openBook(book);
      }
    } else if (event.key === "Escape") {
      closeSuggestions();
    }
  });

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    submitSearch();
  });
}
