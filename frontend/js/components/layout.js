// The header and the footer of every page.
//
// The pages are static HTML files, so the menu is built here, in the browser:
//   1. at once, the menu for a guest (the page doesn't jump);
//   2. when the server tells who is logged in (GET /api/me), the menu is built again:
//      users get "My profile", admins also get "Admin", the buttons show the user's name.
//
// A page chooses the active menu item with <body data-nav="adventures">.
// The page needs: <header class="site-header" id="site-header"></header> and
// <footer class="site-footer" id="site-footer"></footer>.

const MOBILE_MENU_BREAKPOINT = 900; // same as in css/layout.css

function menuLinksFor(user) {
  const links = [
    { key: "home", label: "Home", href: "index.html" },
    { key: "adventures", label: "Adventures", href: "pages/adventures.html" },
    { key: "recommend", label: "Find my trip", href: "pages/recommend.html" },
    { key: "about", label: "About", href: "pages/about.html" }
  ];
  if (user) links.push({ key: "profile", label: "My profile", href: "profile.html" });
  if (user?.role === "admin") links.push({ key: "admin", label: "Admin", href: "admin.html" });
  return links;
}

function headerHtml(user) {
  const active = document.body.dataset.nav ?? "";
  const items = menuLinksFor(user).map((link) => {
    const current = link.key === active ? ' class="active" aria-current="page"' : "";
    return `<li><a href="${ROOT}${link.href}"${current}>${escapeHtml(link.label)}</a></li>`;
  });

  const actions = user
    ? `<a class="nav-user" href="${ROOT}profile.html">
         ${avatarHtml(user)}
         <span data-user-name>${escapeHtml(user.firstName)}</span>
       </a>
       <button type="button" class="btn btn-ghost btn-sm" data-logout>Log out</button>`
    : `<a class="btn btn-ghost btn-sm" href="${ROOT}login.html">Log in</a>
       <a class="btn btn-primary btn-sm" href="${ROOT}register.html">Sign up</a>`;

  return `
    <div class="container header-inner">
      <a href="${ROOT}index.html" class="logo"><img src="${ROOT}images/brand/logo.svg" alt="" width="34" height="34">Tropa</a>
      <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav">
        <span></span><span></span><span></span>
      </button>
      <nav class="main-nav" id="main-nav" aria-label="Main">
        <ul>${items.join("")}</ul>
        <div class="nav-actions">${actions}</div>
      </nav>
    </div>`;
}

function footerHtml() {
  return `
    <div class="container footer-grid">
      <div class="footer-about">
        <a href="${ROOT}index.html" class="logo"><img src="${ROOT}images/brand/logo.svg" alt="" width="34" height="34">Tropa</a>
        <p>Trips and outdoor activities around Kazakhstan, matched to how you like to travel.</p>
      </div>
      <nav aria-label="Explore">
        <h2 class="footer-title">Explore</h2>
        <ul>
          <li><a href="${ROOT}pages/adventures.html">All adventures</a></li>
          <li><a href="${ROOT}pages/recommend.html">Find my trip</a></li>
          <li><a href="${ROOT}profile.html">My bookings</a></li>
        </ul>
      </nav>
      <nav aria-label="Company">
        <h2 class="footer-title">Tropa</h2>
        <ul>
          <li><a href="${ROOT}pages/about.html">About</a></li>
          <li><a href="${ROOT}pages/contact.html">Contact</a></li>
          <li><a href="${ROOT}pages/legal.html#privacy">Privacy</a></li>
          <li><a href="${ROOT}pages/legal.html#terms">Terms</a></li>
        </ul>
      </nav>
      <div>
        <h2 class="footer-title">Follow us</h2>
        <ul>
          <li><a href="https://www.instagram.com/" target="_blank" rel="noopener">Instagram</a></li>
          <li><a href="https://www.facebook.com/" target="_blank" rel="noopener">Facebook</a></li>
          <li><a href="https://t.me/" target="_blank" rel="noopener">Telegram</a></li>
        </ul>
      </div>
    </div>
    <div class="container footer-bottom">
      <span>&copy; ${new Date().getFullYear()} Tropa. Web Programming course project.</span>
      <span>Photos from <a href="https://unsplash.com/" target="_blank" rel="noopener">Unsplash</a></span>
    </div>`;
}

function renderHeader(user) {
  document.getElementById("site-header").innerHTML = headerHtml(user);
}

/* ---------- burger menu and "Log out": one listener for the whole page, so they survive re-rendering ---------- */

function setMenuOpen(isOpen) {
  const toggle = document.querySelector(".nav-toggle");
  const menu = document.querySelector(".main-nav");
  if (!toggle || !menu) return;
  menu.classList.toggle("open", isOpen);
  toggle.setAttribute("aria-expanded", String(isOpen));
  toggle.setAttribute("aria-label", isOpen ? "Close menu" : "Open menu");
}

document.addEventListener("click", (event) => {
  if (event.target.closest(".nav-toggle")) {
    setMenuOpen(!document.querySelector(".main-nav").classList.contains("open"));
  } else if (event.target.closest("[data-logout]")) {
    logOut();
  }
});

// close the menu with Escape, and when the window becomes wide again
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") setMenuOpen(false);
});
window.addEventListener("resize", () => {
  if (window.innerWidth > MOBILE_MENU_BREAKPOINT) setMenuOpen(false);
});

/* ---------- start ---------- */

renderHeader(null);
document.getElementById("site-footer").innerHTML = footerHtml();
getCurrentUser().then((user) => {
  if (user) renderHeader(user);
});
