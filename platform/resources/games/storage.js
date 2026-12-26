/* Stands in for localStorage and sessionStorage in the closed frame. The page around the frame keeps what is saved. */
(() => {
  const storage = (saved, changed) => {
    const items = new Map(saved);
    const methods = {
      getItem: (key) => items.get(String(key)) ?? null,
      setItem: (key, value) => { items.set(String(key), String(value)); changed(items); },
      removeItem: (key) => { items.delete(String(key)); changed(items); },
      clear: () => { items.clear(); changed(items); },
      key: (index) => [...items.keys()][index] ?? null,
    };
    // Games also write localStorage.best = 5.
    return new Proxy(methods, {
      get: (_, key) => (key === "length" ? items.size : Object.hasOwn(methods, key) ? methods[key] : items.get(key)),
      set: (_, key, value) => { methods.setItem(key, value); return true; },
      deleteProperty: (_, key) => { methods.removeItem(key); return true; },
      has: (_, key) => items.has(key) || key in methods,
    });
  };
  // The page hands over what it kept after the "#". The name of the window remembers it when the game starts itself again.
  let saved = [];
  try {
    window.name ||= decodeURIComponent(location.hash.slice(1));
    saved = Object.entries(JSON.parse(window.name));
  } catch { /* the first time there is nothing */ }
  try { history.replaceState(null, "", location.pathname + location.search); } catch { /* only tidiness */ }
  const local = storage(saved, (items) => {
    window.name = JSON.stringify(Object.fromEntries(items));
    parent.postMessage({ game: window.name }, "*");
  });
  Object.defineProperty(window, "localStorage", { value: local });
  Object.defineProperty(window, "sessionStorage", { value: storage([], () => {}) });
})();
