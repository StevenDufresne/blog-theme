(function () {
  const menu = document.querySelector(".profile-menu");
  const avatar = menu && menu.querySelector(".profile-menu__avatar[data-images]");
  const urls = avatar ? JSON.parse(avatar.dataset.images) : [];

  if (urls.length < 2) {
    return;
  }

  const images = [avatar.querySelector("img")];
  let current = 0;

  avatar.style.setProperty("--count", urls.length);

  /**
   * Returns the image element for a profile picture, creating it on first use.
   */
  function getImage(index) {
    if (!images[index]) {
      const img = new Image();
      img.alt = "";
      img.src = urls[index];
      avatar.append(img);
      images[index] = img;
    }

    return images[index];
  }

  /**
   * Places every created image in a horizontal row centered on the current one.
   */
  function layout() {
    images.forEach((img, index) => {
      if (!img) {
        return;
      }

      const position = (index - current + urls.length) % urls.length;
      const slot = position <= (urls.length - 1) / 2 ? position : position - urls.length;
      img.style.setProperty("--slot", slot);
      img.classList.toggle("is-current", index === current);
    });
  }

  /**
   * Creates every profile image so the row can fan out.
   */
  function showAll() {
    urls.forEach((url, index) => getImage(index));
    layout();
  }

  /**
   * Loads the next profile image and fades it in over the current one.
   */
  function showNext() {
    if (document.hidden || menu.classList.contains("is-open")) {
      return;
    }

    const next = (current + 1) % urls.length;

    getImage(next).decode().then(() => {
      current = next;
      layout();
    }, () => {});
  }

  menu.addEventListener("pointerenter", showAll);
  menu.addEventListener("focusin", showAll);
  setInterval(showNext, 10000);
})();
