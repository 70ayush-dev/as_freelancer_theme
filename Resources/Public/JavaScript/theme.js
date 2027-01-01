/* AS Freelancer Theme JS - no CDN, progressive enhancement.
   Local GSAP + ScrollTrigger + Lenis are loaded before this file.
   Everything degrades gracefully without JS (FAQ uses native details). */
(function () {
  "use strict";
  var root = document.documentElement;

  /* Dark mode: saved choice > Site Setting default (meta) > system */
  var saved = null;
  try { saved = localStorage.getItem("asft-theme"); } catch (e) {}
  var metaDefault = document.querySelector('meta[name="asft-theme-default"]');
  if (saved) {
    root.setAttribute("data-theme", saved);
  } else if (metaDefault && metaDefault.getAttribute("content") === "dark") {
    root.setAttribute("data-theme", "dark");
  } else if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
    root.setAttribute("data-theme", "dark");
  }
  var toggle = document.querySelector("[data-theme-toggle]");
  function syncToggle() {
    if (!toggle) { return; }
    var dark = root.getAttribute("data-theme") === "dark";
    toggle.setAttribute("aria-pressed", dark ? "true" : "false");
    toggle.textContent = dark ? "☀" : "☾";
  }
  syncToggle();
  if (toggle) {
    toggle.addEventListener("click", function () {
      var dark = root.getAttribute("data-theme") !== "dark";
      root.setAttribute("data-theme", dark ? "dark" : "light");
      try { localStorage.setItem("asft-theme", dark ? "dark" : "light"); } catch (e) {}
      syncToggle();
    });
  }

  /* Mobile menu */
  var menuBtn = document.querySelector("[data-menu-toggle]");
  var nav = document.querySelector("[data-main-nav]");
  if (menuBtn && nav) {
    menuBtn.addEventListener("click", function () {
      var open = nav.classList.toggle("open");
      menuBtn.setAttribute("aria-expanded", open ? "true" : "false");
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && nav.classList.contains("open")) {
        nav.classList.remove("open");
        menuBtn.setAttribute("aria-expanded", "false");
        menuBtn.focus();
      }
    });
  }

  /* Project filter */
  document.querySelectorAll("[data-filter]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var cat = btn.getAttribute("data-filter");
      document.querySelectorAll("[data-filter]").forEach(function (x) {
        x.setAttribute("aria-pressed", x === btn ? "true" : "false");
      });
      document.querySelectorAll("[data-cat]").forEach(function (card) {
        card.hidden = cat !== "all" && card.getAttribute("data-cat") !== cat;
      });
    });
  });

  /* Testimonial slider */
  document.querySelectorAll("[data-testimonials]").forEach(function (box) {
    var slides = box.querySelectorAll("[data-slide]");
    if (slides.length < 2) { return; }
    var index = 0;
    function show(next) {
      slides[index].hidden = true;
      index = (next + slides.length) % slides.length;
      slides[index].hidden = false;
    }
    var prev = box.querySelector("[data-testi-prev]");
    var nextBtn = box.querySelector("[data-testi-next]");
    if (prev) { prev.addEventListener("click", function () { show(index - 1); }); }
    if (nextBtn) { nextBtn.addEventListener("click", function () { show(index + 1); }); }
  });

  /* Animations (GSAP/Lenis local files), off via Site Setting or reduced motion */
  var animationsOff = document.querySelector('meta[name="asft-animations"]');
  var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  if (reduce || animationsOff) { return; }

  if (window.Lenis) {
    var lenis = new window.Lenis({ duration: 1.1 });
    var raf = function (t) { lenis.raf(t); requestAnimationFrame(raf); };
    requestAnimationFrame(raf);
  }
  if (window.gsap) {
    if (window.ScrollTrigger) { gsap.registerPlugin(window.ScrollTrigger); }
    gsap.utils.toArray(".reveal").forEach(function (el) {
      gsap.from(el, {
        y: 28, opacity: 0, duration: 0.7, ease: "power2.out",
        scrollTrigger: window.ScrollTrigger ? { trigger: el, start: "top 88%" } : undefined
      });
    });
    /* Counters keep their suffix (e.g. "120+", "98%") */
    document.querySelectorAll("[data-count]").forEach(function (el) {
      var raw = el.getAttribute("data-count") || "";
      var match = raw.match(/^([\d.,]+)(.*)$/);
      if (!match) { return; }
      var end = parseFloat(match[1].replace(",", ""));
      var suffix = match[2] || "";
      var obj = { v: 0 };
      gsap.to(obj, {
        v: end, duration: 1.4, ease: "power1.out",
        scrollTrigger: window.ScrollTrigger ? { trigger: el, start: "top 92%" } : undefined,
        onUpdate: function () { el.textContent = Math.round(obj.v) + suffix; }
      });
    });
  }
})();
