/* Sends a lecture video to VideoUploadController in small pieces, and goes on by itself after a lost connection. */
window.videoUpload = ({ startUrl, pieceUrl, token, maxBytes, messages, state }) => ({
  state,
  busy: false,
  percent: 0,
  name: "",
  problem: "",
  waiting: false,
  stopped: false,

  init() {
    this.warn = (event) => { if (this.busy) event.preventDefault(); };
    window.addEventListener("beforeunload", this.warn);
  },
  destroy() {
    this.stopped = true;
    window.removeEventListener("beforeunload", this.warn);
  },

  async choose(event) {
    const file = event.target.files[0];
    event.target.value = "";
    if (!file || this.busy) return;
    Object.assign(this, { problem: "", name: file.name, percent: 0, state: null });
    if (!/\.(mp4|webm)$/i.test(file.name)) { this.problem = messages.type; return; }
    if (file.size > maxBytes) { this.problem = messages.size; return; }
    this.busy = true;
    try {
      await this.send(file);
    } catch (error) {
      this.problem = messages[error.message] ?? messages.failed;
    }
    this.busy = false;
    this.waiting = false;
  },

  async send(file) {
    const duration = await this.duration(file);
    const start = await this.ask(startUrl, "POST", JSON.stringify({ name: file.name, size: file.size, duration }), "application/json");
    let sent = start.received;
    while (sent < file.size) {
      this.percent = Math.floor((100 * sent) / file.size);
      const url = `${pieceUrl.replace("VIDEO", start.id)}?from=${sent}`;
      sent = (await this.ask(url, "PUT", file.slice(sent, sent + start.piece), "application/octet-stream")).received;
    }
    this.percent = 100;
    this.state = start.id;
  },

  /* Tries again for about ten minutes when the connection or the server is away. */
  async ask(url, method, body, type) {
    for (let attempt = 0; ; attempt++) {
      if (this.stopped) throw new Error("stopped");
      let answer = null;
      try {
        answer = await fetch(url, { method, body, headers: { "Content-Type": type, Accept: "application/json", "X-CSRF-TOKEN": token } });
      } catch { /* No connection: wait and try again. */ }
      // 409: the server already has another amount, and says how much.
      if (answer && (answer.ok || answer.status === 409)) { this.waiting = false; return answer.json(); }
      if (answer?.status === 422) throw new Error("type");
      if (answer?.status === 507) throw new Error("space");
      if (answer && [401, 403, 419].includes(answer.status)) throw new Error("signin");
      if (attempt === 40) throw new Error("failed");
      this.waiting = true;
      await new Promise((resolve) => setTimeout(resolve, Math.min(15000, 1000 * 2 ** attempt)));
    }
  },

  duration(file) {
    return new Promise((resolve) => {
      const video = document.createElement("video");
      const done = (value) => { URL.revokeObjectURL(video.src); resolve(value); };
      video.preload = "metadata";
      video.onloadedmetadata = () => done(Number.isFinite(video.duration) ? Math.round(video.duration) : null);
      video.onerror = () => done(null);
      setTimeout(() => done(null), 5000);
      video.src = URL.createObjectURL(file);
    });
  },
});
