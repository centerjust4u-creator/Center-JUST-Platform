# CENTER JUST: public website

A static, bilingual (English / Arabic) website. It needs no database and no build step.
Student accounts, payments and exams are not part of it; they belong to the later Laravel platform.

## Files
- `index.html`: all page content. Each English text has its Arabic version beside it in `data-ar`.
- `styles.css`: colours, layout and phone / tablet / desktop rules.
- `script.js`: language switch, mobile menu, course filter and the contact form.
- `center-just-new-logo.jpg`: the official logo, unchanged.
- `assets/`: web-sized versions cut from that same logo, the tab icon, and the fonts.

## Preview
Open `index.html` in a browser.

## Publish on Hostinger
Upload everything except `README.md` into `public_html`, keeping the `assets` folder as it is.

## Behaviour to know
- The form opens the visitor's own email app, addressed to `info@centerjust.com`. The site itself does not send or store anything.
- Student Login links to `https://learn.centerjust.com`.
- Add `?lang=ar` to the address to open the site in Arabic.
