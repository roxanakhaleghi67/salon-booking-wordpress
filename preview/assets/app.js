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

/* ---------- cart, booking & floating shapes (demo interactivity) ---------- */
(function () {
  "use strict";
  var KEY = "rg_cart_v1";
  function fa(n) { try { return Number(n).toLocaleString("fa-IR"); } catch (e) { return String(n); } }
  function toNum(s) {
    if (typeof s === "number") return s;
    var t = String(s || "").replace(/[۰-۹]/g, function (d) { return "۰۱۲۳۴۵۶۷۸۹".indexOf(d); });
    t = t.replace(/[^0-9]/g, "");
    return parseInt(t || "0", 10);
  }
  function load() { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(cart)); } catch (e) {} }
  var cart = load();

  /* floating decorative shapes */
  var deco = document.createElement("div");
  deco.className = "rg-floaties"; deco.setAttribute("aria-hidden", "true");
  deco.innerHTML = '<span class="rg-floaty rg-floaty--1">✿</span><span class="rg-floaty rg-floaty--2">✦</span>' +
    '<span class="rg-floaty rg-floaty--3">❀</span><span class="rg-floaty rg-floaty--4">✧</span>' +
    '<span class="rg-floaty rg-floaty--5">❁</span><span class="rg-floaty rg-floaty--6">✺</span>' +
    '<span class="rg-floaty rg-floaty--7">✵</span>' +
    '<span class="rg-blob rg-blob--a"></span><span class="rg-blob rg-blob--b"></span>';
  document.body.appendChild(deco);

  /* toast */
  var toast = document.createElement("div");
  toast.className = "rg-toast"; toast.setAttribute("role", "status");
  document.body.appendChild(toast);
  var tTimer = null;
  function say(msg) {
    toast.textContent = msg; toast.classList.add("is-on");
    clearTimeout(tTimer); tTimer = setTimeout(function () { toast.classList.remove("is-on"); }, 2600);
  }

  /* header cart link + floating cart button */
  document.querySelectorAll(".site-header .nav").forEach(function (nav) {
    var a = document.createElement("a");
    a.href = "#"; a.className = "nav-cart"; a.setAttribute("data-cart-open", "");
    a.innerHTML = '🛍 <span>سبد</span> <b class="cart-count">0</b>';
    var cta = nav.querySelector(".header-cta");
    nav.insertBefore(a, cta || null);
  });
  var fab = document.createElement("button");
  fab.type = "button"; fab.className = "rg-cart-fab"; fab.setAttribute("data-cart-open", "");
  fab.setAttribute("aria-label", "سبد خرید");
  fab.innerHTML = '🛍<b class="cart-count">0</b>';
  document.body.appendChild(fab);

  /* drawer */
  var overlay = document.createElement("div");
  overlay.className = "rg-cart__overlay";
  var drawer = document.createElement("aside");
  drawer.className = "rg-cart"; drawer.setAttribute("aria-hidden", "true");
  drawer.innerHTML = '<div class="rg-cart__panel" role="dialog" aria-label="سبد خرید">' +
    '<div class="rg-cart__head"><b>سبد خرید</b><button type="button" class="rg-cart__close" aria-label="بستن">×</button></div>' +
    '<div class="rg-cart__body"></div>' +
    '<div class="rg-cart__foot"><div class="rg-cart__total"><span>مجموع</span><b>۰ تومان</b></div>' +
    '<button type="button" class="btn btn--primary rg-cart__pay" style="width:100%">تسویه حساب</button></div></div>';
  document.body.appendChild(overlay); document.body.appendChild(drawer);

  function count() { return cart.reduce(function (s, i) { return s + (i.q || 1); }, 0); }
  function total() { return cart.reduce(function (s, i) { return s + i.p * (i.q || 1); }, 0); }

  function refresh() {
    var c = count();
    document.querySelectorAll(".cart-count").forEach(function (el) { el.textContent = fa(c); });
    var body = drawer.querySelector(".rg-cart__body");
    if (!cart.length) { body.innerHTML = '<p class="rg-cart__empty">سبد خرید خالی است.</p>'; }
    else {
      body.innerHTML = cart.map(function (it, i) {
        return '<div class="rg-cart__item">' +
          (it.img ? '<img src="' + it.img + '" alt="">' : '<span class="rg-cart__ph">🛍</span>') +
          '<div class="rg-cart__info"><b>' + it.n + '</b><small>' + fa(it.p) + ' تومان</small>' +
          '<div class="rg-cart__qty"><button type="button" data-dec="' + i + '">−</button><span>' + fa(it.q || 1) + '</span><button type="button" data-inc="' + i + '">+</button></div></div>' +
          '<button type="button" class="rg-cart__del" data-del="' + i + '" aria-label="حذف">×</button></div>';
      }).join("");
    }
    drawer.querySelector(".rg-cart__total b").textContent = fa(total()) + " تومان";
  }
  function open() { drawer.classList.add("is-open"); overlay.classList.add("is-on"); drawer.setAttribute("aria-hidden", "false"); refresh(); }
  function close() { drawer.classList.remove("is-open"); overlay.classList.remove("is-on"); drawer.setAttribute("aria-hidden", "true"); }

  function add(name, price, img) {
    var found = cart.filter(function (i) { return i.n === name; })[0];
    if (found) found.q = (found.q || 1) + 1;
    else cart.push({ n: name, p: price, img: img || "", q: 1 });
    save(); refresh();
    say("«" + name + "» به سبد اضافه شد ✅");
    fab.classList.add("is-bump"); setTimeout(function () { fab.classList.remove("is-bump"); }, 430);
  }
  function priceNear(el) {
    var scope = el.closest(".card") || document.querySelector("main") || document.body;
    var cand = scope.querySelector(".price") || scope.querySelector(".ms-single__price");
    if (!cand) {
      var ds = [].slice.call(scope.querySelectorAll("div,span")).filter(function (d) {
        return d.children.length === 0 && /تومان/.test(d.textContent) && /\d|۰/.test(d.textContent);
      });
      cand = ds[0];
    }
    return cand ? toNum(cand.textContent) : 0;
  }

  document.addEventListener("click", function (e) {
    var t = e.target;
    if (!t || !t.closest) return;
    if (t.closest("[data-cart-open]")) { e.preventDefault(); open(); return; }
    if (t.closest(".rg-cart__close")) { close(); return; }
    if (t === overlay) { close(); return; }
    var inc = t.closest("[data-inc]");
    if (inc) { cart[+inc.getAttribute("data-inc")].q++; save(); refresh(); return; }
    var dec = t.closest("[data-dec]");
    if (dec) { var di = +dec.getAttribute("data-dec"); if (cart[di].q > 1) cart[di].q--; else cart.splice(di, 1); save(); refresh(); return; }
    var del = t.closest("[data-del]");
    if (del) { cart.splice(+del.getAttribute("data-del"), 1); save(); refresh(); say("از سبد حذف شد"); return; }
    if (t.closest(".rg-cart__pay")) {
      if (!cart.length) { say("سبد خرید خالی است."); return; }
      say("سفارش شما ثبت شد (نمایشی) — پرداخت از درگاه زیبال");
      cart = []; save(); refresh(); close(); return;
    }
    var chip = t.closest(".chip");
    if (chip && chip.tagName !== "A" && /افزودن/.test(chip.textContent)) {
      var card = chip.closest(".card");
      if (card) {
        var h = card.querySelector("h3"), im = card.querySelector("img");
        add(h ? h.textContent.trim() : "محصول", priceNear(card), im ? im.getAttribute("src") : "");
        e.preventDefault(); return;
      }
    }
    var btn = t.closest(".btn");
    if (btn) {
      var txt = btn.textContent.trim();
      if (/افزودن به سبد/.test(txt)) {
        var h1 = document.querySelector("h1");
        var img = document.querySelector("main img");
        add(h1 ? h1.textContent.trim() : "محصول", priceNear(btn), img ? img.getAttribute("src") : "");
        e.preventDefault(); return;
      }
      if (/کیف پول/.test(txt) && /booking|product/.test(location.pathname)) { say("در نسخهٔ واقعی، پرداخت از کیف پول همین‌جا انجام می‌شود."); e.preventDefault(); return; }
      if (/بیعانه|تأیید و پرداخت/.test(txt) && /booking/.test(location.pathname)) {
        say("نوبت شما رزرو شد (نمایشی) ✅ — تأیید از طریق پیامک");
        e.preventDefault(); return;
      }
    }
    var slot = t.closest(".slot");
    if (slot && !slot.classList.contains("is-off")) {
      var box = slot.closest(".slots");
      if (box) box.querySelectorAll(".slot").forEach(function (s) { s.classList.remove("is-active"); });
      slot.classList.add("is-active");
    }
  });

  refresh();
})();

/* ---------- shop category filter + demo feedback for remaining buttons ---------- */
(function () {
  "use strict";
  var MAP = {
    "مراقبت پوست": ["سرم", "ضدآفتاب", "تونر", "فوم", "پاک‌کننده", "کرم"],
    "آرایش صورت": ["رژ", "براش", "پودر", "ریمل", "خط چشم", "فونداسیون"],
    "مو": ["شامپو", "ماسک مو", "روغن مو", "فوم"],
    "ناخن": ["لاک", "ناخن"]
  };
  function toast(msg) {
    var t = document.querySelector(".rg-toast");
    if (!t) return;
    t.textContent = msg; t.classList.add("is-on");
    clearTimeout(t._tm); t._tm = setTimeout(function () { t.classList.remove("is-on"); }, 2400);
  }
  document.addEventListener("click", function (e) {
    var t = e.target; if (!t || !t.closest) return;

    /* shop category chips */
    var chip = t.closest(".chip");
    if (chip && !/افزودن|رزرو/.test(chip.textContent)) {
      var bar = chip.parentElement;
      if (bar && bar.querySelectorAll(".chip").length > 1) {
        bar.querySelectorAll(".chip").forEach(function (c) {
          c.style.background = ""; c.style.color = "";
        });
        chip.style.background = "linear-gradient(120deg,var(--gold),var(--gold-l))";
        chip.style.color = "#3a2d10";
        var label = chip.textContent.trim();
        var keys = MAP[label] || [];
        document.querySelectorAll(".card.product").forEach(function (card) {
          var name = (card.querySelector("h3") || {}).textContent || "";
          var show = label === "همه" || keys.some(function (k) { return name.indexOf(k) > -1; });
          card.style.display = show ? "" : "none";
        });
        toast("دسته‌بندی: " + label);
        e.preventDefault(); return;
      }
    }

    /* wallet / admin / other primary buttons */
    var btn = t.closest(".btn");
    if (btn) {
      var txt = btn.textContent.trim();
      if (/ذخیره/.test(txt)) { toast("تنظیمات ذخیره شد (نمایشی) ✅"); e.preventDefault(); return; }
      if (/پرداخت|شارژ/.test(txt)) { toast("پرداخت انجام شد (نمایشی) ✅ — درگاه زیبال"); e.preventDefault(); return; }
    }
  });
})();
