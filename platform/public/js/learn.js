/* Remembers how far a student has watched. The server decides when a lecture is completed. */
(() => {
  const video = document.querySelector("video[data-save]");
  const anyVideo = document.querySelector("video.player");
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
    }).then((answer) => (answer.ok ? answer.json() : null)).then((answer) => {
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
