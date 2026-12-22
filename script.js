/* CENTER JUST public website
   Every English text in index.html carries its Arabic version in data-ar.
   To change wording, edit both in index.html; nothing here needs to change. */
(() => {
  const EMAIL = "info@centerjust.com";
  const $ = (selector) => document.querySelector(selector);
  const all = (selector) => [...document.querySelectorAll(selector)];
  const root = document.documentElement;

  /* ---------- Language ---------- */
  const texts = all("[data-ar]").map((el) => ({ el, en: el.textContent, ar: el.dataset.ar }));
  const attributes = [
    ...all("[data-ar-label]").map((el) => ({ el, name: "aria-label", en: el.getAttribute("aria-label"), ar: el.dataset.arLabel })),
    ...all("[data-ar-alt]").map((el) => ({ el, name: "alt", en: el.alt, ar: el.dataset.arAlt })),
  ];
  const titles = { en: document.title, ar: "CENTER JUST | مركز التعليم القانوني" };
  const messages = {
    opened: {
      en: "Your email app should open now. If it does not, use “Copy message instead”.",
      ar: "من المفترض أن يفتح تطبيق البريد الآن. إذا لم يفتح، استخدم «نسخ الرسالة بدلاً من ذلك».",
    },
    copied: {
      en: `Copied. Paste it into an email to ${EMAIL}.`,
      ar: `تم النسخ. الصق الرسالة في بريد إلى ${EMAIL}.`,
    },
    failed: {
      en: `Copying did not work here. Please write to ${EMAIL}.`,
      ar: `تعذر النسخ هنا. من فضلك راسلنا على ${EMAIL}.`,
    },
  };
  let lang = "en";
  let statusKey = "";

  const showStatus = (key) => {
    statusKey = key;
    $("#status").textContent = key ? messages[key][lang] : "";
  };

  const setLanguage = (next) => {
    lang = next;
    root.lang = lang;
    root.dir = lang === "ar" ? "rtl" : "ltr";
    document.title = titles[lang];
    texts.forEach((t) => { t.el.textContent = t[lang]; });
    attributes.forEach((a) => a.el.setAttribute(a.name, a[lang]));
    $("#lang").textContent = lang === "en" ? "العربية" : "English";
    $("#lang").lang = lang === "en" ? "ar" : "en";
    showStatus(statusKey);
  };

  /* Private browsing can block storage, so a failure here is ignored. */
  const remember = (value) => { try { localStorage.setItem("cj-lang", value); } catch { /* not saved */ } };
  const remembered = () => { try { return localStorage.getItem("cj-lang"); } catch { return null; } };

  $("#lang").addEventListener("click", () => {
    setLanguage(lang === "en" ? "ar" : "en");
    remember(lang);
  });
  const requested = new URLSearchParams(location.search).get("lang") || remembered();
  if (requested === "ar") setLanguage("ar");

  /* ---------- Mobile menu ---------- */
  const setMenu = (open) => {
    $("#nav").classList.toggle("open", open);
    $("#menu").setAttribute("aria-expanded", String(open));
  };
  $("#menu").addEventListener("click", () => setMenu(!$("#nav").classList.contains("open")));
  $("#nav").addEventListener("click", (event) => { if (event.target.closest("a")) setMenu(false); });
  document.addEventListener("click", (event) => { if (!event.target.closest(".site-header")) setMenu(false); });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && $("#nav").classList.contains("open")) {
      setMenu(false);
      $("#menu").focus();
    }
  });

  /* ---------- Courses by academic year ---------- */
  const filterCourses = (year) => {
    all("[data-filter]").forEach((b) => b.setAttribute("aria-pressed", String(b.dataset.filter === year)));
    all(".courses article").forEach((card) => { card.hidden = year !== "all" && card.dataset.year !== year; });
  };
  all("[data-filter]").forEach((b) => b.addEventListener("click", () => filterCourses(b.dataset.filter)));
  all("[data-year-link]").forEach((a) => a.addEventListener("click", () => filterCourses(a.dataset.yearLink)));

  /* "Ask about this course" fills in the form below. */
  all("[data-ask]").forEach((a) => a.addEventListener("click", () => {
    const card = a.closest("article");
    $("#year-select").value = card.dataset.year;
    $("#course").value = card.classList.contains("ask-card") ? "" : card.querySelector("h3").textContent;
    showError("year-select", false);
  }));

  /* ---------- Registration and contact form ---------- */
  const toWesternDigits = (s) => s
    .replace(/[٠-٩]/g, (d) => d.charCodeAt(0) - 0x0660)
    .replace(/[۰-۹]/g, (d) => d.charCodeAt(0) - 0x06f0);
  const checks = {
    "name": (v) => v !== "",
    "phone": (v) => /^\+?[\d\s()-]+$/.test(v) && v.replace(/\D/g, "").length >= 8,
    "year-select": (v) => v !== "",
  };
  const value = (id) => {
    const v = $("#" + id).value.trim();
    return id === "phone" ? toWesternDigits(v) : v;
  };
  function showError(id, bad) {
    $(`#${id}-error`).hidden = !bad;
    $("#" + id).setAttribute("aria-invalid", String(bad));
  }
  const formIsValid = () => {
    const bad = Object.keys(checks).filter((id) => {
      const wrong = !checks[id](value(id));
      showError(id, wrong);
      return wrong;
    });
    if (bad.length) $("#" + bad[0]).focus();
    return bad.length === 0;
  };
  Object.keys(checks).forEach((id) => $("#" + id).addEventListener("input", () => {
    if (checks[id](value(id))) showError(id, false);
  }));

  const buildMessage = () => {
    const label = (id) => $(`label[for="${id}"]`).textContent.replace(/\s*\(.*\)/, "");
    const lines = [
      `${label("name")}: ${value("name")}`,
      `${label("phone")}: ${value("phone")}`,
      `${label("year-select")}: ${$("#year-select").selectedOptions[0].textContent}`,
    ];
    if (value("course")) lines.push(`${label("course")}: ${value("course")}`);
    if (value("message")) lines.push("", value("message"));
    return lines.join("\r\n");
  };

  $("#form").addEventListener("submit", (event) => {
    event.preventDefault();
    showStatus("");
    if (!formIsValid()) return;
    const subject = `${lang === "en" ? "Registration inquiry" : "استفسار تسجيل"} - ${value("name")}`;
    location.href = `mailto:${EMAIL}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(buildMessage())}`;
    showStatus("opened");
  });

  $("#copy").addEventListener("click", async () => {
    showStatus("");
    if (!formIsValid()) return;
    try {
      await navigator.clipboard.writeText(buildMessage());
      showStatus("copied");
    } catch {
      showStatus("failed");
    }
  });

  $("#year").textContent = new Date().getFullYear();
})();
