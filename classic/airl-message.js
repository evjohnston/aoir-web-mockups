/* One AIR-L message (mockup). */
(function () {
  var M = window.AIRL || [];
  var id = new URLSearchParams(location.search).get("id");
  var i = M.findIndex(function (m) { return m.id === id; });
  var m = M[i];
  var $ = function (x) { return document.getElementById(x); };
  if (!m) { $("msg-subject").textContent = "Message not found"; return; }
  document.title = m.subject + " · AIR-L · AoIR";
  $("msg-subject").textContent = m.subject;
  $("msg-meta").textContent = m.author + " · " + m.date + ", " + m.time + " UTC";
  $("msg-body").textContent = m.body;
  var reply = "mailto:air-l@lists.aoir.org?subject=" + encodeURIComponent("Re: " + m.subject);
  $("msg-reply").href = reply;
  var prev = M[i + 1], next = M[i - 1];
  $("msg-nav").innerHTML =
    (next ? '<a href="airl-message.html?id=' + encodeURIComponent(next.id) + '">Newer message</a>' : "<span></span>") +
    (prev ? '<a href="airl-message.html?id=' + encodeURIComponent(prev.id) + '">Older message</a>' : "");
})();
