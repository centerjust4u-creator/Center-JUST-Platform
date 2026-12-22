# CENTER JUST: public website

A static, bilingual (English / Arabic) website. It needs no database.
Student accounts, payments and exams are not part of it; they belong to the Laravel platform in the `platform` folder, which is separate until it is ready.

## Pages
`index.html`, `about.html`, `programs.html`, `courses.html`, `instructors.html`,
`student-success.html`, `contact.html`, `register.html`, `student-login.html`

## Other files
- `styles.css`: colours, layout and phone / tablet / desktop rules.
- `script.js`: language switch, mobile menu, course filter and the forms.
- `center-just-new-logo.jpg`: the official logo, unchanged.
- `assets/`: web-sized versions cut from that logo, photos and fonts.
- `tools/build.py`: writes the nine pages from one place, so the header, footer and course list always match.
  Change wording there, then run `python3 tools/build.py`. Do not edit the HTML files directly.

## Publish on Hostinger
Upload everything except `README.md`, `tools`, `platform` and `.github` into `public_html`, keeping the `assets` folder as it is.

## Behaviour to know
- The forms open Gmail (computers) or the visitor's email app, with the message ready, addressed to the `EMAIL` set at the top of `tools/build.py`. The site itself does not send or store anything.
- The WhatsApp button and footer link use the `WHATSAPP` number set in the same place. Leave it empty to hide both.
- Student Login explains that accounts are not open yet. It does not link to `learn.centerjust.com`.
- Add `?lang=ar` to an address to open it in Arabic.

## Photos
All public domain (CC0) from goodfreephotos.com, with colours adjusted: Cairo University (photo by Citadelite),
library room, and hand writing (Startup Stock Photos).
