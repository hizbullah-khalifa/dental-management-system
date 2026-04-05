
  //  Zeeshan Dental Clinic — Login Page Scripts



// ---- Toggle password visibility ----
function togglePw() {
  const p = document.getElementById("password");
  const i = document.getElementById("togglePw");
  if (p.type === "password") {
    p.type = "text";
    i.classList.replace("fa-eye", "fa-eye-slash");
  } else {
    p.type = "password";
    i.classList.replace("fa-eye-slash", "fa-eye");
  }
}

// ---- Form validation helper ----
function vf(id, errId, fn) {
  const el = document.getElementById(id),
    err = document.getElementById(errId);
  if (!el || !err) return true;
  const ok = fn(el.value.trim());
  el.classList.toggle("invalid", !ok);
  err.classList.toggle("show", !ok);
  return ok;
}

// ---- Login form validation ----
document.getElementById("loginForm").addEventListener("submit", function (e) {
  let ok = true;
  ok =
    vf("email", "email-err", (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) && ok;
  ok = vf("password", "pw-err", (v) => v.length >= 6) && ok;
  if (!ok) e.preventDefault();
});

// ---- Live blur validation ----
["email", "password"].forEach((id) => {
  const el = document.getElementById(id);
  if (el) {
    el.addEventListener("blur", () => {
      if (id === "email")
        vf(id, id + "-err", (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v));
      if (id === "password") vf(id, "pw-err", (v) => v.length >= 6);
    });
  }
});
