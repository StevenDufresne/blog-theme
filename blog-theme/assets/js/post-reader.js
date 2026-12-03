(function () {
  const ICONS = {
    chevron: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 15 6-6 6 6"/></svg>',
    close: '<svg class="icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>',
    external: '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>'
  };

  const listTitle = document.title;
  let reader = null;
  let parts = {};
  let activeUrl = null;
  let request = null;

  /**
   * Builds the reader panel and adds it to the page.
   */
  function createReader() {
    reader = document.createElement("section");
    reader.className = "reader";
    reader.hidden = true;
    reader.dataset.expanded = "false";
    reader.setAttribute("aria-label", "Post reader");
    reader.innerHTML = `
      <div class="reader__sheet" id="reader-sheet">
        <div class="reader__scroll" tabindex="-1"></div>
      </div>
      <div class="reader__bar">
        <button type="button" class="reader__summary" aria-controls="reader-sheet" aria-expanded="false">
          <span class="reader__thumb" aria-hidden="true"></span>
          <span class="reader__text">
            <span class="reader__title"></span>
            <span class="reader__sub"></span>
          </span>
        </button>
        <div class="reader__progress" aria-hidden="true">
          <span class="reader__time"></span>
          <span class="reader__track"><span class="reader__fill"></span></span>
          <span class="reader__percent">0%</span>
        </div>
        <div class="reader__actions">
          <a class="reader__icon-button reader__permalink" aria-label="Open full page">${ICONS.external}</a>
          <button type="button" class="reader__icon-button reader__close" aria-label="Close reader">${ICONS.close}</button>
          <button type="button" class="reader__toggle" aria-controls="reader-sheet" aria-expanded="false" aria-label="Expand post">${ICONS.chevron}</button>
        </div>
      </div>`;

    document.body.append(reader);

    parts = {
      sheet: reader.querySelector(".reader__sheet"),
      scroll: reader.querySelector(".reader__scroll"),
      summary: reader.querySelector(".reader__summary"),
      thumb: reader.querySelector(".reader__thumb"),
      title: reader.querySelector(".reader__title"),
      sub: reader.querySelector(".reader__sub"),
      time: reader.querySelector(".reader__time"),
      fill: reader.querySelector(".reader__fill"),
      percent: reader.querySelector(".reader__percent"),
      permalink: reader.querySelector(".reader__permalink"),
      close: reader.querySelector(".reader__close"),
      toggle: reader.querySelector(".reader__toggle")
    };

    parts.summary.addEventListener("click", () => setExpanded(reader.dataset.expanded !== "true"));
    parts.toggle.addEventListener("click", () => setExpanded(reader.dataset.expanded !== "true"));
    parts.close.addEventListener("click", requestClose);
    parts.scroll.addEventListener("scroll", updateProgress, { passive: true });
  }

  /**
   * Expands or collapses the reader sheet.
   */
  function setExpanded(expanded) {
    reader.dataset.expanded = String(expanded);
    parts.sheet.inert = !expanded;
    parts.summary.setAttribute("aria-expanded", String(expanded));
    parts.toggle.setAttribute("aria-expanded", String(expanded));
    parts.toggle.setAttribute("aria-label", expanded ? "Collapse post" : "Expand post");

    if (expanded) {
      parts.scroll.focus({ preventScroll: true });
    }
  }

  /**
   * Fills the bar's thumbnail, title and subtitle.
   */
  function setSummary(title, sub, thumb) {
    parts.title.textContent = title || "";
    parts.sub.textContent = sub || "";
    parts.thumb.replaceChildren(...(thumb ? [thumb.cloneNode(true)] : []));
  }

  /**
   * Updates the reading progress bar from the sheet's scroll position.
   */
  function updateProgress() {
    const scroll = parts.scroll;
    const max = scroll.scrollHeight - scroll.clientHeight;
    const percent = max > 0 ? Math.round((scroll.scrollTop / max) * 100) : 100;

    parts.fill.style.width = `${percent}%`;
    parts.percent.textContent = `${percent}%`;
  }

  /**
   * Highlights the list rows that link to the given URL.
   */
  function markActive(url) {
    document.querySelectorAll(".post-row.is-active").forEach((row) => row.classList.remove("is-active"));
    document.querySelectorAll("a[data-reader-link][aria-current]").forEach((link) => link.removeAttribute("aria-current"));

    if (!url) {
      return;
    }

    document.querySelectorAll("a[data-reader-link]").forEach((link) => {
      if (link.href === url) {
        link.setAttribute("aria-current", "true");
        link.closest(".post-row")?.classList.add("is-active");
      }
    });
  }

  /**
   * Adds block stylesheets the fetched post needs that this page has not loaded.
   */
  function adoptStyles(doc) {
    doc.head.querySelectorAll('link[rel="stylesheet"][id], style[id]').forEach((node) => {
      if (node.id === "core-block-supports-inline-css") {
        const style = document.createElement("style");
        style.textContent = node.textContent;
        document.head.append(style);
        return;
      }

      if (!document.getElementById(node.id)) {
        document.head.append(document.importNode(node, true));
      }
    });
  }

  /**
   * Fetches a post page and shows its article in the reader, or navigates to it if that fails.
   */
  async function load(url) {
    request?.abort();
    request = new AbortController();

    try {
      const response = await fetch(url, { signal: request.signal, credentials: "same-origin" });

      if (!response.ok) {
        throw new Error(`Request failed with ${response.status}`);
      }

      const doc = new DOMParser().parseFromString(await response.text(), "text/html");
      const article = doc.querySelector("[data-reader-article]");

      if (!article) {
        throw new Error("No post article in response");
      }

      if (url !== activeUrl) {
        return;
      }

      adoptStyles(doc);
      article.querySelector(".back-link")?.remove();

      const meta = [...article.querySelectorAll(".post-meta span")].slice(0, 2).map((span) => span.textContent.trim());

      setSummary(
        article.querySelector(".post-title")?.textContent.trim(),
        meta.join(" · "),
        article.querySelector(".post-feature-image img") || parts.thumb.firstElementChild
      );
      parts.time.textContent = article.dataset.readingTime || "";
      parts.scroll.replaceChildren(document.importNode(article, true));
      parts.scroll.scrollTop = 0;
      document.title = doc.title;
      updateProgress();
    } catch (error) {
      if (error.name !== "AbortError") {
        window.location.assign(url);
      }
    }
  }

  /**
   * Opens a post in the reader and records it in browser history.
   */
  function open(url, link, fromHistory) {
    if (!reader) {
      createReader();
    }

    if (url === activeUrl && !reader.hidden) {
      setExpanded(true);
      return;
    }

    activeUrl = url;
    link = link || document.querySelector(`a[data-reader-link][href="${CSS.escape(url)}"]`);

    const thumb = link?.closest(".post-row, .hero-art__item")?.querySelector("img, .post-thumb-fallback");
    const title = link ? link.textContent.trim() || link.getAttribute("aria-label") : "";
    const loading = document.createElement("p");

    loading.className = "reader__loading";
    loading.textContent = "Loading…";
    setSummary(title, "Loading…", thumb);
    parts.scroll.replaceChildren(loading);
    parts.permalink.href = url;
    parts.time.textContent = "";
    updateProgress();
    markActive(url);

    reader.hidden = false;
    setExpanded(true);

    if (!fromHistory) {
      const state = { reader: url };

      if (history.state?.reader) {
        history.replaceState(state, "", url);
      } else {
        history.pushState(state, "", url);
      }
    }

    load(url);
  }

  /**
   * Hides the reader and restores the list page's title.
   */
  function close() {
    if (!reader || reader.hidden) {
      return;
    }

    request?.abort();
    activeUrl = null;
    reader.hidden = true;
    document.title = listTitle;
    markActive(null);
  }

  /**
   * Closes the reader, stepping back in history when the reader added an entry.
   */
  function requestClose() {
    if (history.state?.reader) {
      history.back();
    } else {
      close();
    }
  }

  document.addEventListener("click", (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
      return;
    }

    const link = event.target.closest("a[data-reader-link]");

    if (!link || link.origin !== window.location.origin) {
      return;
    }

    event.preventDefault();
    open(link.href, link, false);
  });

  document.addEventListener("click", (event) => {
    if (!reader || reader.hidden || reader.dataset.expanded !== "true") {
      return;
    }

    if (reader.contains(event.target) || event.target.closest("a[data-reader-link]")) {
      return;
    }

    requestClose();
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && reader && !reader.hidden && reader.dataset.expanded === "true") {
      setExpanded(false);
      parts.toggle.focus();
    }
  });

  window.addEventListener("popstate", (event) => {
    if (event.state?.reader) {
      open(event.state.reader, null, true);
    } else {
      close();
    }
  });
})();
