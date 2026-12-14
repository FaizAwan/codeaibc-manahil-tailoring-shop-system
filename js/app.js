/* StitchPK — app behaviour on top of HTMX:
   - sidebar toggle for mobile
   - highlight the active nav link
   - show flash messages returned by HTMX responses via HX-Trigger */
(function () {
  "use strict";

  /* ----- Mobile sidebar ----- */
  var toggle = document.getElementById("sideToggle");
  if (toggle) {
    toggle.addEventListener("click", function () {
      var open = document.body.classList.toggle("side-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }

  /* ----- Highlight current page in the sidebar ----- */
  var page = location.pathname.split("/").pop() || "dashboard.php";
  document.querySelectorAll("[data-nav]").forEach(function (a) {
    if (a.getAttribute("href") === page) a.classList.add("active");
  });

  /* ----- Toast for HTMX flash events (triggered from PHP fragments) ----- */
  document.body.addEventListener("flash", function (evt) {
    var d = evt.detail || {};
    var el = document.createElement("div");
    el.className = "alert " + (d.type === "error" ? "err" : "ok");
    el.setAttribute("role", "alert");
    el.textContent = d.msg || "Done.";
    var main = document.getElementById("main");
    if (main) main.prepend(el);
    setTimeout(function () { el.remove(); }, 4000);
  });

  /* ----- Simple loading state on HTMX requests ----- */
  document.body.addEventListener("htmx:beforeRequest", function (evt) {
    var src = evt.detail.elt;
    if (src && src.classList && src.classList.contains("btn")) src.classList.add("is-loading");
  });
  document.body.addEventListener("htmx:afterRequest", function (evt) {
    var src = evt.detail.elt;
    if (src && src.classList && src.classList.contains("btn")) src.classList.remove("is-loading");
  });
})();