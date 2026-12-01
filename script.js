<script>



  // ================================================
  // MAIN APPLICATION SCRIPT
  // ================================================
  
  document.addEventListener("DOMContentLoaded", () => {
    const $ = id => document.getElementById(id);
  
    // ================= WELCOME MODAL =================
    const welcomeModal = $("welcomeModal");
    if (welcomeModal && localStorage.getItem("pof_hide_welcome") !== "1") {
      welcomeModal.classList.add("open");
      document.body.style.overflow = "hidden";
    }
  
    ["welcomeClose", "welcomeEnter", "welcomeLater", "welcomeBackdrop"].forEach(id => {
      $(id)?.addEventListener("click", () => {
        if ($("welcomeRemember")?.checked) {
          localStorage.setItem("pof_hide_welcome", "1");
        }
        welcomeModal?.classList.remove("open");
        document.body.style.overflow = "";
      });
    });
  
    // ================= MAP =================
    const map = L.map('map', {
  zoomControl: false,
  tap: true,
  minZoom: 2,
  maxZoom: 19,
  worldCopyJump: true
}).setView([20, 0], 2);

const isMobile = window.matchMedia("(max-width: 720px)").matches;
L.control.zoom({ position: 'bottomleft' }).addTo(map);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  minZoom: 2,
  maxZoom: 19,
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const bounds = L.latLngBounds([[-85, -180], [85, 180]]);
map.setMaxBounds(bounds);
map.options.maxBoundsViscosity = 1.0;

// --- Resize handling ---
function refreshMapSize() {
  requestAnimationFrame(() => map.invalidateSize());
  setTimeout(() => map.invalidateSize(), 200);
}

window.addEventListener('load', refreshMapSize);
window.addEventListener('resize', refreshMapSize);
window.addEventListener('orientationchange', refreshMapSize);

if (window.visualViewport) {
  window.visualViewport.addEventListener('resize', refreshMapSize);
  window.visualViewport.addEventListener('scroll', refreshMapSize);
}

// --- Mobile menu toggle ---
const topbarEl = document.getElementById('topbar');
const menuBtn = document.getElementById('menuBtn');

function setMenu(open) {
  topbarEl.classList.toggle('open', open);
  if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  if (open) setTimeout(() => {
    const ci = document.getElementById('cityInput');
    if (ci) ci.focus();
  }, 50);
  setTimeout(() => map.invalidateSize(), 150);
}

if (menuBtn) {
  menuBtn.addEventListener('click', () => setMenu(!topbarEl.classList.contains('open')));
}

// --- City search (offline list + global fallback) ---
const cityIndex = {
  "vancouver":  { lat: 49.2827, lng: -123.1207, zoom: 12 },
  "richmond":   { lat: 49.1666, lng: -123.1336, zoom: 12 },
  "maple ridge":   { lat: 49.2193, lng: -122.6019, zoom: 12 },
  "abbotsford": { lat: 49.0504, lng: -122.3045, zoom: 12 },
  "chilliwack": { lat: 49.1579, lng: -121.9515, zoom: 12 },
  "calgary":    { lat: 51.0447, lng: -114.0719, zoom: 11 },
  "edmonton":   { lat: 53.5461, lng: -113.4938, zoom: 11 },
  "winnipeg":   { lat: 49.8951, lng: -97.1384,  zoom: 11 },
  "toronto":    { lat: 43.6532, lng: -79.3832,  zoom: 11 },
  "new york":   { lat: 40.7128, lng: -74.0060,  zoom: 11 },
  "dublin":     { lat: 53.3498, lng: -6.2603,   zoom: 12 },
  "london":     { lat: 51.5072, lng: -0.1276,   zoom: 11 },
  "rome":       { lat: 41.9028, lng: 12.4964,   zoom: 12 },
  "paris":      { lat: 48.8566, lng: 2.3522,    zoom: 12 },
  "tokyo":      { lat: 35.6762, lng: 139.6503,  zoom: 11 },
  "sydney":     { lat: -33.8688,lng: 151.2093,  zoom: 11 }
};

const normalizeCity = (s) => (s || "").trim().toLowerCase();

const input = document.getElementById('cityInput');
const searchBtn = document.getElementById('searchBtn');
const resetBtn = document.getElementById('resetBtn');

async function geocodeNominatim(query) {
  const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=${encodeURIComponent(query)}`;

  const res = await fetch(url, {
    method: "GET",
    headers: {
      "Accept": "application/json",
      "Accept-Language": "en"
    }
  });

  if (!res.ok) throw new Error(`Nominatim HTTP ${res.status}`);
  const data = await res.json();
  return (Array.isArray(data) && data.length) ? data[0] : null;
}

async function goToCity() {
  const raw = input.value.trim();
  if (!raw) return;

  const key = normalizeCity(raw);
  const offline = cityIndex[key];
  if (offline) {
    map.setView([offline.lat, offline.lng], offline.zoom ?? 12, { animate: true });
    if (window.innerWidth <= 720) setMenu(false);
    return;
  }

  try {
    const result = await geocodeNominatim(raw);

    if (!result) {
      alert("Location not found. Try being more specific (e.g., 'Rome Italy').");
      return;
    }

    const lat = parseFloat(result.lat);
    const lng = parseFloat(result.lon);

    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
      throw new Error("Invalid coordinates returned");
    }

    map.setView([lat, lng], 12, { animate: true });
    if (window.innerWidth <= 720) setMenu(false);

  } catch (err) {
    console.error("Geocode error:", err);
    const isFile = window.location.protocol === "file:";
    alert(
      "Search failed.\n\n" +
      (isFile
        ? "You're opening this as a local file (file://). Upload it to your site (https://...) or run a local server, then it will work.\n\n"
        : "") +
      "Error: " + (err?.message || err)
    );
  }
}

searchBtn.addEventListener('click', goToCity);
input.addEventListener('keydown', (e) => { if (e.key === 'Enter') goToCity(); });

resetBtn.addEventListener('click', () => {
  input.value = "";
  map.setView([20, 0], 2, { animate: true });
  if (window.innerWidth <= 720) setMenu(false);
});

// --- Mock pins ---
const mockPins = [
  { id: "PIN-001", city: "Vancouver", country: "Canada", lat: 49.2827, lng: -123.1207, images: 16,
    thumbs: [
      "uploads/Canada/British Columbia/Vancouver/1.jpg",
      "uploads/Canada/British Columbia/Vancouver/2.jpg",
      "uploads/Canada/British Columbia/Vancouver/3.jpg",
      "uploads/Canada/British Columbia/Vancouver/4.jpg",
      "uploads/Canada/British Columbia/Vancouver/5.jpg",
      "uploads/Canada/British Columbia/Vancouver/6.jpg",
      "uploads/Canada/British Columbia/Vancouver/7.jpg",
      "uploads/Canada/British Columbia/Vancouver/8.jpg",
      "uploads/Canada/British Columbia/Vancouver/9.jpg",
      "uploads/Canada/British Columbia/Vancouver/10.jpg",
      "uploads/Canada/British Columbia/Vancouver/11.jpg",
      "uploads/Canada/British Columbia/Vancouver/12.jpg",
      "uploads/Canada/British Columbia/Vancouver/13.jpg",
      "uploads/Canada/British Columbia/Vancouver/14.jpg",
      "uploads/Canada/British Columbia/Vancouver/15.jpg",
      "uploads/Canada/British Columbia/Vancouver/16.jpg",
      "uploads/Canada/British Columbia/Vancouver/17.jpg",
      "uploads/Canada/British Columbia/Vancouver/18.jpg",
    ]
  },
  { id: "PIN-001", city: "Richmond", country: "Canada", lat: 49.1666, lng: -123.1336, images: 6,
    thumbs: [
      "uploads/Canada/British Columbia/Richmond/1.jpg",
      "uploads/Canada/British Columbia/Richmond/2.jpg",
      "uploads/Canada/British Columbia/Richmond/3.jpg",
      "uploads/Canada/British Columbia/Richmond/4.jpg",
      "uploads/Canada/British Columbia/Richmond/5.jpg",
      "uploads/Canada/British Columbia/Richmond/6.jpg",
    ]
  },
  { id: "PIN-002", city: "Abbotsford", country: "Canada", lat: 49.0504, lng: -122.3045, images: 7,
    thumbs: [
      "uploads/Canada/British Columbia/Abbotsford/1.jpg",
      "uploads/Canada/British Columbia/Abbotsford/2.jpg",
      "uploads/Canada/British Columbia/Abbotsford/3.jpg",
      "uploads/Canada/British Columbia/Abbotsford/4.jpg",
      "uploads/Canada/British Columbia/Abbotsford/5.jpg",
      "uploads/Canada/British Columbia/Abbotsford/6.jpg",
      "uploads/Canada/British Columbia/Abbotsford/7.jpg",
    ]
  },
  { id: "PIN-002", city: "Maple Ridge", country: "Canada", lat: 49.2193, lng: -122.6019, images: 1,
    thumbs: [
      "uploads/Canada/British Columbia/Maple Ridge/1.jpg",
    ]
  },
  { id: "PIN-002", city: "Chilliwack", country: "Canada", lat: 49.1579, lng: -121.9515, images: 7,
    thumbs: [
      "uploads/Canada/British Columbia/Chilliwack/1.jpg",
      "uploads/Canada/British Columbia/Chilliwack/2.jpg",
      "uploads/Canada/British Columbia/Chilliwack/3.jpg",
      "uploads/Canada/British Columbia/Chilliwack/4.jpg",
      "uploads/Canada/British Columbia/Chilliwack/5.jpg",
      "uploads/Canada/British Columbia/Chilliwack/6.jpg",
      "uploads/Canada/British Columbia/Chilliwack/7.jpg",
    ]
  },
  { id: "PIN-003", city: "Calgary", country: "Canada", lat: 51.0447, lng: -114.0719, images: 8,
    thumbs: [
      "uploads/Canada/Alberta/Calgary/1.jpg",
      "uploads/Canada/Alberta/Calgary/2.jpg",
      "uploads/Canada/Alberta/Calgary/3.jpg",
      "uploads/Canada/Alberta/Calgary/4.jpg",
      "uploads/Canada/Alberta/Calgary/5.jpg",
      "uploads/Canada/Alberta/Calgary/6.jpg",
      "uploads/Canada/Alberta/Calgary/7.jpg",
      "uploads/Canada/Alberta/Calgary/8.jpg"
    ]
  },
  { id: "PIN-003", city: "Edmonton", country: "Canada", lat: 53.5461, lng: -113.4938, images: 8,
    thumbs: [
      "uploads/Canada/Alberta/Edmonton/1.jpg",
      "uploads/Canada/Alberta/Edmonton/2.jpg",
      "uploads/Canada/Alberta/Edmonton/3.jpg",
      "uploads/Canada/Alberta/Edmonton/4.jpg",
      "uploads/Canada/Alberta/Edmonton/5.jpg",
      "uploads/Canada/Alberta/Edmonton/6.jpg",
      "uploads/Canada/Alberta/Edmonton/7.jpg",
      "uploads/Canada/Alberta/Edmonton/8.jpg"
    ]
  },
  { id: "PIN-003", city: "Winnipeg", country: "Canada", lat: 49.8951, lng: -97.1384, images: 3,
    thumbs: [
      "uploads/Canada/Manitoba/Winnipeg/1.jpg",
      "uploads/Canada/Manitoba/Winnipeg/2.jpg",
      "uploads/Canada/Manitoba/Winnipeg/3.jpg",
    ]
  },
  { id: "PIN-004", city: "Toronto", country: "Canada", lat: 43.6532, lng: -79.3832, images: 18,
    thumbs: [
      "uploads/Canada/Ontario/Toronto/1.jpg",
      "uploads/Canada/Ontario/Toronto/2.jpg",
      "uploads/Canada/Ontario/Toronto/3.jpg",
      "uploads/Canada/Ontario/Toronto/4.jpg",
      "uploads/Canada/Ontario/Toronto/5.jpg",
      "uploads/Canada/Ontario/Toronto/6.jpg",
    ]
  },     
  { id: "PIN-005", city: "New York", country: "USA", lat: 40.7128, lng: -74.0060, images: 22,
    thumbs: [
      "uploads/USA/New York/New York/1.jpg",
      "uploads/USA/New York/New York/2.jpg",
      "uploads/USA/New York/New York/3.jpg",
      "uploads/USA/New York/New York/4.jpg",
      "uploads/USA/New York/New York/5.jpg",
    ]
  },
  { id: "PIN-006", city: "Dublin", country: "Ireland", lat: 53.3498, lng: -6.2603, images: 9 },
  { id: "PIN-007", city: "London", country: "UK", lat: 51.5072, lng: -0.1276, images: 15 },
  { id: "PIN-003", city: "Rome", country: "Canada", lat: 41.9028, lng: 12.4964, images: 1,
    thumbs: [
      "uploads/Europe/Italy/Rome/1.jpg",
    ]
  },  
  { id: "PIN-008", city: "Paris", country: "France", lat: 48.8566, lng: 2.3522, images: 11 },
  { id: "PIN-009", city: "Tokyo", country: "Japan", lat: 35.6762, lng: 139.6503, images: 25 },
  { id: "PIN-010", city: "Sydney", country: "Australia", lat: -33.8688, lng: 151.2093, images: 10 }
];

const clusters = L.markerClusterGroup({ showCoverageOnHover: false, spiderfyOnMaxZoom: true, maxClusterRadius: 50 });

function makePopupHtml(pin) {
  const list = (pin.thumbs || []).slice(0, 6);

  const thumbsHtml = list.map((url, idx) => `
    <a class="thumbLink"
       href="#"
       data-city="${pin.city}"
       data-index="${idx}"
       data-src="${encodeURI(url)}">
      <img class="thumbImg" src="${encodeURI(url)}" alt="${pin.city} image ${idx+1}" loading="lazy">
    </a>
  `).join("");

  const empty = `<div class="thumb" style="grid-column:1/-1;width:auto;">No images yet</div>`;

  return `
    <div>
      <p class="popup-title">${pin.city}, ${pin.country}</p>
      <p class="popup-sub">${((pin.thumbs && pin.thumbs.length) ? pin.thumbs.length : 0)} image(s) • ${pin.id}</p>
      <div class="thumbs">${thumbsHtml || empty}</div>
    </div>
  `;
}

mockPins.forEach(pin => {
  const marker = L.marker([pin.lat, pin.lng]);
  marker.bindPopup(makePopupHtml(pin), { maxWidth: 260 });
  clusters.addLayer(marker);
});
map.addLayer(clusters);
  
    // ================= ACCOUNT MENU =================
    const accountBtn = $("accountBtn");
    const accountMenu = $("accountMenu");
  
    accountBtn?.addEventListener("click", e => {
      e.stopPropagation();
      accountMenu?.classList.toggle("open");
    });
  
    document.addEventListener("click", () => accountMenu?.classList.remove("open"));
  
    // ================= AUTH MODALS =================
    $("openSignup")?.addEventListener("click", e => {
      e.preventDefault();
      $("signupModal")?.classList.add("open");
      document.body.style.overflow = "hidden";
    });
  
    $("openLogin")?.addEventListener("click", e => {
      e.preventDefault();
      $("loginModal")?.classList.add("open");
      document.body.style.overflow = "hidden";
    });
  
    // ================= UNIFIED UPLOAD FLOW =================
    $("openUploadModal")?.addEventListener("click", () => {
  const isLoggedIn = localStorage.getItem("pof_logged_in") === "1";

  // 👇 new anonymous modal id
  const targetModal = isLoggedIn ? "uploadModal" : "anonUploadModal";

  document.getElementById(targetModal)?.classList.add("open");
  document.body.style.overflow = "hidden";
});

  
    // Close all upload/auth modals
    document.querySelectorAll(
  '.authModal .close, .authModal .authBackdrop, ' +
  '.uploadModal .uploadClose, .uploadModal .uploadBackdrop, ' +
  '.anonModal .anonClose, .anonModal .anonBackdrop, ' +
  '.anonUploadModal .anonBackdrop, .anonUploadModal .anonClose'
).forEach(el => {
  el.addEventListener("click", () => {
    document.querySelectorAll(
      '.authModal, .uploadModal, .anonModal, .anonUploadModal'
    ).forEach(m => m.classList.remove("open"));
    document.body.style.overflow = "";
  });
});

  
    // Escape key closes modals
    document.addEventListener("keydown", e => {
      if (e.key === "Escape") {
        const anyOpen = document.querySelector('.authModal.open, .uploadModal.open, .anonModal.open, .welcomeModal.open');
        if (anyOpen) {
          document.querySelectorAll('.authModal.open, .uploadModal.open, .anonModal.open, .welcomeModal.open')
            .forEach(m => m.classList.remove("open"));
          document.body.style.overflow = "";
        }
      }
    });


    function showLoggedInUser() {
  const user = JSON.parse(localStorage.getItem("pof_user") || "{}");

  if(user.profile_image) {
    const avatarImg = document.getElementById("profileAvatarImg");
    if (avatarImg) {
        console.log("Setting profile image:", user.profile_image);
        avatarImg.src = user.profile_image;
    }
}

  if (user.name) {
    document.querySelector(".profileUsername").textContent = user.name;
  }
  else
  {
    document.querySelector(".profileUsername").textContent = user.email;
  }
}

function showLoggedInUserImages() {

  const user = JSON.parse(localStorage.getItem("pof_user") || "{}");
  const token = localStorage.getItem("pof_token");
  const grid = document.querySelector(".profileGrid");
  const imagecountdiv=document.querySelector(".imagecount");
//alert(user.id);
//alert(token);
  if (!user.id || !token) return;
//alert("sdfdsfdsfd");
  fetch(`${BASE_URL}/user-images?user_id=${user.id}`, {
    method: "GET",
    headers: {
      "Content-Type": "application/json",
      "Accept": "application/json",
      "Authorization": `Bearer ${token}`
    },
   
  })
  .then(res => res.json())
  .then(result => {
    JSON.stringify(result);
    if (!result.status) return;

    grid.innerHTML = "";

    if (result.data.length === 0) {
      grid.innerHTML = `<div style="
          grid-column: 1 / -1;
          text-align: center;
          padding: 60px 20px;
          color: #999;
          font-size: 16px;
          font-style: italic;
          display: flex;
          align-items: center;
          justify-content: center;
          height: 100%;
          min-height: 200px;
        ">
          No images uploaded yet.
        </div>
      `;
      return;
    }
     imagecountdiv.innerHTML = "<strong>"+result.data.length+"</strong><span>Posts</span>";
    result.data.forEach(img => {
      const image = document.createElement("img");
      image.src = img.image_url;   // must be full URL from API
      image.alt = "User Image";
      grid.appendChild(image);
    });
  })
  .catch(err => console.error("Image load error:", err));
}

// ================= LOGOUT FUNCTIONALITY =================
function handleLogout() {
  const token = localStorage.getItem("pof_token");
  
  // Call the logout API endpoint if token exists
  if (token) {
    fetch(`${BASE_URL}/logout`, {
      method: "POST",
      headers: {
        "Authorization": `Bearer ${token}`,
        "Accept": "application/json"
      }
    })
    .then(res => res.json())
    .then(result => {
      console.log("Logout API response:", result);
    })
    .catch(err => {
      console.error("Logout API error:", err);
    });
  }
  
  // Clear all authentication-related data from localStorage
  localStorage.removeItem("pof_logged_in");
  localStorage.removeItem("pof_token");
  localStorage.removeItem("pof_user");
  
  // Update UI to show logged out state
  updateAuthUI();
  
  // Close any open modals
  document.querySelectorAll('.authModal.open, .uploadModal.open, .anonUploadModal.open, .profileModal.active')
    .forEach(m => m.classList.remove("open", "active"));
  document.body.style.overflow = "";
  
  // Close account menu
  document.getElementById("accountMenu")?.classList.remove("open");
  
  // Show success message
  alert("You have been logged out successfully.");
};

  
    // ================= SIMPLE AUTH SIMULATION =================
    function updateAuthUI() {
      const loggedIn = localStorage.getItem("pof_logged_in") === "1";
      $("openSignup").style.display = loggedIn ? "none" : "";
      $("openLogin").style.display = loggedIn ? "none" : "";

      const myProfileBtn = document.getElementById("myProfileBtn");
  if (myProfileBtn) {
    myProfileBtn.style.display = loggedIn ? "flex" : "none";
  }

  if (logoutBtn) {
        logoutBtn.style.display = loggedIn ? "flex" : "none";
      }

  showLoggedInUser();
  showLoggedInUserImages();

      
    }
  
   $("signupForm")?.addEventListener("submit", async (e) => {
  e.preventDefault();

  const form = e.target;
  const name = form.name.value.trim();
  const email = form.email.value.trim();
  const password = form.password.value;
  const confirmPassword = form.confirm_password.value;

  // Basic validation
  if (password.length < 8) {
    alert("Password must be at least 8 characters");
    return;
  }

  if (password !== confirmPassword) {
    alert("Passwords do not match");
    return;
  }

  try {
    const response = await fetch(`${BASE_URL}/register`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({
        name,
        email,
        password,
        password_confirmation: confirmPassword
      })
    });

   const result = await response.json();

    if (result.status === true) {
      //json.stringify(result); 
     

       localStorage.setItem("pof_user", JSON.stringify({
            id: result.user.id,
            name: name,
            email: email
        }));

       localStorage.setItem("pof_logged_in", "1");
       localStorage.setItem("token", result.token);
       alert(result.message);
         form.reset();
      $("signupModal").classList.remove("open");
        updateAuthUI();

     
    } else {
      alert(result.message || "Registration failed");
    }

  } catch (error) {
    console.error("Signup Error:", error);
    alert("Something went wrong. Please try again.");
  }
});

   $("loginForm")?.addEventListener("submit", async (e) => {
  e.preventDefault();

  const form = e.target;
  const email = form.email.value.trim();
  const password = form.password.value;

  try {
    const response = await fetch(`${BASE_URL}/login`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
      },
      body: JSON.stringify({ email, password })
    });

    const result = await response.json();

    if (!response.ok) {
      alert(result.message || "Invalid credentials");
      return;
    }

    // ✅ Save token from Laravel
    localStorage.setItem("pof_token", result.access_token);
    localStorage.setItem("pof_logged_in", "1");

    // Optional (no password!)

      localStorage.setItem("pof_user", JSON.stringify({
            id: result.user.id,
            name: result.user.name,
            email: result.user.email,
            profile_image: result.user.profile_image,
        }));
    

    $("loginModal").classList.remove("open");
    updateAuthUI();
    form.reset();

  } catch (error) {
    console.error("Login error:", error);
    alert("Server error. Please try again.");
  }
});

    $("uploadCountry")?.addEventListener("change", loadStates);
    
    $("goLogin")?.addEventListener("click", e => {
      e.preventDefault();
      $("anonymousModal").classList.remove("open");
      $("loginModal").classList.add("open");
    });


    document.getElementById("logoutBtn")?.addEventListener("click", function(e) {
      e.preventDefault();
      e.stopPropagation();
      handleLogout();
    });
  
    // Initial UI sync
    updateAuthUI();
  });
//initUploadForm();
  function initUploadForm() {
  const form = document.getElementById("uploadForm");
  const fileInput = document.getElementById("fileInput1");
  const uploadBtn = document.getElementById("uploadBtn1");

  if (!form) return;

  // Enable upload button when files selected
  fileInput.addEventListener("change", () => {
    uploadBtn.disabled = fileInput.files.length === 0;
  });

  // Submit form
  form.addEventListener("submit", async (e) => {
    e.preventDefault();

    const token = localStorage.getItem("pof_token");

    if (!token) {
      alert("Please login first");
      return;
    }

    const formData = new FormData(form);

    try {
      const response = await fetch(`${BASE_URL}/upload-images`, {
        method: "POST",
        headers: {
          "Authorization": `Bearer ${token}`,
          "Accept": "application/json"
        },
        body: formData
      });

      const result = await response.json();

      if (!response.ok || !result.status) {
        alert(result.message || "Upload failed");
        return;
      }

      alert(result.message);

      form.reset();
      uploadBtn.disabled = true;
      document.getElementById("uploadPreviewGrid").innerHTML = "";
      document.getElementById("uploadModal").classList.remove("open");

      // Reload user images
      showLoggedInUserImages();

    } catch (error) {
      console.error("Upload error:", error);
      alert("Something went wrong");
    }
  });
}
document.getElementById("uploadDropZone")?.addEventListener("click", () => {
  document.getElementById("fileInput1").click();
});
function validateUploadForm() {
  const country = document.getElementById("uploadCountry").value;
  const state = document.getElementById("uploadState").value;
  const city = document.getElementById("uploadCity").value.trim();
  const files = document.getElementById("fileInput1").files.length;

  document.getElementById("uploadBtn1").disabled =
    !(country && state && city && files);
}


  /* =========================================================
   UPLOAD SCRIPT – LOGGED-IN + ANONYMOUS (FINAL)
   ========================================================= */

   document.addEventListener("DOMContentLoaded", () => {

initUploader({
  dropZoneId: "uploadDropZone",
  fileInputId: "fileInput1",
  previewGridId: "uploadPreviewGrid",
  uploadBtnId: "uploadBtn1",
  maxFiles: 20
});

initUploader({
  dropZoneId: "anonDropZone",
  fileInputId: "fileInput2",
  previewGridId: "anonPreviewGrid",
  uploadBtnId: "uploadBtn2",
  maxFiles: 5
});

});


/* ======================================================
 UNIVERSAL UPLOADER (FIXED)
====================================================== */

function initUploader({
dropZoneId,
fileInputId,
previewGridId,
uploadBtnId,
maxFiles
}) {

const dropZone = document.getElementById(dropZoneId);
const previewGrid = document.getElementById(previewGridId);
const uploadBtn = document.getElementById(uploadBtnId);

if (!dropZone || !previewGrid || !uploadBtn) return;

/* hidden file input (dynamic) */
let fileInput = document.getElementById(fileInputId);
if (!fileInput) {
  fileInput = document.createElement("input");
  fileInput.type = "file";
  fileInput.accept = "image/*";
  fileInput.multiple = true;
  fileInput.id = fileInputId;
  fileInput.style.display = "none";
  document.body.appendChild(fileInput);
}

let files = [];

/* CLICK */
dropZone.addEventListener("click", () => fileInput.click());

/* INPUT CHANGE */
fileInput.addEventListener("change", () => {
  addFiles(fileInput.files);
});

/* DRAG EVENTS */
["dragenter","dragover"].forEach(evt => {
  dropZone.addEventListener(evt, e => {
    e.preventDefault();
    dropZone.classList.add("dragover");
  });
});

["dragleave","drop"].forEach(evt => {
  dropZone.addEventListener(evt, () => {
    dropZone.classList.remove("dragover");
  });
});

dropZone.addEventListener("drop", e => {
  e.preventDefault();
  addFiles(e.dataTransfer.files);
});

/* ADD FILES */
function addFiles(fileList) {
  for (let file of fileList) {
    if (!file.type.startsWith("image/")) continue;
    if (file.size > 20 * 1024 * 1024) continue;
    if (files.length >= maxFiles) break;
    files.push(file);
  }

  syncInput();
  render();
}

/* PREVIEW */
function render() {
  previewGrid.innerHTML = "";

  files.forEach((file, index) => {
    const reader = new FileReader();
    reader.onload = e => {
      const div = document.createElement("div");
      div.className = "previewItem";
      div.innerHTML = `
        <img src="${e.target.result}">
        <button class="removeBtn">✕</button>
      `;

      div.querySelector(".removeBtn").onclick = () => {
        files.splice(index, 1);
        syncInput();
        render();
      };

      previewGrid.appendChild(div);
    };
    reader.readAsDataURL(file);
  });

  updateUI();
}

/* ===============================
   UPDATE UI (SAME AS YOUR CODE)
   =============================== */
function updateUI() {
  const text = dropZone.querySelector(".upload-text");
  const hint = dropZone.querySelector(".upload-hint");

  if (files.length === 0) {
    uploadBtn.disabled = true;
    text.textContent = "Tap to upload photos";
    hint.textContent = "or drag & drop • Max 20MB";
    dropZone.classList.remove("active");
  } else {
    uploadBtn.disabled = false;
    text.textContent =
      `${files.length} photo${files.length > 1 ? "s" : ""} selected`;
    hint.textContent = "Tap to add more or remove";
    dropZone.classList.add("active");
  }
}

/* ===============================
   SYNC INPUT (SAME AS YOUR CODE)
   =============================== */
function syncInput() {
  const dt = new DataTransfer();
  files.forEach(f => dt.items.add(f));
  fileInput.files = dt.files;
}
}




/* =========================================================
 ANONYMOUS PREVIEW + REORDER
 ========================================================= */

function renderAnonPreview(dropZone, uploadBtn, previewGrid) {

previewGrid.innerHTML = '';

anonSelectedFiles.forEach((file, index) => {
  const reader = new FileReader();

  reader.onload = e => {
    const div = document.createElement('div');
    div.className = 'previewItem';
    div.draggable = true;
    div.dataset.index = index;

    div.innerHTML = `
      <img src="${e.target.result}">
      <button class="removeBtn">✕</button>
    `;

    /* Remove */
    div.querySelector('.removeBtn').onclick = () => {
      anonSelectedFiles.splice(index, 1);
      renderAnonPreview(dropZone, uploadBtn, previewGrid);
    };

    /* Drag reorder */
    div.addEventListener('dragstart', () => div.classList.add('dragging'));
    div.addEventListener('dragend', () => {
      div.classList.remove('dragging');
      syncOrder(previewGrid);
    });

    previewGrid.appendChild(div);
  };

  reader.readAsDataURL(file);
});

previewGrid.addEventListener('dragover', e => {
  e.preventDefault();
  const dragging = previewGrid.querySelector('.dragging');
  const after = getAfterElement(previewGrid, e.clientX);
  after ? previewGrid.insertBefore(dragging, after)
        : previewGrid.appendChild(dragging);
});

updateAnonUI(dropZone, uploadBtn);
}



// ================= REGISTER FROM ANON UPLOAD =================
document.getElementById("openSignupFromAnon")?.addEventListener("click", () => {

// close anonymous upload modal
document.getElementById("anonUploadModal")?.classList.remove("open");

// open signup modal
document.getElementById("signupModal")?.classList.add("open");

// keep background locked
document.body.style.overflow = "hidden";
});


/* =========================================================
 HELPERS
 ========================================================= */

function getAfterElement(container, x) {
const items = [...container.querySelectorAll('.previewItem:not(.dragging)')];
return items.reduce((closest, child) => {
  const box = child.getBoundingClientRect();
  const offset = x - box.left - box.width / 2;
  return offset < 0 && offset > closest.offset
    ? { offset, element: child }
    : closest;
}, { offset: Number.NEGATIVE_INFINITY }).element;
}

function syncOrder(container) {
const reordered = [];
container.querySelectorAll('.previewItem').forEach(item => {
  reordered.push(anonSelectedFiles[item.dataset.index]);
});
anonSelectedFiles.length = 0;
anonSelectedFiles.push(...reordered);
}

function updateAnonUI(dropZone, uploadBtn) {

if (anonSelectedFiles.length > 0) {
  uploadBtn.disabled = false;
  dropZone.classList.add('active');
  dropZone.querySelector('.upload-text').textContent =
    `${anonSelectedFiles.length} photo${anonSelectedFiles.length > 1 ? 's' : ''} selected`;
  dropZone.querySelector('.upload-hint').textContent =
    'Tap to add more • Drag to reorder';
} else {
  uploadBtn.disabled = true;
  dropZone.classList.remove('active');
  dropZone.querySelector('.upload-text').textContent =
    'Tap to upload photos';
  dropZone.querySelector('.upload-hint').textContent =
    'or drag & drop\nJPG, PNG, HEIC • Max 20MB';
}
}

function showAnonLocationStep() {

// hide both buttons
document.getElementById("anonStepButtons").style.display = "none";

// show country / state / city + upload button
document.getElementById("anonLocationStep").style.display = "block";
}

function updateAnonUI() {
  const finalBtn = document.getElementById("finalUploadBtn");

  if (anonSelectedFiles.length > 0) {
    finalBtn.disabled = false;
  } else {
    finalBtn.disabled = true;
  }
}

const profileModal = document.getElementById("profileModal");
  const myProfileBtn = document.getElementById("myProfileBtn");
  const closeBtn = document.querySelector(".profileClose");
  const backdrop = document.querySelector(".profileBackdrop");

  // OPEN modal
  myProfileBtn.onclick = function () {
    profileModal.classList.add("active");
  };

  // CLOSE modal (X)
  closeBtn.onclick = function () {
    profileModal.classList.remove("active");
  };

  // CLOSE modal (backdrop)
  backdrop.onclick = function () {
    profileModal.classList.remove("active");
  };

  // OPTIONAL: ESC key close
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      profileModal.classList.remove("active");
    }
  });


  const avatarInput = document.getElementById("avatarInput");
const avatarImg = document.getElementById("profileAvatarImg");

// Function to GET profile image from API
async function getProfileImageFromAPI() {
  const token = localStorage.getItem("pof_token");
  
  if (!token) {
    console.log("No token found, user not logged in");
    return null;
  }

  try {
    const response = await fetch(`${BASE_URL}/profile-image`, {
      method: "GET",
      headers: {
        "Authorization": `Bearer ${token}`,
        "Accept": "application/json",
        "Content-Type": "application/json"
      }
    });

    if (!response.ok) {
      throw new Error(`API Error: ${response.status}`);
    }

    const result = await response.json();
    
    if (result.status === true && result.profile_image) {
      return result.profile_image;
    } else {
      console.log("No profile image found in API response");
      return null;
    }
    
  } catch (error) {
    console.error("Error fetching profile image:", error);
    return null;
  }
}

// Function to UPDATE profile image via API
async function updateProfileImageViaAPI(file) {
  const token = localStorage.getItem("pof_token");
  
  if (!token) {
    return { success: false, message: "Please login to update profile image" };
  }

  try {
    // Create form data
    const formData = new FormData();
    formData.append('profile_image', file);

    // Upload to API
    const response = await fetch(`${BASE_URL}/upload-profile-image`, {
      method: "POST",
      headers: {
        "Authorization": `Bearer ${token}`,
        "Accept": "application/json"
        // Don't set Content-Type for FormData
      },
      body: formData
    });

    const result = await response.json();

    if (response.ok && result.status === true) {
      return { 
        success: true, 
        message: result.message || "Profile image updated successfully!",
        profile_image: result.profile_image || result.image_url
      };
    } else {
      return { 
        success: false, 
        message: result.message || "Failed to update profile image" 
      };
    }

  } catch (error) {
    console.error("Upload error:", error);
    return { 
      success: false, 
      message: "Network error. Please try again." 
    };
  }
}

// Function to load and display profile image on page load
async function loadProfileImage() {
  if (!avatarImg) return;
  
  // Show loading state
  avatarImg.style.opacity = '0.7';
  
  // First, try to get image from localStorage
  const user = JSON.parse(localStorage.getItem("pof_user") || "{}");
  if (user.profile_image) {
    avatarImg.src = user.profile_image;
    avatarImg.style.opacity = '1';
  }
  
  // Then fetch from API and update if different
  const apiImageUrl = await getProfileImageFromAPI();
  if (apiImageUrl) {
    avatarImg.src = apiImageUrl;
    avatarImg.style.opacity = '1';
    
    // Update localStorage with API response
    if (user.profile_image !== apiImageUrl) {
      user.profile_image = apiImageUrl;
      localStorage.setItem("pof_user", JSON.stringify(user));
    }
  }
  
  // Set error handler for broken images
  avatarImg.onerror = function() {
    console.log("Profile image failed to load, using default");
    this.src = "https://images.unsplash.com/photo-1564564244660-5d73c057f2d8?w=400";
    this.style.opacity = '1';
  };
}

// Updated avatar input event listener
avatarInput.addEventListener("change", async function () {
  const file = this.files[0];
  if (!file) return;

  // Only allow images
  if (!file.type.startsWith("image/")) {
    alert("Please select an image file (JPG, PNG, GIF, WEBP)");
    return;
  }

  // Check file size (max 5MB)
  if (file.size > 5 * 1024 * 1024) {
    alert("File size must be less than 5MB");
    return;
  }

  // Show immediate preview
  const reader = new FileReader();
  reader.onload = function (e) {
    avatarImg.src = e.target.result;
    avatarImg.style.opacity = '0.8'; // Slight dimming to indicate upload in progress
  };
  reader.readAsDataURL(file);

  // Upload to API
  const result = await updateProfileImageViaAPI(file);
  
  if (result.success) {
    // Update image with URL from API
    if (result.profile_image) {
      avatarImg.src = result.profile_image;
    }
    
    // Update localStorage
    const user = JSON.parse(localStorage.getItem("pof_user") || "{}");
    user.profile_image = result.profile_image || avatarImg.src;
    localStorage.setItem("pof_user", JSON.stringify(user));
    
    // Show success message
    alert(result.message);
    
  } else {
    // Show error but keep the preview
    alert(result.message);
    console.log("Profile image preview shown but not saved to server");
    
    // Save preview to localStorage temporarily
    const user = JSON.parse(localStorage.getItem("pof_user") || "{}");
    user.temp_profile_preview = avatarImg.src;
    localStorage.setItem("pof_user", JSON.stringify(user));
  }
  
  // Reset opacity
  avatarImg.style.opacity = '1';
  
  // Reset input to allow same file to be selected again
  this.value = '';
});

// Add drag & drop functionality
if (avatarImg) {
  // Make avatar image clickable
  avatarImg.style.cursor = 'pointer';
  avatarImg.title = 'Click to change profile picture';
  
  avatarImg.addEventListener('click', function() {
    avatarInput.click();
  });
  
  // Add hover effects
  avatarImg.addEventListener('mouseenter', function() {
    this.style.transform = 'scale(1.05)';
    this.style.transition = 'transform 0.3s ease';
  });
  
  avatarImg.addEventListener('mouseleave', function() {
    this.style.transform = 'scale(1)';
  });
  
  // Add hover overlay text
  const avatarWrapper = avatarImg.parentElement;
  if (avatarWrapper) {
    const overlay = document.createElement('div');
    overlay.className = 'avatar-hover-overlay';
    overlay.innerHTML = 'Change Photo';
    overlay.style.position = 'absolute';
    overlay.style.top = '0';
    overlay.style.left = '0';
    overlay.style.width = '100%';
    overlay.style.height = '100%';
    overlay.style.background = 'rgba(0,0,0,0.5)';
    overlay.style.borderRadius = '50%';
    overlay.style.display = 'flex';
    overlay.style.alignItems = 'center';
    overlay.style.justifyContent = 'center';
    overlay.style.color = 'white';
    overlay.style.fontSize = '14px';
    overlay.style.fontWeight = 'bold';
    overlay.style.opacity = '0';
    overlay.style.transition = 'opacity 0.3s ease';
    overlay.style.pointerEvents = 'none';
    
    avatarWrapper.style.position = 'relative';
    avatarWrapper.appendChild(overlay);
    
    avatarWrapper.addEventListener('mouseenter', function() {
      overlay.style.opacity = '1';
    });
    
    avatarWrapper.addEventListener('mouseleave', function() {
      overlay.style.opacity = '0';
    });
  }
}

// Load profile image when page loads
document.addEventListener('DOMContentLoaded', function() {
  loadProfileImage();
});

// Also load when user logs in
window.addEventListener('storage', function(e) {
  if (e.key === 'pof_token' && e.newValue) {
    // Token changed, reload profile image
    setTimeout(() => {
      loadProfileImage();
    }, 500);
  }
});

  const detailModal = document.getElementById("imageDetailModal");
const detailImage = document.getElementById("detailImage");
const closeDetail = document.getElementById("imageDetailClose");
const detailBackdrop = document.querySelector(".imageDetailBackdrop");

/* 🔥 ONLY CHANGE HERE
   profileGrid images onclick */
document.querySelectorAll(".profileGrid img").forEach(img => {
  img.onclick = function () {
    detailImage.src = this.src;        // set clicked image
    detailModal.classList.add("active");
  };
});

// CLOSE MODAL
closeDetail.onclick = () => {
  detailModal.classList.remove("active");
};

// BACKDROP CLOSE
detailBackdrop.onclick = () => {
  detailModal.classList.remove("active");
};

// ESC CLOSE (detail modal)
document.addEventListener("keydown", e => {
  if (e.key === "Escape") {
    detailModal.classList.remove("active");
  }
});
  </script>
  