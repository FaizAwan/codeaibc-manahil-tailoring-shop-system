/* StitchPK — public site behaviour: mobile menu + contact form
   validation with friendly success/error messages. No libraries. */
(function () {
  "use strict";

  /* ----- Mobile navigation toggle ----- */
  var toggle = document.getElementById("navToggle");
  if (toggle) {
    toggle.addEventListener("click", function () {
      var open = document.body.classList.toggle("nav-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }

  /* ----- Contact form: client-side validation + AJAX submit ----- */
  var form = document.getElementById("contactForm");
  if (!form) return;
  var status = document.getElementById("formStatus");
  var submitBtn = document.getElementById("contactSubmit");

  function setError(name, msg) {
    var el = form.querySelector('[data-error-for="' + name + '"]');
    var input = form.elements[name];
    if (!el || !input) return;
    if (msg) {
      el.textContent = msg; el.hidden = false;
      input.setAttribute("aria-invalid", "true");
    } else {
      el.hidden = true;
      input.removeAttribute("aria-invalid");
    }
  }

  function validate() {
    var ok = true;
    var name = form.elements.name.value.trim();
    var email = form.elements.email.value.trim();
    var message = form.elements.message.value.trim();
    var phone = form.elements.phone.value.trim();
    setError("name", name.length >= 2 ? "" : "Please enter your name (at least 2 characters).");
    setError("email", /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? "" : "Please enter a valid email address.");
    setError("phone", phone === "" || /^[0-9+\-\s]{7,20}$/.test(phone) ? "" : "Please enter a valid phone number.");
    setError("message", message.length >= 10 ? "" : "Please write a message of at least 10 characters.");
    ok = !form.querySelector('[aria-invalid="true"]');
    return ok;
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    status.textContent = "";
    status.className = "form-status";
    if (!validate()) {
      status.textContent = "Please fix the errors above.";
      status.classList.add("err");
      return;
    }
    submitBtn.disabled = true;
    status.textContent = "Sending…";
    fetch(form.action, {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded", "X-Requested-With": "fetch" },
      body: new URLSearchParams(new FormData(form)).toString()
    })
      .then(function (res) { return res.json().catch(function () { return { ok: false, message: "Unexpected server response." }; }); })
      .then(function (data) {
        if (data.ok) {
          status.textContent = data.message || "Message sent! We will reply soon.";
          status.classList.add("ok");
          form.reset();
        } else {
          status.textContent = data.message || "Sorry, the message could not be sent.";
          status.classList.add("err");
        }
      })
      .catch(function () {
        // Backend not running (static preview): show a demo confirmation.
        status.textContent = "Demo mode: your message was validated successfully. Run the PHP backend (contact.php) to store it in MySQL.";
        status.classList.add("ok");
        form.reset();
      })
      .finally(function () { submitBtn.disabled = false; });
  });
})();