/* Remembers how far a student has watched. The server decides when a lecture is completed. */
(() => {
  const video = document.querySelector("video[data-save]");
  const anyVideo = document.querySelector(".player video");
  anyVideo?.addEventListener("error", () => { document.getElementById("video-problem").hidden = false; });
  if (!video) return;

  const start = Number(video.dataset.start);
  video.addEventListener("loadedmetadata", () => {
    if (start > 5 && start < video.duration - 10) video.currentTime = start;
  }, { once: true });

  let saved = -1;
  const save = () => {
    const position = Math.floor(video.currentTime);
    if (!Number.isFinite(video.duration) || position === saved || (saved < 0 && position === start)) return;
    saved = position;
    // keepalive lets the last save finish while the page is closing.
    fetch(video.dataset.save, {
      method: "POST",
      keepalive: true,
      headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": video.dataset.token },
      body: JSON.stringify({ position, duration: Math.max(1, Math.floor(video.duration)) }),
    }).then((answer) => {
      // The account was opened on another device: loading the page again explains it.
      if (answer.status === 401) location.reload();
      return answer.ok ? answer.json() : null;
    }).then((answer) => {
      if (!answer?.completed) return;
      document.getElementById("completed").hidden = false;
      document.getElementById("complete")?.remove();
    }).catch(() => { saved = -1; });
  };
  setInterval(() => { if (!video.paused) save(); }, 15000);
  video.addEventListener("pause", save);
  video.addEventListener("ended", save);
  document.addEventListener("visibilitychange", () => { if (document.hidden) save(); });
})();

/* The player: its buttons, full screen, and the student's name moving over the video. */
(() => {
  const box = document.getElementById("player");
  if (!box) return;
  const video = box.querySelector("video");
  const name = box.querySelector(".player-name");
  const part = (what) => box.querySelector(`[data-do=${what}]`);
  const clock = (seconds) => {
    const [hours, minutes, rest] = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, String(Math.floor(seconds % 60)).padStart(2, "0")];
    return hours ? `${hours}:${String(minutes).padStart(2, "0")}:${rest}` : `${minutes}:${rest}`;
  };
  box.querySelectorAll("button").forEach((button) => { button.dataset.off = button.getAttribute("aria-label"); });
  const turn = (what, on) => {
    part(what).classList.toggle("on", on);
    part(what).setAttribute("aria-label", on ? part(what).dataset.on : part(what).dataset.off);
  };

  /* ---------- The name. It jumps inside the picture itself, so that cutting off the black edges does not remove it. ---------- */
  let [across, down] = [0.5, 0.1];
  const place = () => {
    const [width, height] = [video.clientWidth, video.clientHeight];
    const scale = video.videoWidth ? Math.min(width / video.videoWidth, height / video.videoHeight) : 0;
    const [pictureWidth, pictureHeight] = scale ? [video.videoWidth * scale, video.videoHeight * scale] : [width, height];
    const at = (whole, picture, own, where) => (whole - picture) / 2 + Math.max(0, picture - own) * where;
    name.style.transform = `translate(${at(width, pictureWidth, name.offsetWidth, across)}px,${at(height, pictureHeight, name.offsetHeight, down)}px)`;
  };
  const nameIsHidden = () => {
    const style = getComputedStyle(name);
    return !name.isConnected || !name.offsetWidth || style.visibility !== "visible" || Number(style.opacity) < 0.5;
  };
  setInterval(() => {
    [across, down] = [Math.random(), Math.random()];
    place();
    if (!video.paused && nameIsHidden()) video.pause();
  }, 7000);
  new ResizeObserver(place).observe(video);
  video.addEventListener("loadedmetadata", place);
  place();

  /* ---------- Playing ---------- */
  const seek = part("seek");
  let moving = false;
  const toggle = () => { if (video.paused) video.play().catch(() => {}); else video.pause(); };
  const showTime = () => {
    if (!Number.isFinite(video.duration)) return;
    seek.max = Math.floor(video.duration);
    if (!moving) seek.value = video.currentTime;
    const text = `${clock(Number(seek.value))} / ${clock(video.duration)}`;
    box.querySelector(".player-time").textContent = text;
    seek.setAttribute("aria-valuetext", text);
  };
  const jump = (seconds) => { video.currentTime = Math.min(Math.max(video.currentTime + seconds, 0), video.duration || 0); };
  ["loadedmetadata", "durationchange", "timeupdate", "seeked"].forEach((event) => video.addEventListener(event, showTime));
  ["play", "pause"].forEach((event) => video.addEventListener(event, () => turn("play", !video.paused)));
  part("play").addEventListener("click", toggle);
  seek.addEventListener("input", () => { moving = true; showTime(); });
  seek.addEventListener("change", () => { moving = false; video.currentTime = Number(seek.value); });
  part("speed").addEventListener("change", (event) => { video.playbackRate = Number(event.target.value); });
  part("mute").addEventListener("click", () => { video.muted = !video.muted; });
  part("volume").addEventListener("input", (event) => { video.volume = Number(event.target.value); video.muted = video.volume === 0; });
  video.addEventListener("volumechange", () => turn("mute", video.muted));

  /* ---------- Full screen: always the player with the name, never the video alone ---------- */
  const isFull = () => box.classList.contains("full");
  const showFull = () => {
    const real = (document.fullscreenElement ?? document.webkitFullscreenElement) === box;
    box.classList.toggle("full", real || box.classList.contains("filled"));
    turn("full", isFull());
    wake();
    place();
  };
  const fill = (on) => { box.classList.toggle("filled", on); showFull(); };
  const full = async () => {
    if (box.classList.contains("filled")) return fill(false);
    if (isFull()) return (document.exitFullscreen ?? document.webkitExitFullscreen).call(document);
    const ask = box.requestFullscreen ?? box.webkitRequestFullscreen;
    if (!ask) return fill(true);
    try {
      await ask.call(box);
      await screen.orientation?.lock?.("landscape").catch(() => {});
    } catch { fill(true); }
  };
  part("full").addEventListener("click", full);
  ["fullscreenchange", "webkitfullscreenchange"].forEach((event) => document.addEventListener(event, showFull));

  /* ---------- The buttons go away while a full screen video plays ---------- */
  let timer = null;
  function wake() {
    box.classList.remove("idle");
    clearTimeout(timer);
    timer = setTimeout(() => { if (isFull() && !video.paused) box.classList.add("idle"); }, 3000);
  }
  let wasIdle = false;
  box.addEventListener("pointerdown", () => { wasIdle = box.classList.contains("idle"); wake(); });
  box.addEventListener("pointermove", wake);
  ["play", "pause"].forEach((event) => video.addEventListener(event, wake));
  // On a phone the first tap only brings the buttons back.
  video.addEventListener("click", () => { if (!wasIdle) toggle(); });
  box.addEventListener("contextmenu", (event) => event.preventDefault());

  document.addEventListener("keydown", (event) => {
    if (event.ctrlKey || event.metaKey || event.altKey) return;
    if (event.key === "Escape" && box.classList.contains("filled")) { fill(false); return; }
    const free = event.target === document.body || event.target === box;
    if (!free && !(box.contains(event.target) && event.target.matches("button"))) return;
    const does = { ArrowLeft: () => jump(-10), ArrowRight: () => jump(10), f: full, k: toggle, m: () => { video.muted = !video.muted; } };
    if (free) does[" "] = toggle;
    if (!does[event.key]) return;
    event.preventDefault();
    wake();
    does[event.key]();
  });
  showTime();
})();

/* A game in its closed frame. It cannot reach this page; it only sends the text it wants to keep, such as a best score. */
(() => {
  const box = document.getElementById("game");
  if (!box) return;
  const frame = box.querySelector("iframe");
  const key = box.dataset.saved;
  window.addEventListener("message", (event) => {
    const text = event.data?.game;
    if (event.source !== frame.contentWindow || typeof text !== "string" || text.length > 200000) return;
    try { localStorage.setItem(key, text); } catch { /* no room: the game goes on without it */ }
  });
  // The keys work at once, without a click into the game first.
  frame.addEventListener("load", () => { if (document.activeElement === document.body) frame.focus({ preventScroll: true }); });
  let kept = "";
  try { kept = localStorage.getItem(key) ?? ""; } catch { /* nothing kept */ }
  // What follows the "#" stays in the browser and is not sent to the server.
  frame.src = `${frame.dataset.src}#${encodeURIComponent(kept)}`;

  const button = document.getElementById("game-full");
  const label = button.querySelector("span");
  const off = label.textContent;
  const show = () => {
    const full = (document.fullscreenElement ?? document.webkitFullscreenElement) === box || box.classList.contains("filled");
    box.classList.toggle("full", full);
    label.textContent = full ? button.dataset.on : off;
  };
  // An iPhone has no full screen for pages: the game covers the page instead.
  const fill = (on) => { box.classList.toggle("filled", on); show(); };
  button.addEventListener("click", async () => {
    if (box.classList.contains("filled")) fill(false);
    else if (box.classList.contains("full")) (document.exitFullscreen ?? document.webkitExitFullscreen).call(document);
    else {
      const ask = box.requestFullscreen ?? box.webkitRequestFullscreen;
      try { if (ask) await ask.call(box); else fill(true); } catch { fill(true); }
    }
    frame.focus({ preventScroll: true });
  });
  ["fullscreenchange", "webkitfullscreenchange"].forEach((event) => document.addEventListener(event, show));
})();

/* Paying for a course: copy buttons, and one press of the send button is enough. */
(() => {
  if (navigator.clipboard) {
    document.querySelectorAll("[data-copy]").forEach((button) => {
      const label = button.innerHTML;
      button.hidden = false;
      button.addEventListener("click", () => navigator.clipboard.writeText(button.dataset.copy).then(() => {
        button.textContent = button.dataset.done;
        setTimeout(() => { button.innerHTML = label; }, 2000);
      }).catch(() => {}));
    });
  }
  const form = document.querySelector("form[data-busy]");
  if (!form) return;
  const send = form.querySelector("[type=submit]");
  const label = send.textContent;
  form.addEventListener("submit", () => { send.disabled = true; send.textContent = form.dataset.busy; });
  // The browser may show this page again, exactly as it was left, when the student goes back.
  window.addEventListener("pageshow", () => { send.disabled = false; send.textContent = label; });
})();
