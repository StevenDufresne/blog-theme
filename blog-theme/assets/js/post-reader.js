(function () {
  const ICONS = {
    close: '<svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>',
    external: '<svg class="icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>'
  };

  const listTitle = document.title;
  let reader = null;
  let parts = {};
  let activeUrl = null;
  let returnFocus = null;
  let request = null;

  /**
   * Builds the reader window and adds it to the page.
   */
  function createReader() {
    reader = document.createElement("section");
    reader.className = "reader";
    reader.hidden = true;
    reader.setAttribute("aria-label", "Post reader");
    reader.innerHTML = `
      <div class="reader__scroll" tabindex="-1"></div>
      <div class="reader__controls">
        <button type="button" class="reader__control reader__close" aria-label="Close reader">${ICONS.close}</button>
        <a class="reader__control reader__permalink" aria-label="Open full page">${ICONS.external}</a>
        <div class="reader__progress" role="progressbar" aria-label="Reading progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
          <svg viewBox="0 0 36 36" width="36" height="36" aria-hidden="true" focusable="false">
            <circle class="reader__progress-track" cx="18" cy="18" r="11"/>
            <circle class="reader__progress-fill" cx="18" cy="18" r="11" pathLength="100"/>
          </svg>
        </div>
      </div>`;

    document.body.append(reader);

    parts = {
      scroll: reader.querySelector(".reader__scroll"),
      permalink: reader.querySelector(".reader__permalink"),
      close: reader.querySelector(".reader__close"),
      progress: reader.querySelector(".reader__progress"),
      progressFill: reader.querySelector(".reader__progress-fill")
    };

    parts.close.addEventListener("click", requestClose);
    parts.scroll.addEventListener("scroll", updateProgress, { passive: true });
  }

  /**
   * Updates the progress ring from how far the post has been scrolled.
   */
  function updateProgress() {
    const scroll = parts.scroll;
    const max = scroll.scrollHeight - scroll.clientHeight;
    const percent = max > 0 ? Math.round((scroll.scrollTop / max) * 100) : 0;

    parts.progressFill.style.strokeDashoffset = String(100 - percent);
    parts.progress.setAttribute("aria-valuenow", String(percent));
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
      return;
    }

    if (reader.hidden) {
      returnFocus = link || document.activeElement;
    }

    activeUrl = url;

    const loading = document.createElement("p");
    loading.className = "reader__loading";
    loading.textContent = "Loading…";
    parts.scroll.replaceChildren(loading);
    parts.permalink.href = url;
    updateProgress();
    markActive(url);

    reader.hidden = false;
    parts.scroll.focus({ preventScroll: true });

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
   * Hides the reader, restores the list page's title and returns focus to where it was.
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
    returnFocus?.focus({ preventScroll: true });
    returnFocus = null;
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
    if (!reader || reader.hidden) {
      return;
    }

    if (reader.contains(event.target) || event.target.closest("a[data-reader-link]")) {
      return;
    }

    requestClose();
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && reader && !reader.hidden) {
      requestClose();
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
