"use strict";

const motion = window.matchMedia("(prefers-reduced-motion: reduce)");

const hero = document.querySelector(".hero");
if (hero && !motion.matches) {
  hero.classList.add("hero-intro");

  // Start the entrance once the document has loaded and had a chance to paint.
  const playIntro = () => {
    requestAnimationFrame(() => {
      requestAnimationFrame(() => hero.classList.add("hero-intro-ready"));
    });
  };
  if (document.readyState === "complete") playIntro();
  else window.addEventListener("pageshow", playIntro, { once: true });
}

const checkout = document.querySelector("#checkout-form");
if (checkout) {
  const discount = checkout.querySelector("#discount");
  const discountRow = checkout.querySelector("#checkout-discount");
  const total = checkout.querySelector("#checkout-total");

  function updatePrice() {
    const { discount: amount, discountLabel, total: price } = discount.selectedOptions[0].dataset;
    discountRow.hidden = !amount;
    discountRow.querySelector("dt").textContent = discountLabel;
    discountRow.querySelector("dd").textContent = amount;
    total.textContent = price;
  }

  discount.addEventListener("change", updatePrice);
  window.addEventListener("pageshow", updatePrice);
  updatePrice();
  checkout.querySelector('button[value="update"]').hidden = true;
}

const revealItems = "[data-reveal], .guide-items > div, .stats > .stat";
const reveal = "IntersectionObserver" in window && "animate" in Element.prototype
  ? new IntersectionObserver(entries => {
      const visible = entries.filter(entry => entry.isIntersecting);
      visible.forEach(({ target }, index) => {
        reveal.unobserve(target);
        if (motion.matches) return;
        const order = Number(target.style.getPropertyValue("--motion-order")) || index;
        target.animate(
          [{ opacity: .15, transform: "translateY(14px)" }, { opacity: 1, transform: "translateY(0)" }],
          { duration: 420, delay: Math.min(order, 5) * 44, easing: "cubic-bezier(.2,.75,.24,1)", fill: "backwards" }
        );
      });
    }, { threshold: .12 })
  : null;

function observeEntrances(container) {
  if (reveal && !motion.matches) {
    container.querySelectorAll(revealItems).forEach(element => reveal.observe(element));
  }
}

observeEntrances(document);

const destinations = document.querySelector("[data-destinations]");
if (destinations && "fetch" in window && "AbortController" in window) {
  let pending = null;
  let renderedQuery = window.location.search;
  const controls = [...destinations.querySelectorAll("[data-island-link]")];
  const map = destinations.querySelector(".atlas-map");
  const world = map.querySelector(".atlas-world");
  const mapIslands = [...world.querySelectorAll(".atlas-island")];

  function focusIsland(island) {
    controls.forEach(control => {
      if (control.dataset.islandLink === island) control.setAttribute("aria-current", "true");
      else control.removeAttribute("aria-current");
    });

    const selected = mapIslands.find(link => link.dataset.islandLink === island);
    map.classList.toggle("atlas-zoomed", Boolean(selected));
    mapIslands.forEach(link => {
      if (selected && link !== selected) {
        link.setAttribute("tabindex", "-1");
        link.setAttribute("aria-hidden", "true");
      } else {
        link.removeAttribute("tabindex");
        link.removeAttribute("aria-hidden");
      }
    });

    let camera = "";
    if (selected) {
      const bounds = selected.querySelector(".atlas-land").getBBox();
      const { width, height } = map.viewBox.baseVal;
      if (bounds.width && bounds.height) {
        const scale = Math.min(3.65, width * .82 / bounds.width, height * .82 / bounds.height);
        const x = width / 2 - (bounds.x + bounds.width / 2) * scale;
        const y = height / 2 - (bounds.y + bounds.height / 2) * scale;
        camera = `translate(${x}px, ${y}px) scale(${scale})`;
      }
    }
    world.style.transform = camera;
  }

  focusIsland(destinations.querySelector("#jelajah-pulau").dataset.selectedIsland);
  world.getBoundingClientRect();
  world.classList.add("atlas-world-ready");

  async function showDestination(address, navigate) {
    pending?.abort();
    const request = new AbortController();
    pending = request;
    const explorer = destinations.querySelector("#jelajah-pulau");
    explorer.setAttribute("aria-busy", "true");
    try {
      const response = await fetch(address, { signal: request.signal });
      if (!response.ok) throw new Error("Halaman destinasi tidak tersedia.");
      const markup = new DOMParser().parseFromString(await response.text(), "text/html");
      if (request.signal.aborted) return;
      const nextExplorer = markup.querySelector("#jelajah-pulau");
      const nextBar = markup.querySelector("[data-destination-bar]");
      const selected = nextExplorer?.dataset.selectedIsland;
      if (selected === undefined || !nextBar) throw new Error("Halaman destinasi tidak tersedia.");

      focusIsland(selected);
      explorer.querySelectorAll(revealItems).forEach(element => reveal?.unobserve(element));
      explorer.replaceWith(nextExplorer);
      destinations.querySelector("[data-destination-bar]").replaceWith(nextBar);
      observeEntrances(nextExplorer);
      renderedQuery = address.search;

      if (navigate) {
        if (address.href !== window.location.href) history.pushState(null, "", address);
        if (!motion.matches && world.getAnimations) {
          await Promise.allSettled(world.getAnimations().map(animation => animation.finished));
        }
        if (request.signal.aborted) return;
        const target = selected ? nextExplorer : destinations.querySelector("#atlas-title");
        target.focus({ preventScroll: true });
        (selected ? nextExplorer : destinations).scrollIntoView({ behavior: motion.matches ? "instant" : "smooth", block: "start" });
      }
    } catch {
      if (!request.signal.aborted) window.location.assign(address);
    } finally {
      if (pending === request) {
        pending = null;
        explorer.removeAttribute("aria-busy");
      }
    }
  }

  destinations.addEventListener("click", event => {
    const link = event.target.closest("[data-destination-link]");
    if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
    event.preventDefault();
    showDestination(new URL(link.getAttribute("href"), window.location.href), true);
  });

  window.addEventListener("popstate", () => {
    pending?.abort();
    if (window.location.search !== renderedQuery) showDestination(new URL(window.location.href), false);
  });
}
