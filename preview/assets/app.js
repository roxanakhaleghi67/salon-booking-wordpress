/* Rose Gold Beauty — demo interactions: scroll reveal, counters, gallery slider, AI chat widget. */
(function () {
  "use strict";

  var STATIC = /[?&]static=1/.test(location.search);

  /* ---------- scroll reveal ---------- */
  var reveals = document.querySelectorAll("[data-reveal]");
  if (!reveals.length) {
    reveals = document.querySelectorAll(".section__head, .panel, .card, .stat, .wallet-balance, .cta-band, .feature, .stat-box");
  }
  if (STATIC) { reveals.forEach(function (el) { el.classList.add("in"); }); }
  if ("IntersectionObserver" in window && reveals.length) {
    var ro = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add("in"); ro.unobserve(e.target); }
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -40px 0px" });
    reveals.forEach(function (el) { el.classList.add("reveal"); ro.observe(el); });
    window.addEventListener("load", function () {
      setTimeout(function () {
        reveals.forEach(function (el) {
          if (el.getBoundingClientRect().top < window.innerHeight + 120) el.classList.add("in");
        });
      }, 500);
    });
  } else {
    reveals.forEach(function (el) { el.classList.add("in"); });
  }

  /* ---------- animated counters ---------- */
  function fa(n) { try { return n.toLocaleString("fa-IR"); } catch (e) { return String(n); } }
  function runCount(el) {
    var to = parseFloat(el.getAttribute("data-count")) || 0;
    var suffix = el.getAttribute("data-suffix") || "";
    var dur = 1100, t0 = null;
    function step(t) {
      if (!t0) t0 = t;
      var p = Math.min(1, (t - t0) / dur);
      var v = Math.round(to * (1 - Math.pow(1 - p, 3)));
      el.textContent = fa(v) + suffix;
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var counters = document.querySelectorAll("[data-count]");
  if (STATIC) {
    counters.forEach(function (el) {
      var to = parseFloat(el.getAttribute("data-count")) || 0;
      el.textContent = fa(to) + (el.getAttribute("data-suffix") || "");
    });
  } else if ("IntersectionObserver" in window && counters.length) {
    var co = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { runCount(e.target); co.unobserve(e.target); }
      });
    }, { threshold: 0.5 });
    counters.forEach(function (el) { co.observe(el); });
  } else {
    counters.forEach(runCount);
  }

  /* ---------- gallery slider ---------- */
  document.querySelectorAll(".gallery-slider").forEach(function (box) {
    var track = box.querySelector(".gallery-track");
    var slides = track ? track.children : [];
    if (!track || slides.length < 2) return;
    var i = 0, timer = null;
    var dotsWrap = box.querySelector(".gallery-dots");
    var dots = [];
    if (dotsWrap) {
      for (var k = 0; k < slides.length; k++) {
        var d = document.createElement("i");
        (function (idx) { d.addEventListener("click", function () { go(idx); }); })(k);
        dotsWrap.appendChild(d); dots.push(d);
      }
    }
    function render() {
      track.style.transform = "translateX(" + (i * 100) + "%)";
      dots.forEach(function (d, idx) { d.className = idx === i ? "on" : ""; });
    }
    function go(n) { i = (n + slides.length) % slides.length; render(); restart(); }
    function restart() { if (timer) clearInterval(timer); timer = setInterval(function () { i = (i + 1) % slides.length; render(); }, 4200); }
    var prev = box.querySelector(".gallery-prev"), next = box.querySelector(".gallery-next");
    if (prev) prev.addEventListener("click", function () { go(i - 1); });
    if (next) next.addEventListener("click", function () { go(i + 1); });
    render(); restart();
    box.addEventListener("mouseenter", function () { if (timer) clearInterval(timer); });
    box.addEventListener("mouseleave", restart);
  });

  /* ---------- AI chat widget ---------- */
  var CFG = window.CHAT || {};
  if (!CFG.enabled) return;
  var fab = document.createElement("button");
  fab.className = "chat-fab";
  fab.type = "button";
  fab.innerHTML = "✨ " + (CFG.fabLabel || "چت با دستیار هوشمند");
  var panel = document.createElement("div");
  panel.className = "chat-panel";
  panel.innerHTML =
    '<div class="chat-head"><span class="dot"></span><div><b>' + (CFG.title || "دستیار هوشمند") +
    '</b><small>' + (CFG.subtitle || "پاسخ آنی، شبانه‌روزی") + '</small></div></div>' +
    '<div class="chat-body"></div>' +
    '<div class="chat-quick"></div>' +
    '<div class="chat-foot"><input type="text" placeholder="پیام خود را بنویسید…" aria-label="پیام">' +
    '<button type="button">ارسال</button></div>';
  document.body.appendChild(fab);
  document.body.appendChild(panel);

  var body = panel.querySelector(".chat-body");
  var quick = panel.querySelector(".chat-quick");
  var input = panel.querySelector("input");
  var send = panel.querySelector(".chat-foot button");

  function bubble(text, who) {
    var m = document.createElement("div");
    m.className = "msg " + who;
    m.textContent = text;
    body.appendChild(m);
    body.scrollTop = body.scrollHeight;
  }
  function reply(text) {
    var q = text.toLowerCase();
    var ans = CFG.fallback || "سؤال‌تان را بپرسید؛ در نسخهٔ واقعی این چت به یک مدل زبانی وصل می‌شود و پاسخ دقیق می‌دهد.";
    for (var key in (CFG.answers || {})) {
      if (key.split("|").some(function (w) { return q.indexOf(w) > -1; })) { ans = CFG.answers[key]; break; }
    }
    setTimeout(function () { bubble(ans, "bot"); }, 420);
  }
  function ask(text) {
    if (!text) return;
    bubble(text, "me");
    reply(text);
  }
  send.addEventListener("click", function () { ask(input.value.trim()); input.value = ""; });
  input.addEventListener("keydown", function (e) { if (e.key === "Enter") { ask(input.value.trim()); input.value = ""; } });
  (CFG.quick || []).forEach(function (q) {
    var b = document.createElement("button");
    b.type = "button"; b.textContent = q;
    b.addEventListener("click", function () { ask(q); });
    quick.appendChild(b);
  });
  fab.addEventListener("click", function () {
    panel.classList.toggle("open");
    if (panel.classList.contains("open") && !body.dataset.ready) {
      bubble(CFG.greeting || "سلام! چطور می‌تونم کمکتون کنم؟", "bot");
      body.dataset.ready = "1";
    }
  });
})();
