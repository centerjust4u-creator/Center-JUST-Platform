/* The mobile menu, and the chosen language of the courses. Everything else on the site works without JavaScript. */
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

/* On the Courses page, choosing another year or term keeps the language chosen last. */
(() => {
  document.querySelectorAll(".course-tabs input").forEach((tab) => tab.addEventListener("change", () => {
    document.querySelectorAll(".filters a").forEach((link) => {
      const url = new URL(link.href);
      url.searchParams.set("language", tab.value);
      link.href = url;
    });
  }));
})();
