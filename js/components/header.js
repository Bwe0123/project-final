// Header of every page: the mobile (burger) menu and the "Log out" buttons.
// The links for guests / users / admins are already chosen by PHP
// (app/Views/layout/header.php), so nothing has to be hidden here.

const MOBILE_MENU_BREAKPOINT = 900; // same as in css/layout.css

function setUpMobileMenu() {
  const toggle = document.querySelector(".nav-toggle");
  const menu = document.querySelector(".main-nav");

  function setMenuOpen(isOpen) {
    menu.classList.toggle("open", isOpen);
    toggle.setAttribute("aria-expanded", String(isOpen));
    toggle.setAttribute("aria-label", isOpen ? "Close menu" : "Open menu");
  }

  toggle.addEventListener("click", () => setMenuOpen(!menu.classList.contains("open")));

  // close the menu with Escape, and when the window becomes wide again
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") setMenuOpen(false);
  });
  window.addEventListener("resize", () => {
    if (window.innerWidth > MOBILE_MENU_BREAKPOINT) setMenuOpen(false);
  });
}

function setUpLogoutButtons() {
  document.querySelectorAll("[data-logout]").forEach((button) => {
    button.addEventListener("click", logOut);
  });
}

setUpMobileMenu();
setUpLogoutButtons();
