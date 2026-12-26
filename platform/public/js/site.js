/* The mobile menu, the chosen language of the courses, and the eye that shows a password. Everything else on the site works without JavaScript. */
(() => {
  const nav = document.getElementById("nav");
  const menu = document.getElementById("menu");
  if (!menu) return;
  const setMenu = (open) => {
    nav.classList.toggle("open", open);
    menu.setAttribute("aria-expanded", String(open));
  };
  menu.addEventListener("click", () => setMenu(!nav.classList.contains("open")));
  document.addEventListener("click", (event) => { if (!event.target.closest(".site-header")) setMenu(false); });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && nav.classList.contains("open")) {
      setMenu(false);
      menu.focus();
    }
  });
})();

/* The English and Arabic tabs. The style sheet shows the chosen one; this does it in browsers too old for that (no :has).
   On the Courses page, choosing another year or term keeps the language chosen last. */
(() => {
  const old = !window.CSS?.supports?.("selector(:has(a))");
  document.querySelectorAll(".course-tabs input").forEach((tab) => {
    const show = () => {
      if (old && tab.checked) tab.closest(".by-language").querySelectorAll("[class^=taught-in]").forEach((part) => { part.hidden = part.className !== `taught-in-${tab.value}`; });
    };
    show();
    tab.addEventListener("change", () => {
      show();
      document.querySelectorAll(".filters a").forEach((link) => {
        const url = new URL(link.href);
        url.searchParams.set("language", tab.value);
        link.href = url;
      });
    });
  });
})();

/* The eye in a password box. The password is hidden again before the form is sent, so that browsers do not keep it as ordinary text. */
document.querySelectorAll(".reveal").forEach((eye) => {
  const box = document.getElementById(eye.getAttribute("aria-controls"));
  const show = eye.title;
  const set = (shown) => {
    box.type = shown ? "text" : "password";
    box.spellcheck = false;
    box.autocapitalize = "none";
    eye.setAttribute("aria-pressed", String(shown));
    eye.title = shown ? eye.dataset.hide : show;
  };
  eye.hidden = false;
  eye.addEventListener("click", () => set(box.type === "password"));
  box.form.addEventListener("submit", () => set(false));
});
