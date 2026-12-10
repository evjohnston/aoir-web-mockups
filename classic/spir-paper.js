/* One SPIR paper (mockup). In WordPress each paper is its own page; PDFs move into the Media Library. */
(function () {
  var D = window.SPIR, A = window.SPIR_ABSTRACTS || {};
  var $ = function (id) { return document.getElementById(id); };
  var id = parseInt(new URLSearchParams(location.search).get("id"), 10);
  var r = D && D.papers.filter(function (x) { return x[0] === id; })[0];
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); }
  if (!r) { $("paper-title").textContent = "Paper not found"; return; }

  var authors = r[2].map(function (i) { return D.authors[i]; });
  var kws = r[5].map(function (i) { return D.keywords[i]; });
  var year = r[3], type = r[4] ? "Panel" : "Paper", doi = D.dois[id] || "";
  var place = D.places[year] || "";

  document.title = r[1] + " · SPIR · AoIR";
  $("paper-title").textContent = r[1];
  $("paper-bar").textContent = type;
  $("crumb-year").innerHTML = '<a href="spir.html?year=' + year + '">' + year + (place ? " · " + esc(place) : "") + "</a>";
  $("paper-authors").innerHTML = authors.map(function (a) {
    return '<a href="spir.html?author=' + encodeURIComponent(a) + '">' + esc(a) + "</a>";
  }).join(", ");
  $("paper-abstract").innerHTML = (A[id] || "No abstract.").split(/\n{2,}/).map(function (p) { return "<p>" + esc(p) + "</p>"; }).join("");
  if (r[6]) $("paper-pdf").href = "https://spir.aoir.org/ojs/index.php/spir/article/view/" + r[6];
  else $("paper-pdf").remove();

  $("paper-facts").innerHTML =
    "<dt>Type:</dt><dd>" + type + "</dd>" +
    "<dt>Conference:</dt><dd>AoIR" + year + (place ? ", " + esc(place) : "") + "</dd>" +
    (doi ? '<dt>DOI:</dt><dd><a href="https://doi.org/' + esc(doi) + '">' + esc(doi) + "</a></dd>" : "") +
    "<dt>Licence:</dt><dd>Open access</dd>";
  $("paper-keywords").innerHTML = kws.length ? kws.map(function (k) {
    return '<li><a href="spir.html?kw=' + encodeURIComponent(k) + '">' + esc(k) + "</a></li>";
  }).join("") : "<li>None listed</li>";

  // APA-style citation: Last, F. M., & Last, F. (Year). Title. Selected Papers of Internet Research. DOI
  function apaName(n) {
    var parts = n.split(" "), last = parts.pop();
    return last + (parts.length ? ", " + parts.map(function (p) { return p.charAt(0) + "."; }).join(" ") : "");
  }
  var names = authors.map(apaName);
  var who = names.length > 1 ? names.slice(0, -1).join(", ") + ", & " + names[names.length - 1] : (names[0] || "");
  var cite = who + " (" + year + "). " + r[1] + ". <i>Selected Papers of Internet Research</i>." + (doi ? " https://doi.org/" + doi : "");
  $("paper-cite-text").innerHTML = cite;
  $("paper-cite-btn").addEventListener("click", function () {
    var box = $("paper-cite"), open = box.hidden;
    box.hidden = !open;
    this.setAttribute("aria-expanded", open ? "true" : "false");
  });
  $("paper-copy").addEventListener("click", function () {
    var text = $("paper-cite-text").textContent;
    (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(
      function () { $("paper-copied").textContent = "Copied."; },
      function () { $("paper-copied").textContent = "Select the citation above and copy it."; });
  });
})();
