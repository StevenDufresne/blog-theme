(function () {
  const menu = document.querySelector(".profile-menu");
  const toggle = menu && menu.querySelector(".profile-menu__toggle");

  if (!toggle) {
    return;
  }

  /**
   * Opens or closes the profile menu.
   */
  function setOpen(open) {
    menu.classList.toggle("is-open", open);
    toggle.setAttribute("aria-expanded", String(open));
  }

  toggle.addEventListener("click", (event) => {
    setOpen(event.pointerType === "mouse" || !menu.classList.contains("is-open"));
  });

  menu.addEventListener("pointerenter", (event) => {
    if (event.pointerType === "mouse") {
      setOpen(true);
    }
  });

  menu.addEventListener("pointerleave", (event) => {
    if (event.pointerType === "mouse") {
      setOpen(false);
    }
  });

  menu.addEventListener("focusout", (event) => {
    if (!menu.contains(event.relatedTarget)) {
      setOpen(false);
    }
  });

  document.addEventListener("click", (event) => {
    if (!menu.contains(event.target)) {
      setOpen(false);
    }
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && menu.classList.contains("is-open")) {
      setOpen(false);
      toggle.focus();
    }
  });
})();
