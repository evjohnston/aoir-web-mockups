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
})();
