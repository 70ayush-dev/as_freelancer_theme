(function () {
  "use strict";

  var html = document.documentElement;
  var app = document.querySelector(".asft-app");
  var defaultTheme = app ? app.getAttribute("data-default-theme") : "light";
  var themeBtn = document.querySelector("[data-theme-toggle]");

  function applyTheme(mode) {
    html.setAttribute("data-theme", mode);
    if (themeBtn) {
      themeBtn.setAttribute("aria-pressed", mode === "dark" ? "true" : "false");
      themeBtn.textContent = mode === "dark" ? "\u2600" : "\u263E";
    }
  }

  var savedTheme = null;
  try { savedTheme = localStorage.getItem("asft-theme"); } catch (e) {}
  if (savedTheme === "dark" || savedTheme === "light") {
    applyTheme(savedTheme);
  } else if (defaultTheme === "dark") {
    applyTheme("dark");
  } else if (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) {
    applyTheme("light");
  } else {
    applyTheme("light");
  }

  if (themeBtn) {
    themeBtn.addEventListener("click", function () {
      var next = html.getAttribute("data-theme") === "dark" ? "light" : "dark";
      applyTheme(next);
      try { localStorage.setItem("asft-theme", next); } catch (e) {}
    });
  }

  /* Mobile burger navigation */
  var burger = document.querySelector("[data-menu-toggle]");
  var nav = document.querySelector("[data-main-nav]");
  if (burger && nav) {
    burger.addEventListener("click", function () {
      var open = nav.classList.toggle("open");
      burger.setAttribute("aria-expanded", open ? "true" : "false");
    });
    nav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        nav.classList.remove("open");
        burger.setAttribute("aria-expanded", "false");
      });
    });
  }

  /* Portfolio category filters */
  document.querySelectorAll("[data-projects]").forEach(function (wrap) {
    var buttons = wrap.querySelectorAll("[data-filter]");
    var cards = wrap.querySelectorAll("[data-cat]");
    buttons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var f = btn.getAttribute("data-filter");
        buttons.forEach(function (b) {
          b.classList.remove("on");
          b.setAttribute("aria-pressed", "false");
        });
        btn.classList.add("on");
        btn.setAttribute("aria-pressed", "true");
        cards.forEach(function (card) {
          var show = f === "all" || card.getAttribute("data-cat") === f;
          card.style.display = show ? "" : "none";
        });
      });
    });
  });

  /* Testimonial slider */
  document.querySelectorAll("[data-testimonials]").forEach(function (box) {
    var quotes = box.querySelectorAll("blockquote[data-slide]");
    var authors = box.querySelectorAll("[data-testi-author][data-slide]");
    if (quotes.length < 2) { return; }
    var index = 0;
    function show(next) {
      quotes[index].hidden = true;
      if (authors[index]) { authors[index].hidden = true; }
      index = (next + quotes.length) % quotes.length;
      quotes[index].hidden = false;
      if (authors[index]) { authors[index].hidden = false; }
    }
    var prev = box.querySelector("[data-testi-prev]");
    var nextBtn = box.querySelector("[data-testi-next]");
    if (prev) { prev.addEventListener("click", function () { show(index - 1); }); }
    if (nextBtn) { nextBtn.addEventListener("click", function () { show(index + 1); }); }
  });

  /* Tabs containers */
  document.querySelectorAll("[data-tabs]").forEach(function (root) {
    var panels = root.querySelectorAll("[data-tab-panel]");
    if (panels.length < 2) { return; }
    var bar = document.createElement("div");
    bar.className = "asft-tab-bar";
    bar.setAttribute("role", "tablist");
    panels.forEach(function (panel, idx) {
      var id = String(panel.getAttribute("data-tab-panel") || idx + 1);
      var label = panel.querySelector("h2,h3,.eyebrow");
      var title = label ? label.textContent.trim() : "Tab " + id;
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "asft-tab-btn" + (idx === 0 ? " on" : "");
      btn.setAttribute("role", "tab");
      btn.setAttribute("aria-selected", idx === 0 ? "true" : "false");
      btn.setAttribute("data-tab-target", id);
      btn.textContent = title;
      if (idx > 0) { panel.hidden = true; } else { panel.hidden = false; }
      bar.appendChild(btn);
    });
    root.insertBefore(bar, root.firstChild);
    function activateTab(target) {
      bar.querySelectorAll(".asft-tab-btn").forEach(function (b) {
        var on = b.getAttribute("data-tab-target") === target;
        b.classList.toggle("on", on);
        b.setAttribute("aria-selected", on ? "true" : "false");
        b.tabIndex = on ? 0 : -1;
      });
      panels.forEach(function (panel) {
        var on = panel.getAttribute("data-tab-panel") === target;
        panel.hidden = !on;
      });
    }
    bar.addEventListener("click", function (ev) {
      var t = ev.target;
      if (!t || !t.getAttribute || !t.getAttribute("data-tab-target")) { return; }
      activateTab(t.getAttribute("data-tab-target"));
    });
    bar.addEventListener("keydown", function (ev) {
      var tabs = [...bar.querySelectorAll(".asft-tab-btn")];
      var idx = tabs.indexOf(document.activeElement);
      if (idx < 0) { return; }
      var next = idx;
      if (ev.key === "ArrowRight") { next = (idx + 1) % tabs.length; }
      else if (ev.key === "ArrowLeft") { next = (idx - 1 + tabs.length) % tabs.length; }
      else if (ev.key === "Home") { next = 0; }
      else if (ev.key === "End") { next = tabs.length - 1; }
      else { return; }
      ev.preventDefault();
      tabs[next].focus();
      activateTab(tabs[next].getAttribute("data-tab-target"));
    });
  });

  /* FAQ smooth accordion */
  document.querySelectorAll("[data-faq]").forEach(function (faq) {
    var btns = faq.querySelectorAll("button.q");
    function toggle(btn) {
      var a = btn.nextElementSibling;
      var open = a && a.style.maxHeight && a.style.maxHeight !== "0px";
      faq.querySelectorAll(".a").forEach(function (x) { x.style.maxHeight = "0px"; });
      btns.forEach(function (x) {
        x.setAttribute("aria-expanded", "false");
        var sp = x.querySelector(".faq-plus");
        if (sp) { sp.textContent = "+"; }
      });
      if (!open && a) {
        a.style.maxHeight = a.scrollHeight + "px";
        btn.setAttribute("aria-expanded", "true");
        var sp2 = btn.querySelector(".faq-plus");
        if (sp2) { sp2.textContent = "\u2212"; }
      }
    }
    btns.forEach(function (b, i) {
      b.addEventListener("click", function () { toggle(b); });
      b.addEventListener("keydown", function (ev) {
        if (ev.key === "Enter" || ev.key === " ") {
          ev.preventDefault();
          toggle(b);
          return;
        }
        if (ev.key === "ArrowDown") {
          ev.preventDefault();
          btns[Math.min(i + 1, btns.length - 1)].focus();
        } else if (ev.key === "ArrowUp") {
          ev.preventDefault();
          btns[Math.max(i - 1, 0)].focus();
        }
      });
    });
  });

  /* Rotating hero word */
  var rot = document.getElementById("rot");
  if (rot) {
    var words = [];
    try { words = JSON.parse(rot.getAttribute("data-words") || "[]"); } catch (e) {}
    if (words.length > 1) {
      var ri = 0;
      setInterval(function () {
        if (document.hidden) { return; }
        ri = (ri + 1) % words.length;
        if (window.gsap && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
          window.gsap.to(rot, {
            y: -16, opacity: 0, duration: 0.3,
            onComplete: function () {
              rot.textContent = words[ri];
              window.gsap.fromTo(rot, { y: 18, opacity: 0 }, { y: 0, opacity: 1, duration: 0.45 });
            }
          });
        } else {
          rot.textContent = words[ri];
        }
      }, 2600);
    }
  }

  /* Animations & pointer effects (respect reduced motion + Site Setting) */
  var animationsOff = document.querySelector('meta[name="asft-animations"]');
  var reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var lenis = null;
  if (reduced || animationsOff) { return; }

  /* Custom cursor ring */
  var cursor = document.getElementById("cursor");
  if (cursor && window.matchMedia("(pointer: fine)").matches) {
    document.addEventListener("mousemove", function (e) {
      cursor.style.opacity = "1";
      cursor.style.left = e.clientX + "px";
      cursor.style.top = e.clientY + "px";
    });
    document.addEventListener("mouseleave", function () { cursor.style.opacity = "0"; });
  }

  /* Spotlight hover on cards */
  document.querySelectorAll(".spot").forEach(function (card) {
    card.addEventListener("mousemove", function (e) {
      var r = card.getBoundingClientRect();
      card.style.setProperty("--mx", (e.clientX - r.left) + "px");
      card.style.setProperty("--my", (e.clientY - r.top) + "px");
    });
  });

  /* Magnetic buttons */
  document.querySelectorAll(".magnetic").forEach(function (el) {
    el.addEventListener("mousemove", function (e) {
      var r = el.getBoundingClientRect();
      var x = (e.clientX - r.left - r.width / 2) * 0.22;
      var y = (e.clientY - r.top - r.height / 2) * 0.22;
      el.style.transform = "translate(" + x + "px," + y + "px)";
    });
    el.addEventListener("mouseleave", function () { el.style.transform = ""; });
  });

  /* 3D tilt on project cards */
  document.querySelectorAll(".tilt").forEach(function (card) {
    card.addEventListener("mousemove", function (e) {
      var r = card.getBoundingClientRect();
      var rx = ((e.clientY - r.top) / r.height - 0.5) * -6;
      var ry = ((e.clientX - r.left) / r.width - 0.5) * 6;
      card.style.transform = "perspective(800px) rotateX(" + rx + "deg) rotateY(" + ry + "deg)";
    });
    card.addEventListener("mouseleave", function () { card.style.transform = ""; });
  });

  /* Split-character hero headline */
  document.querySelectorAll(".split").forEach(function (el) {
    var text = (el.textContent || "").trim();
    el.textContent = "";
    var words = text.split(/\s+/);
    words.forEach(function (w, idx) {
      var wordSpan = document.createElement("span");
      wordSpan.className = "word";
      Array.from(w).forEach(function (c) {
        var charSpan = document.createElement("span");
        charSpan.className = "char";
        charSpan.textContent = c;
        wordSpan.appendChild(charSpan);
      });
      el.appendChild(wordSpan);
      if (idx < words.length - 1) {
        el.appendChild(document.createTextNode(" "));
      }
    });
  });

  if (window.gsap) {
    try {
      if (window.ScrollTrigger) { window.gsap.registerPlugin(window.ScrollTrigger); }
      if (document.querySelector("h1 .char")) {
        window.gsap.from("h1 .char", { y: 70, opacity: 0, rotate: 6, duration: 0.9, stagger: 0.028, ease: "back.out(1.6)" });
      }
      if (document.querySelector(".profile-card")) {
        window.gsap.from(".profile-card", { y: 44, opacity: 0, duration: 1, delay: 0.25, ease: "power3.out" });
      }
      if (document.querySelector(".reveal")) {
        if (window.ScrollTrigger) {
          document.querySelectorAll(".reveal").forEach(function (el) {
            window.gsap.fromTo(el,
              { y: 36, opacity: 0 },
              {
                y: 0, opacity: 1, duration: 0.8, ease: "power3.out", overwrite: true, clearProps: "transform,opacity",
                scrollTrigger: { trigger: el, start: "top 92%", once: true }
              }
            );
          });
        } else {
          window.gsap.fromTo(".reveal",
            { y: 36, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.8, stagger: 0.05, ease: "power3.out", overwrite: true, clearProps: "transform,opacity" }
          );
        }
      }
      initCountUpAnimations(true);
    } catch (e) {
      initCountUpAnimations(false);
    }
  } else {
    initCountUpAnimations(false);
  }

  function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  }

  function finalizeCount(el, value) {
    el.textContent = String(Math.round(value));
    el.setAttribute("data-count-done", "1");
  }

  function animateCountPlain(el, to) {
    if (el.getAttribute("data-count-done") === "1") {
      return;
    }
    if (prefersReducedMotion()) {
      finalizeCount(el, to);
      return;
    }
    var start = performance.now();
    var duration = 1400;
    function tick(now) {
      var p = Math.min(1, (now - start) / duration);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = String(Math.round(to * eased));
      if (p < 1) {
        window.requestAnimationFrame(tick);
      } else {
        finalizeCount(el, to);
      }
    }
    window.requestAnimationFrame(tick);
  }

  function initCountUpAnimations(useGsap) {
    var counters = document.querySelectorAll(".count[data-to]");
    if (!counters.length) {
      return;
    }
    var reduced = prefersReducedMotion();
    counters.forEach(function (el) {
      var to = parseFloat(el.getAttribute("data-to") || "0");
      if (Number.isNaN(to)) {
        return;
      }
      if (reduced) {
        finalizeCount(el, to);
      }
    });
    if (reduced) {
      return;
    }

    function runFor(el) {
      if (el.getAttribute("data-count-done") === "1") {
        return;
      }
      var to = parseFloat(el.getAttribute("data-to") || "0");
      if (useGsap && window.gsap) {
        var obj = { v: 0 };
        window.gsap.to(obj, {
          v: to,
          duration: 1.5,
          ease: "power2.out",
          onUpdate: function () { el.textContent = String(Math.round(obj.v)); },
          onComplete: function () { finalizeCount(el, to); }
        });
      } else {
        animateCountPlain(el, to);
      }
    }

    if (useGsap && window.gsap && window.ScrollTrigger) {
      counters.forEach(function (el) {
        if (el.getAttribute("data-count-done") === "1") {
          return;
        }
        window.ScrollTrigger.create({
          trigger: el,
          start: "top 92%",
          once: true,
          onEnter: function () { runFor(el); }
        });
      });
      return;
    }

    if (typeof IntersectionObserver === "undefined") {
      counters.forEach(runFor);
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          runFor(entry.target);
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15, rootMargin: "0px 0px -8% 0px" });
    counters.forEach(function (el) {
      if (el.getAttribute("data-count-done") !== "1") {
        io.observe(el);
      }
    });
  }
})();

  /* Lanyard Hero Badge drag + flip */
  document.querySelectorAll("[data-lanyard-card]").forEach(function (card) {
    var dragging = false, startX = 0, startY = 0;
    card.querySelectorAll("[data-lanyard-flip]").forEach(function (btn) {
      btn.addEventListener("click", function (ev) {
        ev.stopPropagation();
        card.classList.toggle("is-flipped");
      });
    });
    card.addEventListener("pointerdown", function (ev) {
      if (ev.target.closest("button, a")) { return; }
      dragging = true;
      startX = ev.clientX;
      startY = ev.clientY;
      card.classList.add("is-dragging");
      card.setPointerCapture(ev.pointerId);
    });
    card.addEventListener("pointermove", function (ev) {
      if (!dragging) { return; }
      var dx = Math.max(-48, Math.min(48, ev.clientX - startX));
      var dy = Math.max(-24, Math.min(40, ev.clientY - startY));
      var rot = dx * 0.18;
      card.style.transform = "translate3d(" + dx + "px," + dy + "px,0) rotate(" + rot + "deg)";
    });
    function release() {
      if (!dragging) { return; }
      dragging = false;
      card.classList.remove("is-dragging");
      card.style.transform = "";
    }
    card.addEventListener("pointerup", release);
    card.addEventListener("pointercancel", release);
  });

  /* FX: Depth Deck */
  document.querySelectorAll("[data-depth-deck]").forEach(function (deck) {
    var cards = Array.prototype.slice.call(deck.querySelectorAll("[data-deck-card]"));
    if (!cards.length) { return; }
    var active = 0;
    function render() {
      cards.forEach(function (c, i) {
        var pos = (i - active + cards.length) % cards.length;
        c.setAttribute("data-pos", String(pos));
      });
    }
    function next(ev) {
      if (ev.target && ev.target.closest && ev.target.closest("a")) { return; }
      active = (active + 1) % cards.length;
      render();
    }
    render();
    deck.addEventListener("click", next);
    var deckPaused = false;
    setInterval(function () {
      if (!deckPaused) {
        active = (active + 1) % cards.length;
        render();
      }
    }, 3500);
    deck.addEventListener("pointerenter", function () { deckPaused = true; });
    deck.addEventListener("pointerleave", function () { deckPaused = false; });
    deck.addEventListener("keydown", function (ev) {
      if (ev.key === "Enter" || ev.key === " " || ev.key === "ArrowRight") {
        ev.preventDefault();
        next(ev);
      }
    });
  });





  /* Recent Projects 3D Depth Deck (no auto-rotate, click/drag/kbd) */
  document.querySelectorAll("[data-proj-deck]").forEach(function (deck) {
    var cards = Array.prototype.slice.call(deck.querySelectorAll("[data-proj-card]"));
    if (!cards.length) { return; }
    var active = 0;
    var titleEl = deck.querySelector("[data-proj-title]");
    var subEl = deck.querySelector("[data-proj-sub]");
    var catEl = deck.querySelector("[data-proj-cat]");
    var counterEl = deck.querySelector("[data-proj-counter]");
    var ctaEl = deck.querySelector("[data-proj-cta]");
    var prevBtn = deck.querySelector("[data-proj-prev]");
    var nextBtn = deck.querySelector("[data-proj-next]");

    function pad(n) { return n < 10 ? "0" + n : String(n); }

    function render() {
      var vis = cards.filter(function (c) { return !c.hidden && c.style.display !== "none"; });
      if (!vis.length) { return; }
      active = ((active % vis.length) + vis.length) % vis.length;
      var stageEl = deck.querySelector("[data-proj-stage]");
      var stageW = stageEl ? stageEl.clientWidth : 1180;
      var isMobile = stageW < 640;
      var baseSpecs = isMobile
        ? [[Math.min(280, stageW - 64), 370], [160, 220]]
        : [[360, 480], [290, 400], [230, 320], [180, 250]];
      var showCount = Math.min(vis.length, baseSpecs.length);
      var gap = isMobile ? 14 : 18;
      var rawW = 0;
      for (var s = 0; s < showCount; s++) { rawW += baseSpecs[s][0]; }
      rawW += gap * Math.max(0, showCount - 1);
      var fit = rawW > stageW ? (stageW - gap * Math.max(0, showCount - 1)) / (rawW - gap * Math.max(0, showCount - 1)) : 1;
      var totalW = 0;
      var dims = [];
      for (var s2 = 0; s2 < showCount; s2++) {
        var cw = Math.round(baseSpecs[s2][0] * fit);
        var ch = Math.round(baseSpecs[s2][1] * fit);
        dims.push([cw, ch]);
        totalW += cw + (s2 > 0 ? gap : 0);
      }
      var curX = Math.max(0, (stageW - totalW) / 2);
      var rots = [0, -6, -10, -14];
      var blurs = ["0px", "0px", "0.5px", "1px"];
      var xOffsets = [];
      for (var k = 0; k < showCount; k++) {
        xOffsets.push(curX);
        curX += dims[k][0] + gap;
      }
      vis.forEach(function (c, i) {
        var d = (i - active + vis.length) % vis.length;
        if (d < showCount) {
          c.setAttribute("data-pos", String(d));
          c.style.width = dims[d][0] + "px";
          c.style.height = dims[d][1] + "px";
          c.style.transform = "translate3d(" + Math.round(xOffsets[d]) + "px, -50%, 0) rotateY(" + (rots[d] || 0) + "deg)";
          c.style.filter = "blur(" + (blurs[d] || "0px") + ")";
          c.style.zIndex = String(10 - d);
          c.style.opacity = d === 3 ? "0.8" : (d === 2 ? "0.9" : "1");
          c.style.pointerEvents = "auto";
        } else {
          c.setAttribute("data-pos", "hidden");
          c.style.transform = "translate3d(" + Math.round(stageW) + "px, -50%, -200px) scale(0.5)";
          c.style.opacity = "0";
          c.style.zIndex = "1";
          c.style.pointerEvents = "none";
        }
      });
      var cur = vis[active];
      if (titleEl) { titleEl.textContent = cur.dataset.title || ""; }
      if (subEl) { subEl.textContent = cur.dataset.subtitle || ""; }
      if (catEl) { catEl.textContent = cur.dataset.category || ""; }
      if (counterEl) { counterEl.textContent = pad(active + 1) + " / " + pad(vis.length); }
      if (ctaEl) {
        var href = cur.dataset.link || "#";
        ctaEl.setAttribute("href", href);
        ctaEl.style.display = href && href !== "#" ? "inline-flex" : "none";
      }
    }

    function step(delta) { active += delta; render(); }
    render();
    window.addEventListener("resize", render);
    var projectsRoot = deck.closest("[data-projects]");
    if (projectsRoot) {
      projectsRoot.querySelectorAll("[data-filter]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          active = 0;
          setTimeout(render, 0);
        });
      });
    }

    if (prevBtn) { prevBtn.addEventListener("click", function () { step(-1); }); }
    if (nextBtn) { nextBtn.addEventListener("click", function () { step(1); }); }

    var startX = 0, dragged = false;
    var stage = deck.querySelector("[data-proj-stage]");
    if (stage) {
      stage.addEventListener("pointerdown", function (e) { startX = e.clientX; dragged = false; });
      stage.addEventListener("pointermove", function (e) { if (Math.abs(e.clientX - startX) > 10) { dragged = true; } });
      stage.addEventListener("pointerup", function (e) {
        var dx = e.clientX - startX;
        if (Math.abs(dx) > 40) { step(dx < 0 ? 1 : -1); }
        else if (!dragged) { step(1); }
      });
    }

    deck.addEventListener("keydown", function (e) {
      if (e.key === "ArrowRight") { e.preventDefault(); step(1); }
      else if (e.key === "ArrowLeft") { e.preventDefault(); step(-1); }
    });
  });


