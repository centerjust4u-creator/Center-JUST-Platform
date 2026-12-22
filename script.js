/* CENTER JUST public website
   Every English text in the pages carries its Arabic version in data-ar.
   The pages are written by tools/build.py; wording is changed there. */
(() => {
  const EMAIL = document.documentElement.dataset.email;
  const $ = (selector) => document.querySelector(selector);
  const all = (selector) => [...document.querySelectorAll(selector)];
  const root = document.documentElement;

  /* ---------- Language ---------- */
  const texts = all("[data-ar]").map((el) => ({ el, en: el.textContent, ar: el.dataset.ar }));
  const attributes = [
    ...all("[data-ar-label]").map((el) => ({ el, name: "aria-label", en: el.getAttribute("aria-label"), ar: el.dataset.arLabel })),
    ...all("[data-ar-alt]").map((el) => ({ el, name: "alt", en: el.alt, ar: el.dataset.arAlt })),
  ];
  const titles = { en: document.title, ar: root.dataset.titleAr };
  const messages = {
    whatsapp: {
      en: "WhatsApp is opening. Your message is sent only when you press Send there.",
      ar: "يتم فتح WhatsApp. لا تُرسل رسالتك إلا عندما تضغط إرسال هناك.",
    },
    gmail: {
      en: "Gmail is opening in a new tab. Your message is sent only when you press Send there.",
      ar: "يتم فتح Gmail في نافذة جديدة. لا تُرسل رسالتك إلا عندما تضغط إرسال هناك.",
    },
    app: {
      en: "Your email app should open now. Your message is sent only when you press Send there. If nothing opens, choose another button.",
      ar: "من المفترض أن يفتح تطبيق البريد الآن. لا تُرسل رسالتك إلا عندما تضغط إرسال هناك. إذا لم يفتح شيء، اختر زراً آخر.",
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
    if ($("#status")) $("#status").textContent = key ? messages[key][lang] : "";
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
  const params = new URLSearchParams(location.search);
  if (params.has("lang")) remember(params.get("lang") === "ar" ? "ar" : "en");
  if ((params.get("lang") || remembered()) === "ar") setLanguage("ar");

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
  if ($("[data-filter]")) {
    const filterCourses = (year) => {
      all("[data-filter]").forEach((b) => b.setAttribute("aria-pressed", String(b.dataset.filter === year)));
      all(".courses article").forEach((card) => { card.hidden = year !== "all" && card.dataset.year !== year; });
    };
    all("[data-filter]").forEach((b) => b.addEventListener("click", () => filterCourses(b.dataset.filter)));
    if (/^[1-4]$/.test(params.get("year"))) filterCourses(params.get("year"));
  }

  /* ---------- Registration and contact forms ---------- */
  if ($("#form")) setUpForm($("#form"));

  function setUpForm(form) {
    const year = $("#year-select");
    const course = $("#course");
    const courses = [...course.options].slice(1);

    /* Only the chosen year's courses are offered. */
    const matchCourses = () => {
      const fits = (option) => !year.value || option.dataset.year === year.value;
      const chosen = course.value && fits(course.selectedOptions[0]) ? course.value : "";
      course.replaceChildren(course.options[0], ...courses.filter(fits));
      course.value = chosen;
    };
    year.addEventListener("change", matchCourses);
    course.addEventListener("change", () => {
      if (!course.value || year.value) return;
      year.value = course.selectedOptions[0].dataset.year;
      matchCourses();
      showError(year, false);
    });

    /* Links such as register.html?course=ai-law arrive with the choice made. */
    const choose = (select, wanted) => {
      if (select && [...select.options].some((o) => o.value === wanted)) select.value = wanted;
    };
    choose(year, params.get("year"));
    choose(course, params.get("course"));
    choose($("#topic"), params.get("topic"));
    if (course.value) year.value = course.selectedOptions[0].dataset.year;
    matchCourses();

    const toWesternDigits = (s) => s
      .replace(/[٠-٩]/g, (d) => d.charCodeAt(0) - 0x0660)
      .replace(/[۰-۹]/g, (d) => d.charCodeAt(0) - 0x06f0);
    const checks = {
      filled: (v) => v !== "",
      phone: (v) => /^\+?[\d\s()-]+$/.test(v) && v.replace(/\D/g, "").length >= 8,
      email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v),
    };
    const valueOf = (el) => (el.type === "tel" ? toWesternDigits(el.value.trim()) : el.value.trim());
    const passes = (el) => checks[el.dataset.check](valueOf(el));
    const checked = [...form.querySelectorAll("[data-check]")];

    function showError(el, bad) {
      const error = $(`#${el.id}-error`);
      if (!error) return;
      error.hidden = !bad;
      el.setAttribute("aria-invalid", String(bad));
    }
    checked.forEach((el) => el.addEventListener("input", () => { if (passes(el)) showError(el, false); }));
    const formIsValid = () => {
      const bad = checked.filter((el) => {
        const wrong = !passes(el);
        showError(el, wrong);
        return wrong;
      });
      if (bad.length) bad[0].focus();
      return bad.length === 0;
    };

    /* One "Label: answer" line for every field that was filled in. */
    const buildMessage = () => [...form.querySelectorAll("input, select, textarea")]
      .filter((el) => valueOf(el) !== "")
      .map((el) => {
        const label = form.querySelector(`label[for="${el.id}"]`).textContent.replace(/\s*\(.*\)/, "").replace(/[?؟]$/, "");
        return `${label}: ${el.tagName === "SELECT" ? el.selectedOptions[0].textContent : valueOf(el)}`;
      })
      .join("\r\n");

    const openTab = (url) => { if (!window.open(url, "_blank")) location.href = url; };
    form.addEventListener("submit", (event) => {
      event.preventDefault();
      showStatus("");
      if (!formIsValid()) return;
      /* Pressing Enter picks the first button, which may be one that phones do not show. */
      const button = event.submitter;
      const way = button && button.offsetParent ? button.value : "app";
      const name = lang === "en" ? form.dataset.subject : form.dataset.subjectAr;
      const subject = encodeURIComponent(`${name} - ${valueOf($("#name"))}`);
      const body = encodeURIComponent(buildMessage());
      if (way === "whatsapp") openTab(`https://wa.me/${root.dataset.whatsapp}?text=${body}`);
      else if (way === "gmail") openTab(`https://mail.google.com/mail/?view=cm&fs=1&to=${encodeURIComponent(EMAIL)}&su=${subject}&body=${body}`);
      else location.href = `mailto:${EMAIL}?subject=${subject}&body=${body}`;
      showStatus(way);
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
  }

  $("#year").textContent = new Date().getFullYear();
})();
