/* Light or dark. The choice stays in this browser, under the name that the administration pages (Filament) also read,
   so one press counts everywhere. Loaded in the head, before anything is drawn: a dark page never flashes white. */
(() => {
  const name = "filament:theme:mode";
  const root = document.documentElement;
  const panel = root.classList.contains("fi");
  const read = () => {
    try { return localStorage.getItem(name) === "dark" ? "dark" : "light"; } catch { return "light"; }
  };
  const show = (theme) => {
    if (panel) window.dispatchEvent(new CustomEvent("theme-changed", { detail: theme }));
    else root.dataset.theme = theme;
  };
  if (!panel) show(read());
  document.addEventListener("click", (event) => {
    if (!event.target.closest(".theme")) return;
    const dark = panel ? root.classList.contains("dark") : root.dataset.theme === "dark";
    const theme = dark ? "light" : "dark";
    show(theme);
    try { localStorage.setItem(name, theme); } catch { /* Storage is switched off: the choice lasts until the next page. */ }
  });
  // Other open tabs follow, and so does a page brought back with the browser's Back button.
  window.addEventListener("storage", (event) => { if (event.key === name) show(read()); });
  window.addEventListener("pageshow", (event) => { if (event.persisted) show(read()); });
})();
