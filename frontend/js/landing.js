
  //  Zeeshan Dental Clinic — Landing Page Scripts



// ---- Navbar scroll shadow ----
window.addEventListener("scroll", () => {
  document
    .getElementById("navbar")
    .classList.toggle("scrolled", window.scrollY > 20);
});

// ---- Mobile hamburger menu ----
function toggleNav() {
  document.getElementById("navLinks").classList.toggle("open");
}
document.addEventListener("click", (e) => {
  if (!e.target.closest(".navbar")) {
    document.getElementById("navLinks").classList.remove("open");
  }
});

// ---- FAQ accordion ----
function toggleFaq(el) {
  const item = el.parentElement;
  document.querySelectorAll(".faq-item").forEach((i) => {
    if (i !== item) i.classList.remove("open");
  });
  item.classList.toggle("open");
}

// ---- Scroll-reveal animations ----
const observer = new IntersectionObserver(
  (entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting) e.target.classList.add("visible");
    });
  },
  { threshold: 0.1 },
);
document.querySelectorAll(".fade-up").forEach((el) => observer.observe(el));

// ---- Set minimum appointment date to today ----
document.addEventListener("DOMContentLoaded", () => {
  const ad = document.getElementById("ad");
  if (ad) ad.setAttribute("min", new Date().toISOString().split("T")[0]);
});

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

const phoneRx = /^(\+92|0)[0-9]{10}$/;

// ---- Appointment form validation ----
document.getElementById("apptForm").addEventListener("submit", function (e) {
  const today = new Date().toISOString().split("T")[0];
  let ok = true;
  ok = vf("fn", "fn-err", (v) => v.length >= 3 && v.length <= 100) && ok;
  ok = vf("ap", "ap-err", (v) => phoneRx.test(v.replace(/\s/g, ""))) && ok;
  ok = vf("ad", "ad-err", (v) => v && v >= today) && ok;
  ok = vf("at", "at-err", (v) => v !== "") && ok;
  ok = vf("sv", "sv-err", (v) => v !== "") && ok;
  if (!ok) e.preventDefault();
});

// ---- Contact form validation ----
document.getElementById("contactForm").addEventListener("submit", function (e) {
  let ok = true;
  ok = vf("cn", "cn-err", (v) => v.length >= 2 && v.length <= 100) && ok;
  ok = vf("cp", "cp-err", (v) => phoneRx.test(v.replace(/\s/g, ""))) && ok;
  const ce = document.getElementById("ce");
  if (ce && ce.value.trim() !== "")
    ok = vf("ce", "ce-err", (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) && ok;
  ok = vf("cm", "cm-err", (v) => v.length >= 5 && v.length <= 1000) && ok;
  if (!ok) e.preventDefault();
});

// ---- Live validation on blur ----
const rules = {
  fn: (v) => v.length >= 3 && v.length <= 100,
  ap: (v) => phoneRx.test(v.replace(/\s/g, "")),
  cn: (v) => v.length >= 2 && v.length <= 100,
  cp: (v) => phoneRx.test(v.replace(/\s/g, "")),
  cm: (v) => v.length >= 5 && v.length <= 1000,
};
Object.entries(rules).forEach(([id, fn]) => {
  const el = document.getElementById(id);
  if (el) {
    el.addEventListener("blur", () => vf(id, id + "-err", fn));
    el.addEventListener("input", () => {
      if (el.classList.contains("invalid")) vf(id, id + "-err", fn);
    });
  }
});
