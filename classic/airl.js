/* AIR-L archive and subscribe form (mockup). In WordPress the archive is imported from
   Mailman and kept in sync; the forms talk to Mailman's API behind the scenes. */
(function () {
  var M = window.AIRL || [];
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); }
  function norm(s) { return String(s).toLowerCase(); }

  function render() {
    var q = norm($("airl-q").value.trim());
    var list = M.filter(function (m) { return !q || norm(m.subject + " " + m.author + " " + m.body).indexOf(q) >= 0; });
    $("airl-rows").innerHTML = list.length ? list.map(function (m) {
      return '<tr><td><a class="spir-title" href="airl-message.html?id=' + encodeURIComponent(m.id) + '">' + esc(m.subject) + '</a>' +
        '<span class="spir-authors">' + esc(m.author) + "</span></td><td class=\"meta\">" + esc(m.date) + "</td></tr>";
    }).join("") : '<tr><td colspan="2">No messages match.</td></tr>';
    $("airl-count").textContent = (q ? list.length + " of " + M.length : M.length) + " messages";
  }
  var start = new URLSearchParams(location.search).get("q");
  if (start) $("airl-q").value = start;
  var t;
  $("airl-q").addEventListener("input", function () { clearTimeout(t); t = setTimeout(render, 200); });
  $("airl-search").addEventListener("submit", render);
  render();

  $("airl-sub").addEventListener("submit", function (e) {
    e.preventDefault();
    var email = this.elements.email.value;
    $("airl-sub-msg").textContent = "Almost done: we've sent a confirmation link to " + email + ". (Mockup: nothing was sent.)";
  });
})();
