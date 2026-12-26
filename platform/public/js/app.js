/* The "Install" button on the page about the phone's home screen. Only some browsers (Chrome, Edge, Samsung) offer it;
   everywhere else the button stays hidden and the written steps are enough. */
(() => {
  const button = document.getElementById("install");
  let offer = null;
  window.addEventListener("beforeinstallprompt", (event) => {
    event.preventDefault();
    offer = event;
    button.hidden = false;
  });
  button.addEventListener("click", () => {
    offer?.prompt();
    offer = null; // The browser lets one offer be used once.
    button.hidden = true;
  });
})();
