const MULE_BASE_URL = "http://localhost:8090";
const CATALOGUE_BASE_URL = "http://localhost:8002";

const $ = (id) => document.getElementById(id);

const state = {
  compare: [],
  currentPlaceId: null,
  lastPlaces: [],
};

// ===============================
// GENERAL HELPERS
// ===============================

function escapeHtml(value) {
  return String(value ?? "").replace(
    /[&<>"']/g,
    (char) =>
      ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;",
      }[char])
  );
}

async function requestJson(url, options = {}) {
  const response = await fetch(url, {
    ...options,
    headers: {
      Accept: "application/json",
      ...(options.headers || {}),
    },
  });

  const text = await response.text();

  let data;

  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    data = text;
  }

  if (!response.ok) {
    throw new Error(
      `HTTP ${response.status}: ${
        typeof data === "string" ? data : JSON.stringify(data)
      }`
    );
  }

  return data;
}

function arrayFrom(data, keys = []) {
  if (Array.isArray(data)) return data;

  if (!data || typeof data !== "object") return [];

  for (const key of keys) {
    if (Array.isArray(data[key])) return data[key];
  }

  if (Array.isArray(data.data)) return data.data;
  if (Array.isArray(data.results)) return data.results;

  return [];
}

function countryName(country) {
  return (
    country.name ||
    country.country_name ||
    country.code ||
    country.country_code ||
    "Country"
  );
}

function countryCode(country) {
  return country.code || country.country_code || "";
}

function placeName(place) {
  return place.name || place.place_name || "Tourist place";
}

function placeId(place) {
  return place.id ?? place.place_id;
}

// ===============================
// NAVIGATION
// ===============================

function activateTab(name) {
  document.querySelectorAll(".tab").forEach((tab) => {
    tab.classList.toggle("active", tab.dataset.tab === name);
  });

  document.querySelectorAll(".panel").forEach((panel) => {
    panel.classList.toggle("active", panel.id === `panel-${name}`);
  });

  if (name === "favorites") {
    loadCountryFavorites();
    loadPlaceFavorites();
  }

  if (name === "history") loadHistory();

  if (name === "compare") renderCompare();
}

document.querySelectorAll(".tab").forEach((tab) => {
  tab.addEventListener("click", () => {
    activateTab(tab.dataset.tab);
  });
});

// ===============================
// COUNTRY AND PLACE CARDS
// ===============================

function countryCard(country) {
  const code = countryCode(country);

  return `
        <article class="result-card">
            <div class="card-top">
                <div>
                    <h4>${escapeHtml(countryName(country))}</h4>
                    <span class="tag">${escapeHtml(code || "Country")}</span>
                </div>

                ${
                  country.flag_url
                    ? `
                    <img src="${escapeHtml(country.flag_url)}"
                         alt="Flag"
                         width="42"
                         height="28"
                         style="object-fit:cover;border-radius:4px">
                `
                    : ""
                }
            </div>

            <p>Capital: ${escapeHtml(country.capital || "Not specified")}</p>

            <p>
                Continent: ${escapeHtml(country.continent || "Not specified")}
                · Currency: ${escapeHtml(country.currency || "Not specified")}
            </p>

            <div class="card-actions">
                <button data-country-fav="${escapeHtml(code)}">
                    ☆ Add favorite
                </button>
            </div>
        </article>
    `;
}

function placeCard(place) {
  const id = placeId(place);

  const lat = place.latitude ?? place.lat;
  const lon = place.longitude ?? place.lng ?? place.long;

  const hasCoordinates =
    lat !== undefined && lat !== null && lon !== undefined && lon !== null;

  const mapUrl = hasCoordinates
    ? `https://www.openstreetmap.org/?mlat=${encodeURIComponent(
        lat
      )}&mlon=${encodeURIComponent(lon)}#map=15/${encodeURIComponent(
        lat
      )}/${encodeURIComponent(lon)}`
    : "";

  const compared = state.compare.some(
    (item) => String(placeId(item)) === String(id)
  );

  return `
        <article class="result-card">
            <div class="card-top">
                <div>
                    <h4>${escapeHtml(placeName(place))}</h4>

                    <span class="tag">
                        ${escapeHtml(place.category || "Place")}
                    </span>

                    <span class="tag">
                        ${escapeHtml(place.country_code || "")}
                    </span>
                </div>
            </div>

            <p>${escapeHtml(
              place.description || "No description available."
            )}</p>

            <p>
                ${escapeHtml(place.location || "")}
                ${
                  place.visitors !== undefined
                    ? ` · ${escapeHtml(place.visitors)} visitors`
                    : ""
                }
            </p>

            <div class="card-actions">
                <button data-place-detail="${escapeHtml(id)}">
                    View details
                </button>

                <button data-place-fav="${escapeHtml(id)}">
                    ☆ Favorite
                </button>

                <button data-compare="${escapeHtml(id)}">
                    ${compared ? "✓ Added" : "Compare"}
                </button>

                ${
                  mapUrl
                    ? `
                    <a href="${mapUrl}"
                       target="_blank"
                       rel="noopener">
                       Open map ↗
                    </a>
                `
                    : ""
                }
            </div>
        </article>
    `;
}

// ===============================
// SEARCH COUNTRIES AND PLACES
// ===============================

function showMessage(message, isError = false) {
  $("searchMessage").textContent = message;
  $("searchMessage").style.color = isError ? "#b74747" : "";
}

async function searchCatalogue() {
  const q = $("searchQuery").value.trim();

  const country = $("countryFilter").value.trim().toUpperCase();

  const category = $("categoryFilter").value.trim();

  if (!q && !country && !category) {
    showMessage(
      "Enter a search term or choose a country/category filter.",
      true
    );
    return;
  }

  showMessage("Searching catalogue...");

  $("countryResults").innerHTML = "";
  $("placeResults").innerHTML = "";

  try {
    const params = new URLSearchParams();

    if (q) params.set("q", q);
    if (country) params.set("country", country);
    if (category) params.set("category", category);

    const placeQuery = params.toString();

    const countryQuery = q ? `?q=${encodeURIComponent(q)}` : "";

    const [countriesData, placesData] = await Promise.all([
      requestJson(`${CATALOGUE_BASE_URL}/countries${countryQuery}`),

      requestJson(
        `${CATALOGUE_BASE_URL}/places${placeQuery ? `?${placeQuery}` : ""}`
      ),
    ]);

    const countries = arrayFrom(countriesData, ["countries"]);

    const places = arrayFrom(placesData, ["places"]);

    state.lastPlaces = places;

    $("countryCount").textContent = countries.length;
    $("placeCount").textContent = places.length;

    $("countryResults").innerHTML = countries.length
      ? countries.map(countryCard).join("")
      : '<p class="muted">No countries found.</p>';

    $("placeResults").innerHTML = places.length
      ? places.map(placeCard).join("")
      : '<p class="muted">No places found.</p>';

    showMessage(
      `Found ${countries.length} country/countries and ${places.length} place(s).`
    );

    if (q) {
      saveSearchHistory(q, country || null);
    }
  } catch (error) {
    showMessage(`Catalogue request failed: ${error.message}`, true);
  }
}

$("searchForm").addEventListener("submit", (event) => {
  event.preventDefault();
  searchCatalogue();
});

$("filterBtn").addEventListener("click", searchCatalogue);

$("clearFiltersBtn").addEventListener("click", () => {
  $("searchQuery").value = "";
  $("countryFilter").value = "";
  $("categoryFilter").value = "";

  $("countryResults").innerHTML = "";
  $("placeResults").innerHTML = "";

  $("countryCount").textContent = "0";
  $("placeCount").textContent = "0";

  showMessage("Filters cleared. Search for a country or place.");
});

// ===============================
// SEARCH HISTORY
// ===============================

async function saveSearchHistory(query, countryCodeValue) {
  try {
    await requestJson(`${CATALOGUE_BASE_URL}/history`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        query: query,
        country_code: countryCodeValue,
      }),
    });
  } catch (error) {
    console.warn("Could not save history:", error.message);
  }
}

async function loadHistory() {
  const target = $("historyResults");

  target.innerHTML = '<p class="muted">Loading...</p>';

  try {
    const data = await requestJson(`${CATALOGUE_BASE_URL}/history`);

    const items = arrayFrom(data, ["history"]);

    target.innerHTML = items.length
      ? items
          .map(
            (item) => `
                <article class="result-card">
                    <h4>${escapeHtml(item.query || "Search")}</h4>

                    <p>
                        Country: ${escapeHtml(item.country_code || "All")}
                        · ${escapeHtml(item.created_at || "")}
                    </p>

                    <div class="card-actions">
                        <button data-repeat-search="${escapeHtml(
                          item.query || ""
                        )}">
                            Search again
                        </button>

                        ${
                          item.id
                            ? `
                            <button data-delete-history="${escapeHtml(
                              item.id
                            )}">
                                Delete
                            </button>
                        `
                            : ""
                        }
                    </div>
                </article>
            `
          )
          .join("")
      : '<p class="muted">Your search history is empty.</p>';
  } catch (error) {
    target.innerHTML = `<p class="muted">Could not load history: ${escapeHtml(
      error.message
    )}</p>`;
  }
}

async function deleteHistory(id) {
  try {
    await requestJson(
      `${CATALOGUE_BASE_URL}/history/${encodeURIComponent(id)}`,
      { method: "DELETE" }
    );

    loadHistory();
  } catch (error) {
    alert(`Could not delete history: ${error.message}`);
  }
}

async function clearHistory() {
  if (!confirm("Delete all search history?")) return;

  try {
    await requestJson(`${CATALOGUE_BASE_URL}/history`, { method: "DELETE" });

    loadHistory();
  } catch (error) {
    alert(`Could not clear history: ${error.message}`);
  }
}

$("clearHistoryBtn").addEventListener("click", clearHistory);

// ===============================
// COUNTRY FAVORITES
// ===============================

async function addCountryFavorite(code) {
  if (!code) {
    alert("This country has no country code.");
    return;
  }

  try {
    await requestJson(`${CATALOGUE_BASE_URL}/favorites`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        country_code: code,
      }),
    });

    alert(`${code} added to country favorites.`);
  } catch (error) {
    alert(`Could not add favorite: ${error.message}`);
  }
}

async function loadCountryFavorites() {
  const target = $("countryFavorites");

  target.innerHTML = '<p class="muted">Loading...</p>';

  try {
    const data = await requestJson(`${CATALOGUE_BASE_URL}/favorites`);

    const items = arrayFrom(data, ["favorites"]);

    target.innerHTML = items.length
      ? items
          .map((item) => {
            const code = countryCode(item) || item.country_code;

            return `
                    <article class="result-card">
                        <h4>${escapeHtml(countryName(item))}</h4>

                        <p>Code: ${escapeHtml(code)}</p>

                        <div class="card-actions">
                            <button data-remove-country="${escapeHtml(code)}">
                                Remove
                            </button>
                        </div>
                    </article>
                `;
          })
          .join("")
      : '<p class="muted">No favorite countries yet.</p>';
  } catch (error) {
    target.innerHTML = `<p class="muted">Could not load favorites: ${escapeHtml(
      error.message
    )}</p>`;
  }
}

async function removeCountryFavorite(code) {
  try {
    await requestJson(
      `${CATALOGUE_BASE_URL}/favorites/${encodeURIComponent(code)}`,
      { method: "DELETE" }
    );

    loadCountryFavorites();
  } catch (error) {
    alert(`Could not remove favorite: ${error.message}`);
  }
}

// ===============================
// PLACE FAVORITES
// ===============================

async function addPlaceFavorite(id) {
  try {
    await requestJson(`${CATALOGUE_BASE_URL}/place-favorites`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        place_id: Number(id),
      }),
    });

    alert("Place added to favorites.");
  } catch (error) {
    alert(`Could not add place favorite: ${error.message}`);
  }
}

async function loadPlaceFavorites() {
  const target = $("placeFavorites");

  target.innerHTML = '<p class="muted">Loading...</p>';

  try {
    const data = await requestJson(`${CATALOGUE_BASE_URL}/place-favorites`);

    const items = arrayFrom(data, ["favorites", "places"]);

    target.innerHTML = items.length
      ? items
          .map((item) => {
            const favoriteId = item.favorite_id ?? item.id;

            return `
                    <article class="result-card">
                        <h4>${escapeHtml(placeName(item))}</h4>

                        <p>${escapeHtml(
                          item.description || item.location || ""
                        )}</p>

                        <div class="card-actions">
                            <button data-remove-place-fav="${escapeHtml(
                              favoriteId
                            )}">
                                Remove favorite
                            </button>

                            <button data-place-detail="${escapeHtml(
                              placeId(item)
                            )}">
                                Details
                            </button>
                        </div>
                    </article>
                `;
          })
          .join("")
      : '<p class="muted">No favorite places yet.</p>';
  } catch (error) {
    target.innerHTML = `<p class="muted">Could not load place favorites: ${escapeHtml(
      error.message
    )}</p>`;
  }
}

async function removePlaceFavorite(id) {
  try {
    await requestJson(
      `${CATALOGUE_BASE_URL}/place-favorites/${encodeURIComponent(id)}`,
      { method: "DELETE" }
    );

    loadPlaceFavorites();
  } catch (error) {
    alert(`Could not remove favorite: ${error.message}`);
  }
}

$("loadCountryFavorites").addEventListener("click", loadCountryFavorites);

$("loadPlaceFavorites").addEventListener("click", loadPlaceFavorites);

// ===============================
// PLACE COMPARISON
// ===============================

function addToCompare(id) {
  const item = state.lastPlaces.find(
    (place) => String(placeId(place)) === String(id)
  );

  if (!item) {
    alert("Search for this place again before comparing it.");
    return;
  }

  const alreadyAdded = state.compare.some(
    (place) => String(placeId(place)) === String(id)
  );

  if (alreadyAdded) {
    state.compare = state.compare.filter(
      (place) => String(placeId(place)) !== String(id)
    );
  } else {
    if (state.compare.length >= 3) {
      alert("You can compare up to 3 places.");
      return;
    }

    state.compare.push(item);
  }

  renderCompare();

  $("placeResults").innerHTML = state.lastPlaces.map(placeCard).join("");
}

function renderCompare() {
  const target = $("compareResults");

  if (!state.compare.length) {
    target.className = "compare-grid empty-state";
    target.textContent =
      "No places selected yet. Search and add places to compare.";
    return;
  }

  target.className = "compare-grid";

  target.innerHTML = state.compare
    .map(
      (place) => `
        <article class="compare-item">
            <h3>${escapeHtml(placeName(place))}</h3>

            <p><strong>Category:</strong>
                ${escapeHtml(place.category || "Not specified")}
            </p>

            <p><strong>Country:</strong>
                ${escapeHtml(place.country_code || "Not specified")}
            </p>

            <p><strong>Location:</strong>
                ${escapeHtml(place.location || "Not specified")}
            </p>

            <p><strong>Description:</strong>
                ${escapeHtml(place.description || "Not available")}
            </p>

            <p><strong>Visitors:</strong>
                ${escapeHtml(place.visitors ?? "Not available")}
            </p>

            <button class="small-btn" data-compare="${escapeHtml(
              placeId(place)
            )}">
                Remove
            </button>
        </article>
    `
    )
    .join("");
}

// ===============================
// PLACE DETAILS
// ===============================

async function showPlaceDetails(id) {
  state.currentPlaceId = id;

  $("detailTitle").textContent = "Loading place...";

  $("detailContent").innerHTML = '<p class="muted">Loading details...</p>';

  $("detailModal").classList.remove("hidden");

  try {
    const data = await requestJson(
      `${CATALOGUE_BASE_URL}/places/${encodeURIComponent(id)}`
    );

    const place = data.place || data;

    const photos = arrayFrom(data.photos || place.photos, ["photos"]);

    const comments = arrayFrom(data.comments || place.comments, ["comments"]);

    $("detailTitle").textContent = placeName(place);

    $("detailContent").innerHTML = `
            <p class="muted">
                ${escapeHtml(place.description || "No description available.")}
            </p>

            <p>
                <strong>Category:</strong>
                ${escapeHtml(place.category || "—")}
                ·
                <strong>Country:</strong>
                ${escapeHtml(place.country_code || "—")}
            </p>

            <p>
                <strong>Location:</strong>
                ${escapeHtml(place.location || "—")}
                ·
                <strong>Visitors:</strong>
                ${escapeHtml(place.visitors ?? "—")}
            </p>

            ${
              photos.length
                ? `
                <h3>Photos</h3>

                <div class="cards">
                    ${photos
                      .map(
                        (photo) => `
                        <div class="result-card">
                            ${
                              photo.url
                                ? `
                                <img src="${escapeHtml(photo.url)}"
                                     alt="${escapeHtml(
                                       photo.caption || "Place photo"
                                     )}"
                                     style="width:100%;max-height:180px;object-fit:cover;border-radius:8px">
                            `
                                : ""
                            }

                            <p>${escapeHtml(photo.caption || "")}</p>
                        </div>
                    `
                      )
                      .join("")}
                </div>
            `
                : ""
            }

            <h3 style="margin-top:15px">
                Reviews (${comments.length})
            </h3>

            ${
              comments.length
                ? comments
                    .map(
                      (comment) => `
                    <div class="result-card">
                        <strong>${escapeHtml(
                          comment.author || "Visitor"
                        )}</strong>

                        <span class="tag">
                            ${escapeHtml(comment.rating || "—")}/5
                        </span>

                        <p>${escapeHtml(comment.text || "")}</p>
                    </div>
                `
                    )
                    .join("")
                : '<p class="muted">No reviews yet.</p>'
            }
        `;

    // Increment visitor count
    try {
      await requestJson(
        `${CATALOGUE_BASE_URL}/places/${encodeURIComponent(id)}/visit`,
        { method: "POST" }
      );
    } catch (error) {
      console.warn("Visitor counter:", error.message);
    }
  } catch (error) {
    $(
      "detailContent"
    ).innerHTML = `<p class="muted">Could not load details: ${escapeHtml(
      error.message
    )}</p>`;
  }
}

$("closeDetail").addEventListener("click", () => {
  $("detailModal").classList.add("hidden");
});

$("detailModal").addEventListener("click", (event) => {
  if (event.target === $("detailModal")) {
    $("detailModal").classList.add("hidden");
  }
});

// ===============================
// ADD REVIEW
// ===============================

async function submitComment(event) {
  event.preventDefault();

  if (!state.currentPlaceId) return;

  const payload = {
    author: $("commentAuthor").value.trim(),
    rating: Number($("commentRating").value),
    text: $("commentText").value.trim(),
  };

  try {
    await requestJson(
      `${CATALOGUE_BASE_URL}/places/${encodeURIComponent(
        state.currentPlaceId
      )}/comments`,
      {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(payload),
      }
    );

    $("commentForm").reset();

    await showPlaceDetails(state.currentPlaceId);
  } catch (error) {
    alert(`Could not submit review: ${error.message}`);
  }
}

$("commentForm").addEventListener("submit", submitComment);

// ===============================
// BUTTON ACTIONS
// ===============================

document.addEventListener("click", (event) => {
  const button = event.target.closest("button");

  if (!button) return;

  if (button.dataset.countryFav) {
    addCountryFavorite(button.dataset.countryFav);
  }

  if (button.dataset.placeFav) {
    addPlaceFavorite(button.dataset.placeFav);
  }

  if (button.dataset.placeDetail) {
    showPlaceDetails(button.dataset.placeDetail);
  }

  if (button.dataset.compare) {
    addToCompare(button.dataset.compare);
  }

  if (button.dataset.removeCountry) {
    removeCountryFavorite(button.dataset.removeCountry);
  }

  if (button.dataset.removePlaceFav) {
    removePlaceFavorite(button.dataset.removePlaceFav);
  }

  if (button.dataset.deleteHistory) {
    deleteHistory(button.dataset.deleteHistory);
  }

  if (button.dataset.repeatSearch !== undefined) {
    $("searchQuery").value = button.dataset.repeatSearch;

    activateTab("discover");

    searchCatalogue();
  }
});

// ===============================
// MULE ESB SERVICES
// ===============================

const serviceSelect = $("service");
const parameterInput = $("parameter");
const sendBtn = $("sendBtn");
const responseArea = $("response");

const parameterServices = [
  "country-info",
  "country-capital",
  "country-currency",
  "country-flag",
  "country-full-info",
  "currency-name",
  "events",
];

function updatePlaceholder() {
  const service = serviceSelect.value;

  if (service === "currency-name") {
    parameterInput.placeholder = "Enter currency code (e.g. TND)";
  } else if (service === "events") {
    parameterInput.placeholder = "Enter place ID (e.g. 1)";
  } else if (service.startsWith("country-")) {
    parameterInput.placeholder = "Enter country code (e.g. TN)";
  } else {
    parameterInput.placeholder = "No parameter required";
  }

  parameterInput.disabled = !parameterServices.includes(service);
}

function buildMuleUrl(service, parameter) {
  if (parameterServices.includes(service)) {
    return `${MULE_BASE_URL}/${service}/${encodeURIComponent(parameter)}`;
  }

  return `${MULE_BASE_URL}/${service}`;
}

async function sendMuleRequest() {
  const service = serviceSelect.value;
  const parameter = parameterInput.value.trim();

  if (parameterServices.includes(service) && !parameter) {
    responseArea.textContent = "Please enter a parameter.";
    return;
  }

  responseArea.textContent = "Loading...";
  sendBtn.disabled = true;

  try {
    const response = await fetch(buildMuleUrl(service, parameter));

    const text = await response.text();

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}\n${text}`);
    }

    try {
      responseArea.textContent = JSON.stringify(JSON.parse(text), null, 2);
    } catch {
      responseArea.textContent = text;
    }
  } catch (error) {
    responseArea.textContent = `Request failed!\n\n${error.message}`;
  } finally {
    sendBtn.disabled = false;
  }
}

serviceSelect.addEventListener("change", updatePlaceholder);

sendBtn.addEventListener("click", sendMuleRequest);

updatePlaceholder();

console.log("World Explorer Consumer initialized.");
