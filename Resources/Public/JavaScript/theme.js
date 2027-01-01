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

  /* FAQ smooth accordion */
  document.querySelectorAll("[data-faq]").forEach(function (faq) {
    var btns = faq.querySelectorAll("button.q");
    btns.forEach(function (b) {
      b.addEventListener("click", function () {
        var a = b.nextElementSibling;
        var open = a && a.style.maxHeight && a.style.maxHeight !== "0px";
        faq.querySelectorAll(".a").forEach(function (x) { x.style.maxHeight = "0px"; });
        btns.forEach(function (x) {
          x.setAttribute("aria-expanded", "false");
          var sp = x.querySelector(".faq-plus");
          if (sp) { sp.textContent = "+"; }
        });
        if (!open && a) {
          a.style.maxHeight = a.scrollHeight + "px";
          b.setAttribute("aria-expanded", "true");
          var sp2 = b.querySelector(".faq-plus");
          if (sp2) { sp2.textContent = "\u2212"; }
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
    var text = el.textContent || "";
    el.innerHTML = text.split(" ").map(function (w) {
      return '<span class="word">' + Array.from(w).map(function (c) {
        return '<span class="char">' + c + "</span>";
      }).join("") + "</span>";
    }).join(" ");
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
        window.gsap.fromTo(".reveal",
          { y: 36, opacity: 0 },
          { y: 0, opacity: 1, duration: 0.8, stagger: 0.05, ease: "power3.out", overwrite: true, clearProps: "transform,opacity" }
        );
      }
      document.querySelectorAll(".count[data-to]").forEach(function (el) {
        var to = parseFloat(el.getAttribute("data-to") || "0");
        var obj = { v: 0 };
        window.gsap.to(obj, {
          v: to, duration: 1.5, ease: "power2.out",
          scrollTrigger: window.ScrollTrigger ? { trigger: el, start: "top 95%" } : undefined,
          onUpdate: function () { el.textContent = String(Math.round(obj.v)); }
        });
      });
      if (window.Lenis) {
        var lenis = new window.Lenis({ duration: 1.15, smoothWheel: true });
        if (window.ScrollTrigger) { lenis.on("scroll", window.ScrollTrigger.update); }
        window.gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
        window.gsap.ticker.lagSmoothing(0);
      }
    } catch (e) {}
  }
})();
