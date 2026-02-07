document.addEventListener("DOMContentLoaded", function () {

  // ----- FORM / INPUTS -----
  const form             = document.getElementById("bookingForm");
  const hoursInput       = document.getElementById("hours");
  const cardNumberInput  = document.getElementById("card-number");
  const expiryInput      = document.getElementById("expiry-date");   // NOW DD/MM
  const cvvInput         = document.getElementById("cvv");
  const startingInput    = document.getElementById("starting-point");
  const destinationInput = document.getElementById("destination");
  const finalBtn         = document.getElementById("final-btn");
  const errorContainer   = document.querySelector(".error-messages");

  const mapDiv       = document.getElementById("map");
  const calculateBtn = document.getElementById("calculate-btn");

  const priceInput   = document.getElementById("price_per_hour");
  const hourlyText   = document.getElementById("hourlyRateText");
  const bikeIdInput  = document.getElementById("bike_id");

  const bikeTitle    = document.getElementById("bikeTitle");
  const bikeDesc     = document.getElementById("bikeDesc");
  const bikeImg      = document.getElementById("bikeImg");

  const distanceInput = document.getElementById("distance_km");
  const durationInput = document.getElementById("duration_min");

  // (Your HTML has multiple ".bottom-text" blocks. Using same indexing you used)
  const bottomTextLines = document.querySelectorAll(".bottom-text");
  const costBikeLine  = bottomTextLines[0];
  const costTotalLine = bottomTextLines[3];

  // ----- SIMPLE VALIDATION UI HELPERS -----
  function createErrorEl() {
    const el = document.createElement("small");
    el.className = "field-error";
    el.style.display = "block";
    el.style.marginTop = "6px";
    el.style.fontWeight = "600";
    el.style.minHeight = "22px";
    return el;
  }

  const errHours = createErrorEl(); hoursInput.parentNode.appendChild(errHours);
  const errCard  = createErrorEl(); cardNumberInput.parentNode.appendChild(errCard);
  const errExp   = createErrorEl(); expiryInput.parentNode.appendChild(errExp);
  const errCvv   = createErrorEl(); cvvInput.parentNode.appendChild(errCvv);

  function setValid(input, err) {
    input.style.border = "3px solid #00ff00";
    input.style.boxShadow = "0 0 20px rgba(0,255,0,0.7)";
    input.dataset.valid = "true";
    err.textContent = "";
  }

  function setInvalid(input, err, msg) {
    input.style.border = "3px solid #ff0000";
    input.style.boxShadow = "0 0 20px rgba(255,0,0,0.7)";
    input.dataset.valid = "false";
    err.textContent = msg;
    err.style.color = "#ff0000";
  }

  function resetField(input, err) {
    input.style.border = "2px solid #029524";
    input.style.boxShadow = "none";
    input.dataset.valid = "false";
    err.textContent = "";
  }

  // ----- COST UPDATE (uses price_per_hour) -----
  function updateCost() {
    const h = parseInt(hoursInput.value) || 0;
    const rate = parseFloat(priceInput.value) || 0;
    const serviceFee = 2;
    const total = (h * rate) + serviceFee;

    if (hourlyText) hourlyText.textContent = `$${rate.toFixed(2)}`;

    if (costBikeLine) {
      costBikeLine.innerHTML =
        `<span>Bike Rental (${h} hour${h > 1 ? "s" : ""})</span><span>$${(h * rate).toFixed(2)}</span>`;
    }

    if (costTotalLine) {
      costTotalLine.innerHTML =
        `<span>Total Cost</span><span class="price">$${total.toFixed(2)}</span>`;
    }

    if (finalBtn) finalBtn.textContent = `Confirm and pay $${total.toFixed(2)}`;
  }

  // ----- LOAD BIKE FROM DB using bike_id in URL -----
  async function loadBikeFromURL() {
    const params = new URLSearchParams(window.location.search);
    const bike_id = params.get("bike_id");
    const photoFromURL = params.get("photo");

    // ✅ 1) SHOW IMAGE INSTANTLY (no waiting)
    if (photoFromURL && bikeImg) {
      bikeImg.src = `../assets/images/${photoFromURL}`;
    }

    if (!bike_id) {
      priceInput.value = priceInput.value || "0";
      updateCost();
      return;
    }

    bikeIdInput.value = bike_id;

    try {
      // ✅ 2) FETCH REAL DATA FROM DB
      const res = await fetch(`../php/get_bike.php?bike_id=${encodeURIComponent(bike_id)}`, {
        cache: "no-store"
      });
      const data = await res.json();

      if (!res.ok || data.error) throw new Error(data.error || "Bike not found");

      // ✅ 3) UPDATE UI
      if (bikeTitle) bikeTitle.textContent = data.bike_type || "Bike";
      if (bikeDesc) bikeDesc.textContent = data.description || "";
      if (bikeImg && data.photo) bikeImg.src = `../assets/images/${data.photo}`;

      priceInput.value = data.price_per_hour || 0;
      updateCost();

    } catch (err) {
      console.error("Bike load error:", err);
      alert("Bike not found in database. Please go back and choose again.");
    }
  }

  // ----- INPUT LISTENERS -----
  hoursInput.addEventListener("input", function () {
    const h = parseInt(this.value, 10);
    if (!h || h < 1) setInvalid(this, errHours, "⚠️ At least 1 hour required");
    else {
      setValid(this, errHours);
      updateCost();
    }
  });

  cardNumberInput.addEventListener("input", function () {
    let num = this.value.replace(/\D/g, "").slice(0, 16);
    this.value = num.match(/.{1,4}/g)?.join(" ") || num;

    if (num.length === 16) setValid(this, errCard);
    else if (num.length > 0) setInvalid(this, errCard, "⚠️ Exactly 16 digits required");
    else resetField(this, errCard);
  });

  // ✅ EXPIRY DATE: DD/MM (day/month)
 expiryInput.addEventListener("input", function () {
  // digits only, max 8 (DDMMYYYY)
  let digits = this.value.replace(/\D/g, "").slice(0, 8);

  // format DD/MM/YYYY
  if (digits.length > 4) {
    this.value = digits.slice(0, 2) + "/" + digits.slice(2, 4) + "/" + digits.slice(4);
  } else if (digits.length > 2) {
    this.value = digits.slice(0, 2) + "/" + digits.slice(2);
  } else {
    this.value = digits;
  }

  if (digits.length < 8) {
    resetField(this, errExp);
    return;
  }

  const day = parseInt(digits.slice(0, 2), 10);
  const month = parseInt(digits.slice(2, 4), 10);
  const year = parseInt(digits.slice(4, 8), 10);

  // basic range checks
  if (year < 1900 || year > 2100 || month < 1 || month > 12 || day < 1 || day > 31) {
    setInvalid(this, errExp, "⚠️ Invalid date (DD/MM/YYYY)");
    return;
  }

  // valid days per month
  const daysInMonth = new Date(year, month, 0).getDate();
  if (day > daysInMonth) {
    setInvalid(this, errExp, "⚠️ Invalid day for this month");
    return;
  }

  // compare to today (must be today or future)
  const entered = new Date(year, month - 1, day);
  entered.setHours(0, 0, 0, 0);

  const today = new Date();
  today.setHours(0, 0, 0, 0);

  if (entered < today) {
    setInvalid(this, errExp, "⚠️ Date must be today or later");
    return;
  }

  setValid(this, errExp);
});


  cvvInput.addEventListener("input", function () {
    const v = this.value.replace(/\D/g, "").slice(0, 4);
    this.value = v;

    if (v.length === 3 || v.length === 4) setValid(this, errCvv);
    else if (v.length > 0) setInvalid(this, errCvv, "⚠️ 3 or 4 digits required");
    else resetField(this, errCvv);
  });

  // Submit: block if invalid
  form.addEventListener("submit", function (e) {
    const allValid =
      hoursInput.dataset.valid === "true" &&
      cardNumberInput.dataset.valid === "true" &&
      expiryInput.dataset.valid === "true" &&
      cvvInput.dataset.valid === "true";

    if (!allValid) {
      e.preventDefault();
      errorContainer.textContent = "🚫 Please fix all red fields first!";
      errorContainer.style.color = "red";
      errorContainer.style.fontWeight = "bold";
      return;
    }

    // also require route distance
    if (!distanceInput.value) {
      e.preventDefault();
      alert("Please calculate the route first (distance must be filled).");
      return;
    }
  });

  // ---------- MAP + ROUTING ----------
  let map = null, routeLine = null, startMarker = null, endMarker = null;

  function initMapIfNeeded() {
    // ✅ fix "Map container is already initialized."
    if (map) return;

    // If Leaflet somehow left an old instance on this div, clear it
    // (helps during hot reload / caching)
    const mapEl = document.getElementById("map");
    if (mapEl && mapEl._leaflet_id) {
      try { mapEl._leaflet_id = null; } catch (_) {}
    }

    map = L.map("map").setView([36.7538, 3.0588], 12);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);
  }

  async function geocodePlace(q) {
    const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(q)}`;
    const res = await fetch(url, { headers: { "Accept": "application/json" } });
    const data = await res.json();
    if (!data || data.length === 0) throw new Error(`Place not found: ${q}`);
    return { lat: parseFloat(data[0].lat), lon: parseFloat(data[0].lon) };
  }

  async function getRoute(start, end) {
    const url = `https://router.project-osrm.org/route/v1/driving/${start.lon},${start.lat};${end.lon},${end.lat}?overview=full&geometries=geojson`;
    const res = await fetch(url);
    const data = await res.json();
    if (!data.routes || data.routes.length === 0) throw new Error("No route found.");
    return data.routes[0];
  }

  function clearOldRoute() {
    if (!map) return;
    if (routeLine) map.removeLayer(routeLine);
    if (startMarker) map.removeLayer(startMarker);
    if (endMarker) map.removeLayer(endMarker);

    routeLine = null;
    startMarker = null;
    endMarker = null;

    const oldBox = document.getElementById("routeInfoBox");
    if (oldBox) oldBox.remove();
  }

  function drawRoute(start, end, route) {
    initMapIfNeeded();
    clearOldRoute();

    startMarker = L.marker([start.lat, start.lon]).addTo(map).bindPopup("Start").openPopup();
    endMarker = L.marker([end.lat, end.lon]).addTo(map).bindPopup("End");

    routeLine = L.geoJSON(route.geometry, { weight: 5 }).addTo(map);
    map.fitBounds(routeLine.getBounds(), { padding: [20, 20] });
  }

  function showDistanceTime(distanceMeters, durationSeconds) {
    const km = distanceMeters / 1000;

    // minutes -> hours + minutes
    const totalMin = Math.round(durationSeconds / 60);
    const hh = Math.floor(totalMin / 60);
    const mm = totalMin % 60;

    distanceInput.value = km.toFixed(2);
    durationInput.value = totalMin.toString(); // keep as minutes for PHP if you want

    const box = document.createElement("div");
    box.id = "routeInfoBox";
    box.style.position = "absolute";
    box.style.bottom = "10px";
    box.style.left = "10px";
    box.style.background = "white";
    box.style.padding = "8px 10px";
    box.style.borderRadius = "10px";
    box.style.fontWeight = "800";
    box.style.zIndex = "999";

    const timeText = hh > 0 ? `${hh}h ${mm}min` : `${mm}min`;
    box.textContent = `Distance: ${km.toFixed(2)} km · Time: ${timeText}`;

    mapDiv.appendChild(box);
  }

  calculateBtn.addEventListener("click", async function () {
    const startText = startingInput.value.trim();
    const endText = destinationInput.value.trim();

    if (!startText || !endText) {
      alert("Please fill both starting point and destination.");
      return;
    }

    try {
      initMapIfNeeded();
      this.disabled = true;
      this.textContent = "Calculating...";

      const start = await geocodePlace(startText);
      const end = await geocodePlace(endText);
      const route = await getRoute(start, end);

      drawRoute(start, end, route);
      showDistanceTime(route.distance, route.duration);

      this.textContent = "Route Calculated!";
    } catch (err) {
      alert(err.message || "Route calculation failed.");
      this.textContent = "Calculate Route";
    } finally {
      this.disabled = false;
    }
  });

  // ----- INIT -----
  loadBikeFromURL();
  updateCost();
});
