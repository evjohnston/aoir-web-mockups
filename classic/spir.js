/* SPIR archive browser (mockup). Data: data/spir-index.js, built by tools/parse_spir.py.
   In WordPress the same filters run on the server (aoir-spir plugin); this is the look and feel. */
(function () {
  var D = window.SPIR;
  if (!D) return;
  var PER_PAGE = 25;
  var $ = function (id) { return document.getElementById(id); };
  var form = $("spir-filters");
  var page = 0;
  var abstracts = null;

  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); }
  function norm(s) { return String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, ""); }

  // Papers as objects, with lowercased text for matching.
  var papers = D.papers.map(function (r) {
    var authors = r[2].map(function (i) { return D.authors[i]; });
    var kws = r[5].map(function (i) { return D.keywords[i]; });
    return {
      id: r[0], title: r[1], authors: authors, year: r[3], panel: r[4] === 1, kws: kws,
      tText: norm(r[1] + " " + kws.join(" ")), aText: norm(authors.join(" | ")), kText: norm(kws.join(" | ")),
      first: norm(authors[0] ? authors[0].split(" ").slice(-1)[0] : "")
    };
  });

  // Fill the pickers.
  var years = {};
  papers.forEach(function (p) { years[p.year] = (years[p.year] || 0) + 1; });
  var yearKeys = Object.keys(years).sort().reverse();
  $("f-year").insertAdjacentHTML("beforeend", yearKeys.map(function (y) {
    return '<option value="' + y + '">' + y + (D.places[y] ? " · " + esc(D.places[y]) : "") + "</option>";
  }).join(""));
  $("authors-list").innerHTML = D.authors.map(function (a) { return '<option value="' + esc(a) + '">'; }).join("");
  $("kw-list").innerHTML = D.keywords.slice(0, 600).map(function (k) { return '<option value="' + esc(k) + '">'; }).join("");

  function state() {
    var f = new FormData(form);
    return { q: (f.get("q") || "").trim(), abs: !!f.get("abs"), author: (f.get("author") || "").trim(), kw: (f.get("kw") || "").trim(),
             year: f.get("year") || "", type: f.get("type") || "", sort: f.get("sort") || "new" };
  }

  function loadAbstracts(then) {
    if (abstracts) return then();
    $("spir-count").textContent = "Loading abstracts…";
    var s = document.createElement("script");
    s.src = "data/spir-abstracts.js";
    s.onload = function () {
      abstracts = {};
      Object.keys(window.SPIR_ABSTRACTS).forEach(function (k) { abstracts[k] = norm(window.SPIR_ABSTRACTS[k]); });
      then();
    };
    document.body.appendChild(s);
  }

  function run(resetPage) {
    var s = state();
    if (s.abs && s.q && !abstracts) return loadAbstracts(function () { run(resetPage); });
    if (resetPage) page = 0;
    var words = norm(s.q).split(/\s+/).filter(Boolean);
    var au = norm(s.author), kw = norm(s.kw);
    var list = papers.filter(function (p) {
      if (s.year && String(p.year) !== s.year) return false;
      if (s.type === "paper" && p.panel) return false;
      if (s.type === "panel" && !p.panel) return false;
      if (au && p.aText.indexOf(au) < 0) return false;
      if (kw && p.kText.indexOf(kw) < 0) return false;
      for (var i = 0; i < words.length; i++) {
        if (p.tText.indexOf(words[i]) < 0 && !(s.abs && abstracts && (abstracts[p.id] || "").indexOf(words[i]) >= 0)) return false;
      }
      return true;
    });
    var by = {
      new: function (a, b) { return b.year - a.year || a.title.localeCompare(b.title); },
      old: function (a, b) { return a.year - b.year || a.title.localeCompare(b.title); },
      title: function (a, b) { return a.title.localeCompare(b.title); },
      author: function (a, b) { return a.first.localeCompare(b.first) || b.year - a.year; }
    }[s.sort];
    list.sort(by);

    var pages = Math.max(1, Math.ceil(list.length / PER_PAGE));
    page = Math.min(page, pages - 1);
    var shown = list.slice(page * PER_PAGE, (page + 1) * PER_PAGE);
    $("spir-rows").innerHTML = shown.length ? shown.map(function (p) {
      return "<tr><td>" +
        '<a class="spir-title" href="spir-paper.html?id=' + p.id + '">' + esc(p.title) + "</a>" +
        '<span class="spir-authors">' + p.authors.map(function (a) {
          return '<a href="spir.html?author=' + encodeURIComponent(a) + '" data-author="' + esc(a) + '">' + esc(a) + "</a>";
        }).join(", ") + "</span></td>" +
        '<td class="meta">' + p.year + '</td><td class="meta">' + (p.panel ? "Panel" : "Paper") + "</td></tr>";
    }).join("") : '<tr><td colspan="3">No papers match. Try fewer words, or <button type="button" class="linkish" id="spir-clear-inline">clear the filters</button>.</td></tr>';

    var n = list.length;
    $("spir-count").textContent = n === papers.length ? n.toLocaleString() + " papers" : n.toLocaleString() + " of " + papers.length.toLocaleString() + " papers";
    $("spir-page-label").textContent = n ? "Page " + (page + 1) + " of " + pages : "";
    $("spir-prev").disabled = page === 0;
    $("spir-next").disabled = page >= pages - 1;

    $("spir-years").innerHTML = yearKeys.map(function (y) {
      var cur = s.year === y ? ' aria-current="true"' : "";
      return '<li><a href="spir.html?year=' + y + '" data-year="' + y + '"' + cur + ">" + y + (D.places[y] ? " · " + esc(D.places[y]) : "") + '</a><span>' + years[y] + "</span></li>";
    }).join("");

    // Keep the address bar in step so searches can be shared and bookmarked.
    var qs = new URLSearchParams();
    Object.keys(s).forEach(function (k) { if (s[k] && !(k === "sort" && s[k] === "new")) qs.set(k, s[k] === true ? "1" : s[k]); });
    if (page) qs.set("page", page + 1);
    history.replaceState(null, "", location.pathname + (qs.toString() ? "?" + qs : ""));
  }

  // Start from the address bar.
  var start = new URLSearchParams(location.search);
  ["q", "author", "kw", "year", "sort"].forEach(function (k) { if (start.get(k)) form.elements[k].value = start.get(k); });
  if (start.get("abs")) form.elements.abs.checked = true;
  if (start.get("type")) form.querySelector('input[name="type"][value="' + start.get("type") + '"]').checked = true;
  page = Math.max(0, (parseInt(start.get("page"), 10) || 1) - 1);

  var timer;
  form.addEventListener("input", function () { clearTimeout(timer); timer = setTimeout(function () { run(true); }, 250); });
  form.addEventListener("change", function () { run(true); });
  form.addEventListener("submit", function (e) { e.preventDefault(); run(true); });
  form.addEventListener("reset", function () { setTimeout(function () { run(true); }, 0); });

  function goTo(p) {
    page = p; run(false);
    // Move focus to the results heading so keyboard and screen-reader users land on the new page.
    var h = $("w3");
    h.setAttribute("tabindex", "-1");
    h.focus();
    h.closest(".window").scrollIntoView({ block: "start" });
  }
  $("spir-prev").addEventListener("click", function () { goTo(page - 1); });
  $("spir-next").addEventListener("click", function () { goTo(page + 1); });

  // Author and year links filter in place (they still work as plain links without JS).
  document.addEventListener("click", function (e) {
    var a = e.target.closest("a[data-author]");
    if (a) { e.preventDefault(); form.reset(); form.elements.author.value = a.getAttribute("data-author"); run(true); form.elements.author.focus(); return; }
    var y = e.target.closest("a[data-year]");
    if (y) { e.preventDefault(); form.elements.year.value = y.getAttribute("data-year"); run(true); return; }
    if (e.target.id === "spir-clear-inline") { form.reset(); run(true); form.elements.q.focus(); }
  });

  run(false);
})();
