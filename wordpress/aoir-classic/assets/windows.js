/* Window behaviour: windowshade, dragging, and the Readable view switch. */
(function () {
  var root = document.documentElement;
  root.classList.add("aoir-js");

  // Windowshade: the box at the right of each title bar collapses the window.
  document.addEventListener("click", function (e) {
    var b = e.target.closest(".aoir-shade");
    if (!b) return;
    var w = b.closest(".is-style-window, .is-style-note");
    var shaded = w.classList.toggle("aoir-shaded");
    b.setAttribute("aria-expanded", shaded ? "false" : "true");
    b.querySelector(".screen-reader-text").textContent = b.getAttribute(shaded ? "data-expand" : "data-collapse");
  });

  // Readable view: plain fonts, larger text, no patterns, one column.
  // Starts on for people whose system asks for more contrast; remembered after that.
  function setReadable(on, save) {
    root.classList.toggle("aoir-readable", on);
    document.querySelectorAll(".aoir-readable-toggle").forEach(function (b) {
      b.setAttribute("aria-pressed", on ? "true" : "false");
    });
    if (save) { try { localStorage.setItem("aoir-readable", on ? "1" : "0"); } catch (e) {} }
  }
  var pref = null;
  try { pref = localStorage.getItem("aoir-readable"); } catch (e) {}
  var startOn = pref ? pref === "1" : window.matchMedia("(prefers-contrast: more)").matches;

  function addToggle() {
    var bar = document.querySelector(".aoir-menubar");
    if (bar && !bar.querySelector(".aoir-readable-toggle")) {
      var b = document.createElement("button");
      b.type = "button";
      b.className = "aoir-readable-toggle";
      b.textContent = "Readable view";
      b.setAttribute("aria-pressed", "false");
      var login = bar.querySelector(".wp-block-loginout");
      bar.insertBefore(b, login || null);
    }
    setReadable(startOn, false);
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", addToggle); else addToggle();
  document.addEventListener("click", function (e) {
    if (e.target.closest(".aoir-readable-toggle")) setReadable(!root.classList.contains("aoir-readable"), true);
  });

  // Drag windows around by their title bar, like the desktop they imitate.
  // Purely cosmetic (nothing depends on it), so it's mouse/touch only, off on narrow
  // screens and in Readable view. Double-click a title bar to put the window back.
  var drag = null;
  function canDrag() { return window.innerWidth >= 920 && !root.classList.contains("aoir-readable"); }
  document.addEventListener("pointerdown", function (e) {
    var bar = e.target.closest(".aoir-titlebar");
    if (!bar || e.target.closest("button, a") || e.button !== 0 || !canDrag()) return;
    var w = bar.parentElement;
    var m = (w.style.transform || "").match(/translate\((-?[\d.]+)px,\s*(-?[\d.]+)px\)/);
    drag = { w: w, x: e.clientX, y: e.clientY, ox: m ? +m[1] : 0, oy: m ? +m[2] : 0, id: e.pointerId, bar: bar };
    w.classList.add("aoir-dragging");
    bar.setPointerCapture(e.pointerId);
    e.preventDefault();
  });
  document.addEventListener("pointermove", function (e) {
    if (!drag || e.pointerId !== drag.id) return;
    drag.w.style.transform = "translate(" + (drag.ox + e.clientX - drag.x) + "px, " + (drag.oy + e.clientY - drag.y) + "px)";
  });
  function drop() { if (drag) { drag.w.classList.remove("aoir-dragging"); drag = null; } }
  document.addEventListener("pointerup", drop);
  document.addEventListener("pointercancel", drop);
  document.addEventListener("dblclick", function (e) {
    var bar = e.target.closest(".aoir-titlebar");
    if (bar && !e.target.closest("button, a")) bar.parentElement.style.transform = "";
  });
  // Readable view and small screens put every window back in its place.
  function resetIfNeeded() { if (!canDrag()) document.querySelectorAll(".is-style-window, .is-style-note").forEach(function (w) { w.style.transform = ""; }); }
  window.addEventListener("resize", resetIfNeeded);
  document.addEventListener("click", function (e) { if (e.target.closest(".aoir-readable-toggle, .readable-toggle")) setTimeout(resetIfNeeded, 0); });

  // Black-and-white pictures turn to colour while hovered or focused.
  // A picture at .../conferences/x.png (or community/x.png) has its colour copy at .../color/x.jpg.
  var PIC = /^(.*\/(?:conferences|community)\/)([\w-]+)\.png(\?.*)?$/;
  function colourOf(img) {
    var m = (img.getAttribute("data-bw") || img.getAttribute("src") || "").match(PIC);
    return m && m[2] !== "online" ? { bw: m[0], colour: m[1] + "color/" + m[2] + ".jpg" } : null;
  }
  function tint(card, on) {
    card.querySelectorAll("img").forEach(function (img) {
      var c = colourOf(img);
      if (on && img.closest("[hidden]")) return;
      if (!c) return;
      if (!img.getAttribute("data-bw")) img.setAttribute("data-bw", c.bw);
      img.src = on ? c.colour : c.bw;
      img.classList.toggle("in-colour", on);
    });
  }
  var CARD = ".postcards li, .aoir-postcard, .hero, .sb-slides li, figure.wp-block-image";
  ["pointerover", "focusin"].forEach(function (ev) {
    document.addEventListener(ev, function (e) { var c = e.target.closest && e.target.closest(CARD); if (c && !c.contains(e.relatedTarget)) tint(c, true); });
  });
  ["pointerout", "focusout"].forEach(function (ev) {
    document.addEventListener(ev, function (e) { var c = e.target.closest && e.target.closest(CARD); if (c && !c.contains(e.relatedTarget)) tint(c, false); });
  });

  // Scrapbook: a window of community photos that moves on every few seconds.
  // Stops while hovered or focused, has a Pause button, and stays still for "reduce motion".
  document.querySelectorAll(".scrapbook").forEach(function (sb) {
    var slides = Array.prototype.slice.call(sb.querySelectorAll(".sb-slides > li"));
    if (slides.length < 2) return;
    sb.classList.add("sb-live");
    var count = sb.querySelector(".sb-count"), pauseBtn = sb.querySelector(".sb-pause");
    var i = (+sb.getAttribute("data-start") || 0) % slides.length, held = false, paused = false;
    function show(n) {
      i = (n + slides.length) % slides.length;
      slides.forEach(function (s, k) { s.hidden = k !== i; });
      if (count) count.textContent = (i + 1) + " of " + slides.length;
    }
    function setPaused(p) {
      paused = p;
      if (pauseBtn) { pauseBtn.setAttribute("aria-pressed", p ? "true" : "false"); pauseBtn.textContent = p ? "Play" : "Pause"; }
    }
    show(i);
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) setPaused(true);
    setInterval(function () { if (!held && !paused && !document.hidden) show(i + 1); }, +sb.getAttribute("data-interval") || 6000);
    sb.addEventListener("pointerenter", function () { held = true; });
    sb.addEventListener("pointerleave", function () { held = false; });
    sb.addEventListener("focusin", function () { held = true; });
    sb.addEventListener("focusout", function (e) { if (!sb.contains(e.relatedTarget)) held = false; });
    sb.addEventListener("click", function (e) {
      if (e.target.closest(".sb-prev")) show(i - 1);
      else if (e.target.closest(".sb-next")) show(i + 1);
      else if (e.target.closest(".sb-pause")) setPaused(!paused);
    });
  });

  // Grow box: drag the bottom-right corner to resize a window, as on the Mac.
  // Same rules as dragging (wide screens, not in Readable view); double-click the title bar to reset.
  var grow = null, zTop = 30;
  document.querySelectorAll(".is-style-window, .is-style-note").forEach(function (w) {
    if (w.querySelector(":scope > .aoir-grow")) return;
    var g = document.createElement("span");
    g.className = "aoir-grow";
    g.setAttribute("aria-hidden", "true");
    w.appendChild(g);
  });
  document.addEventListener("pointerdown", function (e) {
    var w = e.target.closest(".is-style-window, .is-style-note");
    if (w && canDrag()) { w.style.zIndex = ++zTop; }   // clicked window comes to the front
    var g = e.target.closest(".aoir-grow");
    if (!g || e.button !== 0 || !canDrag()) return;
    w = g.parentElement;
    var r = w.getBoundingClientRect();
    grow = { w: w, x: e.clientX, y: e.clientY, ow: r.width, oh: r.height, id: e.pointerId };
    w.classList.add("aoir-sized");
    g.setPointerCapture(e.pointerId);
    e.preventDefault();
  });
  document.addEventListener("pointermove", function (e) {
    if (!grow || e.pointerId !== grow.id) return;
    grow.w.style.width = Math.max(220, grow.ow + e.clientX - grow.x) + "px";
    grow.w.style.height = Math.max(90, grow.oh + e.clientY - grow.y) + "px";
  });
  function endGrow() { grow = null; }
  document.addEventListener("pointerup", endGrow);
  document.addEventListener("pointercancel", endGrow);
  function unsize(w) { w.style.width = ""; w.style.height = ""; w.style.zIndex = ""; w.classList.remove("aoir-sized"); }
  document.addEventListener("dblclick", function (e) {
    var bar = e.target.closest(".aoir-titlebar");
    if (bar && !e.target.closest("button, a")) unsize(bar.parentElement);
  });
  window.addEventListener("resize", function () { if (!canDrag()) document.querySelectorAll(".is-style-window, .is-style-note").forEach(unsize); });
  document.addEventListener("click", function (e) { if (e.target.closest(".aoir-readable-toggle, .readable-toggle")) setTimeout(function () { if (!canDrag()) document.querySelectorAll(".is-style-window, .is-style-note").forEach(unsize); }, 0); });
})();
