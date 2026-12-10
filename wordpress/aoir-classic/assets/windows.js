/* Window behaviour and the Readable view switch. */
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
})();
