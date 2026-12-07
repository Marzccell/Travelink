"use strict";

const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
const revealItems = "[data-reveal], .home-section .card, .guide-items > div, .stats > .stat";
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

  async function showIsland(address, scroll) {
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
      const selected = nextExplorer?.querySelector("[data-selected-island]")?.dataset.selectedIsland;
      if (!selected) throw new Error("Daftar provinsi tidak tersedia.");

      controls.forEach(control => {
        if (control.dataset.islandLink === selected) control.setAttribute("aria-current", "true");
        else control.removeAttribute("aria-current");
      });
      explorer.querySelectorAll(revealItems).forEach(element => reveal?.unobserve(element));
      explorer.replaceWith(nextExplorer);
      observeEntrances(nextExplorer);
      renderedQuery = address.search;

      if (scroll) {
        if (address.href !== window.location.href) history.pushState(null, "", address);
        nextExplorer.focus({ preventScroll: true });
        nextExplorer.scrollIntoView({ behavior: motion.matches ? "instant" : "smooth", block: "start" });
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
    const link = event.target.closest("[data-island-link]");
    if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
    event.preventDefault();
    showIsland(new URL(link.getAttribute("href"), window.location.href), true);
  });

  window.addEventListener("popstate", () => {
    if (window.location.search !== renderedQuery) showIsland(new URL(window.location.href), false);
  });
}
