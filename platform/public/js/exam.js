/* Taking an exam: one question at a time, the clock, and saving. The server keeps the real time and has the last word. */
(() => {
  const form = document.getElementById("paper");
  const words = JSON.parse(form.dataset.words);
  const $ = (id) => document.getElementById(id);
  const questions = [...form.querySelectorAll(".paper-question")];
  const preview = !form.dataset.save;
  const store = `exam-${form.dataset.attempt}`;
  let current = 0;
  let finished = false;

  /* ---------- Answers ---------- */
  const read = (question) => {
    const chosen = [...question.querySelectorAll(".choices input:checked")].map((input) => input.value);
    const selects = [...question.querySelectorAll("select")];
    const text = question.querySelector("input[type=text],textarea");
    let response = null;
    if (text) response = text.value;
    else if (selects.length) response = Object.fromEntries(selects.filter((select) => select.value).map((select) => [select.dataset.item, select.value]));
    else response = question.querySelector(".choices input[type=checkbox]") ? chosen : chosen[0] ?? null;
    return { response, marked: question.querySelector("[data-mark]").checked };
  };
  const isAnswered = ({ response }) => typeof response === "string" ? response.trim() !== "" : response !== null && Object.keys(response).length > 0;
  // A matching question counts as answered only when every item has its match.
  const isComplete = (question) => isAnswered(read(question)) && [...question.querySelectorAll("select")].every((select) => select.value);
  const write = (question, { response, marked }) => {
    const text = question.querySelector("input[type=text],textarea");
    if (text) text.value = response ?? "";
    question.querySelectorAll("select").forEach((select) => { select.value = response?.[select.dataset.item] ?? ""; });
    question.querySelectorAll(".choices input").forEach((input) => { input.checked = [response ?? []].flat().includes(input.value); });
    question.querySelector("[data-mark]").checked = marked;
  };

  /* ---------- Moving between questions ---------- */
  const paint = (index) => {
    const answer = read(questions[index]);
    const link = form.querySelector(`[data-go="${index + 1}"]`);
    link.classList.toggle("done", isComplete(questions[index]));
    link.classList.toggle("flagged", answer.marked);
    questions[index].querySelector("[data-clear]").hidden = !isAnswered(answer);
  };
  const show = (index, focus = true) => {
    current = Math.min(Math.max(index, 0), questions.length - 1);
    questions.forEach((question, place) => { question.hidden = place !== current; });
    form.querySelectorAll("[data-go]").forEach((link, place) => {
      if (place === current) link.setAttribute("aria-current", "true"); else link.removeAttribute("aria-current");
    });
    $("previous").hidden = current === 0;
    $("next").hidden = current === questions.length - 1;
    if (!focus) return;
    questions[current].focus({ preventScroll: true });
    window.scrollTo({ top: 0 });
  };
  $("previous").addEventListener("click", () => show(current - 1));
  $("next").addEventListener("click", () => show(current + 1));
  form.querySelectorAll("[data-go]").forEach((link) => link.addEventListener("click", (event) => {
    event.preventDefault();
    show(Number(link.dataset.go) - 1);
  }));

  /* ---------- The clock: counted from the server's remaining time, never from this device's date ---------- */
  let left = Number(form.dataset.left);
  let since = performance.now();
  let shown = Infinity;
  const remaining = () => Math.max(0, left - (performance.now() - since) / 1000);
  const setTime = (seconds) => { left = seconds; since = performance.now(); };
  const tick = () => {
    const seconds = Math.ceil(remaining());
    $("clock").textContent = `${Math.floor(seconds / 3600)}:${String(Math.floor(seconds / 60) % 60).padStart(2, "0")}:${String(seconds % 60).padStart(2, "0")}`;
    form.classList.toggle("hurry", seconds <= 300);
    if (seconds <= 300 && shown > 300) $("announce").textContent = words.fiveMinutes;
    if (seconds <= 60 && shown > 60) $("announce").textContent = words.oneMinute;
    shown = seconds;
    if (seconds === 0 && !preview && !finished) handIn(true);
  };

  /* ---------- Saving. What is not yet on the server is also kept on this device, so a reload loses nothing. ---------- */
  const waiting = new Map();
  let sending = null;
  let timer = null;
  const state = (text, bad = false) => {
    $("saved").textContent = text;
    $("saved").classList.toggle("bad", bad);
  };
  const problem = (text) => {
    $("problem").textContent = text ?? "";
    $("problem").hidden = !text;
  };
  const keep = () => {
    try {
      if (waiting.size) localStorage.setItem(store, JSON.stringify([...waiting]));
      else localStorage.removeItem(store);
    } catch { /* A full or blocked storage only loses the extra copy. */ }
  };
  const post = async (url, body) => {
    const stop = new AbortController();
    const limit = setTimeout(() => stop.abort(), 15000);
    try {
      const answer = await fetch(url, {
        method: "POST",
        signal: stop.signal,
        headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": form.dataset.token },
        body: JSON.stringify(body),
      });
      if (answer.status === 401 || answer.status === 419) throw new Error("signed-out");
      if (!answer.ok) throw new Error("failed");
      return await answer.json();
    } finally {
      clearTimeout(limit);
    }
  };
  const later = (delay) => {
    clearTimeout(timer);
    timer = setTimeout(save, delay);
  };
  const save = () => {
    clearTimeout(timer);
    if (preview || finished || sending) return sending;
    const batch = new Map(waiting);
    if (batch.size) state(words.saving);
    sending = post(form.dataset.save, { answers: Object.fromEntries(batch) }).then((answer) => {
      setTime(answer.left);
      if (answer.ended) {
        // Handed in by the clock or on another device.
        leave(location.href);
        return;
      }
      // An answer changed again during the sending stays in the line.
      batch.forEach((value, id) => { if (waiting.get(id) === value) waiting.delete(id); });
      keep();
      problem(null);
      state(words.saved);
      later(waiting.size ? 300 : 30000);
    }).catch((error) => {
      state("");
      problem(error.message === "signed-out" ? words.signedOut : words.offline);
      later(5000);
    }).finally(() => { sending = null; });
    return sending;
  };
  const changed = (question, delay) => {
    paint(questions.indexOf(question));
    if (preview) return;
    waiting.set(question.dataset.answer, read(question));
    keep();
    if (!sending) later(delay);
  };
  form.addEventListener("input", (event) => {
    const question = event.target.closest(".paper-question");
    if (question) changed(question, event.target.matches("textarea,input[type=text]") ? 1500 : 300);
  });
  form.addEventListener("click", (event) => {
    const button = event.target.closest("[data-clear]");
    if (!button) return;
    const question = button.closest(".paper-question");
    write(question, { response: null, marked: question.querySelector("[data-mark]").checked });
    changed(question, 300);
    question.focus({ preventScroll: true });
  });

  /* ---------- Handing in ---------- */
  const leave = (url) => {
    finished = true;
    clearTimeout(timer);
    waiting.clear();
    keep();
    location.replace(url);
  };
  const handIn = async (byClock = false) => {
    if (finished || preview) return;
    finished = true;
    clearTimeout(timer);
    $("confirm").close();
    form.querySelectorAll("fieldset,.paper-steps button").forEach((part) => { part.disabled = true; });
    if (byClock) problem(words.over);
    await sending;
    for (let attempt = 0; ; attempt++) {
      try {
        const { url } = await post(form.action, { answers: Object.fromEntries(waiting) });
        leave(url);
        return;
      } catch (error) {
        const over = remaining() === 0;
        problem(error.message === "signed-out" ? words.signedOut : over ? words.overOffline : words.failed);
        await new Promise((resolve) => { setTimeout(resolve, 4000); });
      }
    }
  };
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    if (preview) return;
    const list = (test) => questions.map((question, index) => (test(question) ? index + 1 : null)).filter(Boolean).join(words.comma);
    const open = list((question) => !isComplete(question));
    const flagged = list((question) => read(question).marked);
    $("confirm-text").textContent = open ? words.unanswered.replace(":numbers", open) : words.complete;
    $("confirm-flagged").textContent = flagged ? words.flagged.replace(":numbers", flagged) : "";
    $("confirm").showModal();
  });
  $("back").addEventListener("click", () => $("confirm").close());
  $("submit").addEventListener("click", () => handIn());

  /* ---------- Start ---------- */
  // Enter in a short answer goes to the next question instead of handing in the exam.
  form.addEventListener("keydown", (event) => {
    if (event.key !== "Enter" || !event.target.matches("input")) return;
    event.preventDefault();
    if (event.target.matches("[type=text]")) show(current + 1);
  });
  if (!preview) {
    try {
      new Map(JSON.parse(localStorage.getItem(store) ?? "[]")).forEach((answer, id) => {
        const question = questions.find((one) => one.dataset.answer === id);
        if (!question) return;
        write(question, answer);
        waiting.set(id, read(question));
      });
    } catch { /* Nothing kept, or not readable. */ }
    addEventListener("beforeunload", (event) => { if (waiting.size && !finished) event.preventDefault(); });
    addEventListener("online", save);
    // A phone may have slept: ask the server for the time again. A page brought back from memory is loaded anew.
    document.addEventListener("visibilitychange", () => { if (!document.hidden) save(); });
    addEventListener("pageshow", (event) => { if (event.persisted) location.reload(); });
    if (waiting.size) save(); else later(30000);
  }
  questions.forEach((_, index) => paint(index));
  form.classList.add("stepwise");
  show(Number(/^#q(\d+)$/.exec(location.hash)?.[1] ?? 1) - 1, false);
  tick();
  setInterval(tick, 500);
})();
