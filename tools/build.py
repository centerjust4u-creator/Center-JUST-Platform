"""Writes the website's HTML pages. Run from the project folder: python3 tools/build.py

The header, footer and course list are defined once here, so every page stays the same.
T() puts the Arabic text beside the English text.
"""
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
# The one place to change the address shown on every page and used by the forms.
EMAIL = "info@centerjust.com"
# Digits only, with the country code, such as 201xxxxxxxxx. While empty, no WhatsApp button or link appears.
WHATSAPP = "201153192007"
SITE = "https://centerjust.com/"


def T(tag, en, ar, attrs=""):
    return f'<{tag}{" " + attrs if attrs else ""} data-ar="{ar}">{en}</{tag}>'


def icon(name):
    return f'<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="{ICONS[name]}"/></svg>'


ICONS = {
    "scale": "M12 3v18M7 21h10M4 7h16M4 7l-3 7a3 3 0 0 0 6 0zM20 7l-3 7a3 3 0 0 0 6 0z",
    "people": "M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21v-1a7 7 0 0 1 14 0v1M16 3.5a4 4 0 0 1 0 7M18 14a7 7 0 0 1 4 6v1",
    "screen": "M3 4h18v12H3zM8 21h8M12 16v5",
    "book": "M12 6C10 4.5 7 4 3 4v14c4 0 7 .5 9 2 2-1.5 5-2 9-2V4c-4 0-7 .5-9 2zM12 6v14",
    "play": "M3 4h18v16H3zM10 8.500v7l6-3.500z",
    "check": "M5 3h14v18H5zM8.500 12l2.500 2.500 4.500-5",
    "chat": "M3 4h18v13H10l-5 4v-4H3zM8 9h8M8 12.500h5",
    "mail": "M3 5h18v14H3zM3 6l9 7 9-7",
    "user": "M12 12a4.500 4.500 0 1 0 0-9 4.500 4.500 0 0 0 0 9zM4 21a8 8 0 0 1 16 0",
    "menu": "M3 6h18M3 12h18M3 18h18",
    "close": "M5 5l14 14M19 5 5 19",
}

NAV = [
    ("index.html", "Home", "الرئيسية"),
    ("about.html", "About Us", "من نحن"),
    ("programs.html", "Programs", "البرامج الدراسية"),
    ("courses.html", "Courses", "الكورسات"),
    ("instructors.html", "Instructors", "المحاضرون"),
    ("student-success.html", "Student Success", "نجاح الطلاب"),
    ("contact.html", "Contact Us", "تواصل معنا"),
]

YEARS = [
    ("1", "First Year", "الفرقة الأولى", "Foundations of legal study", "أساسيات الدراسة القانونية"),
    ("2", "Second Year", "الفرقة الثانية", "Core legal concepts", "المفاهيم القانونية الأساسية"),
    ("3", "Third Year", "الفرقة الثالثة", "Advanced legal subjects", "المواد القانونية المتقدمة"),
    ("4", "Fourth Year", "الفرقة الرابعة", "Specialized and applied law", "القانون التخصصي والتطبيقي"),
]
YEAR = {y[0]: y for y in YEARS}

# id, year, English name, Arabic name, English description, Arabic description
COURSES = [
    ("political-studies", "1", "Political Systems", "النظم السياسية", "Political systems and ideas.", "النظم والأفكار السياسية."),
    ("anglo-american-law", "1", "Anglo-American Law", "القانون الأنجلو أمريكي", "Legal systems and principles.", "النظم والمبادئ القانونية."),
    ("international-organizations", "1", "International Organizations", "المنظمات الدولية", "International institutions.", "المؤسسات الدولية."),
    ("economics", "1", "Economics", "الاقتصاد", "", ""),
    ("criminology", "1", "Criminology", "علم الإجرام", "", ""),
    ("legal-research", "1", "Legal Research", "البحث القانوني", "", ""),
    ("international-law", "2", "International Law", "القانون الدولي", "Public international law.", "القانون الدولي العام."),
    ("economic-legislation", "2", "Economic Legislation", "التشريعات الاقتصادية", "Economic legal frameworks.", "الأطر القانونية الاقتصادية."),
    ("money-banking", "2", "Money &amp; Banking", "النقود والبنوك", "Financial and banking studies.", "الدراسات المالية والمصرفية."),
    ("ai-law", "2", "AI &amp; Law", "الذكاء الاصطناعي والقانون", "Law and emerging technologies.", "القانون والتقنيات الحديثة."),
    ("contract-law", "2", "Contract Law", "قانون العقود", "", ""),
    ("international-law-part-2", "2", "International Law (Part 2)", "القانون الدولي (الجزء الثاني)", "", ""),
    ("legal-training-second-year", "2", "Legal Training (2nd)", "التدريب القانوني (الفرقة الثانية)", "", ""),
    ("arbitration", "3", "Arbitration", "التحكيم", "", ""),
    ("administrative-judiciary", "3", "Administrative Judiciary", "القضاء الإداري", "", ""),
    ("business-law", "3", "Business Law", "قانون الأعمال", "", ""),
    ("public-finance", "3", "Public Finance", "المالية العامة", "", ""),
    ("legal-training", "4", "Legal Training (4th)", "التدريب القانوني (الفرقة الرابعة)", "Practical legal skills.", "المهارات القانونية العملية."),
    ("conflict-of-laws", "4", "Conflict of Laws", "تنازع القوانين", "", ""),
    ("administrative-contracts", "4", "Administrative Contracts", "العقود الإدارية", "", ""),
    ("intellectual-property-rights", "4", "Intellectual Property Rights (IPR)", "حقوق الملكية الفكرية", "", ""),
    ("maritime-law", "4", "Maritime Law", "القانون البحري", "", ""),
    ("commercial-contracts", "4", "Commercial Contracts", "العقود التجارية", "", ""),
]
# Second-term courses, all taught by Dr. Farag. Price and day are not known yet, so they have no entry in DETAILS.
SECOND_TERM = [
    "economics", "criminology", "legal-research",
    "contract-law", "international-law-part-2", "legal-training-second-year",
    "arbitration", "administrative-judiciary", "business-law", "public-finance",
    "conflict-of-laws", "administrative-contracts", "intellectual-property-rights", "maritime-law", "commercial-contracts",
]
DETAILS = {     "political-studies": ("Dr. Farag", "Thursday", "د. فراج", "الخميس"),     "anglo-american-law": ("Dr. Kamel", "Friday", "د. كامل", "الجمعة"),     "international-organizations": ("Dr. Samir", "Monday", "د. سمير", "الاثنين"),     "international-law": ("Dr. Hany", "Tuesday", "د. هاني", "الثلاثاء"),     "economic-legislation": ("Dr. Farag", "Wednesday", "د. فراج", "الأربعاء"),     "money-banking": ("Dr. Ayman", "Saturday", "د. أيمن", "السبت"),     "ai-law": ("Dr. Samy", "Sunday", "د. سامي", "الأحد"),     "legal-training": ("Dr. Farag", "Monday", "د. فراج", "الاثنين"), }; FEATURED = ["anglo-american-law", "international-law", "legal-training"]


def nav_links(current=""):
    out = []
    for href, en, ar in NAV:
        here = ' aria-current="page"' if href == current else ""
        out.append(f'<a href="{href}"{here} data-ar="{ar}">{en}</a>')
    return "\n        ".join(out)


def page(file, title, title_ar, description, main):
    full = "CENTER JUST | Legal Education Center" if file == "index.html" else f"{title} | CENTER JUST"
    full_ar = "CENTER JUST | مركز التعليم القانوني" if file == "index.html" else f"{title_ar} | CENTER JUST"
    login_here = ' aria-current="page"' if file == "student-login.html" else ""
    html = f"""<!doctype html>
<html lang="en" dir="ltr" data-title-ar="{full_ar}" data-email="{EMAIL}" data-whatsapp="{WHATSAPP}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{full}</title>
  <meta name="description" content="{description}">
  <meta name="theme-color" content="#071b36">
  <meta property="og:type" content="website">
  <meta property="og:title" content="{full}">
  <meta property="og:description" content="{description}">
  <meta property="og:image" content="{SITE}center-just-new-logo.jpg">
  <link rel="icon" type="image/png" href="assets/icon.png">
  <link rel="apple-touch-icon" href="assets/icon.png">
  <link rel="stylesheet" href="styles.css?v=6">
</head>
<body>
  {T("a", "Skip to content", "انتقل إلى المحتوى", 'class="skip" href="#main"')}

  <header class="site-header">
    <div class="wrap bar">
      <a class="brand" href="index.html">
        <img class="brand-emblem" src="assets/logo-emblem.webp" width="300" height="189" alt="">
        <img class="brand-name" src="assets/logo-name.webp" width="520" height="79" alt="CENTER JUST">
      </a>
      <nav id="nav" aria-label="Main" data-ar-label="القائمة الرئيسية">
        {nav_links(file)}
        {T("a", "Student Login", "دخول الطلاب", f'class="menu-only" href="student-login.html"{login_here}')}
        {T("a", "Register Now", "سجل الآن", 'class="menu-only" href="register.html"')}
      </nav>
      <div class="actions">
        <button class="lang" id="lang" type="button" lang="ar">العربية</button>
        <a class="login" href="student-login.html"{login_here}>{icon("user")}{T("span", "Student Login", "دخول الطلاب")}</a>
        {T("a", "Register Now", "سجل الآن", 'class="button gold" href="register.html"')}
        <button class="menu" id="menu" type="button" aria-controls="nav" aria-expanded="false" aria-label="Menu" data-ar-label="القائمة">{icon("menu")}{icon("close")}</button>
      </div>
    </div>
  </header>

  <main id="main">
{main.strip()}
  </main>

  <footer>
    <div class="wrap footer-grid">
      <img src="assets/logo-full.webp" width="640" height="467" loading="lazy" alt="CENTER JUST Legal Education Center" data-ar-alt="CENTER JUST مركز التعليم القانوني">
      <nav aria-label="Footer" data-ar-label="روابط أسفل الصفحة">
        {nav_links()}
      </nav>
      <div class="footer-contact">
        {whatsapp_link()}<a href="mailto:{EMAIL}"><bdi>{EMAIL}</bdi></a>
        {T("a", "Student Login", "دخول الطلاب", 'href="student-login.html"')}
        {T("a", "Register Now", "سجل الآن", 'href="register.html"')}
      </div>
    </div>
    <div class="wrap legal"><bdi>© <span id="year">2026</span> CENTER JUST</bdi> {T("span", "All rights reserved.", "جميع الحقوق محفوظة.")}</div>
  </footer>
  <script src="script.js?v=6"></script>
</body>
</html>
"""
    (ROOT / file).write_text(html, encoding="utf-8")


def banner(photo, en, ar, sub_en, sub_ar):
    return f"""    <section class="banner {photo}">
      <div class="wrap">
        {T("h1", en, ar)}
        {T("p", sub_en, sub_ar)}
      </div>
    </section>
"""


def closing(en, ar, sub_en, sub_ar, button_en="Register Now", button_ar="سجل الآن", href="register.html"):
    return f"""    <section class="closing">
      <div class="wrap">
        <div>
          {T("h2", en, ar)}
          {T("p", sub_en, sub_ar)}
        </div>
        {T("a", button_en, button_ar, f'class="button gold" href="{href}"')}
      </div>
    </section>
"""


def course_card(c, level="h3"):
    cid, y, en, ar, d_en, d_ar = c
    tag_en, tag_ar, terms = YEAR[y][1], YEAR[y][2], T("p", "Dr. Farag", "د. فراج", 'class="terms"')
    if cid in DETAILS:
        inst, day, inst_ar, day_ar = DETAILS[cid]
        terms = T("p", f"{inst} · 200 EGP per course · Every {day}, 2 hours · Online · Already started — join now", f"{inst_ar} · 200 جنيه للمقرر · كل {day_ar}، ساعتان · أونلاين · بدأ بالفعل — انضم الآن", 'class="terms"')
    if cid in SECOND_TERM:
        tag_en, tag_ar = f"{tag_en} · Second Term", f"{tag_ar} · الفصل الدراسي الثاني"
    return f"""          <article data-year="{y}">
            {T("p", tag_en, tag_ar, 'class="tag"')}
            {T(level, en, ar)}
            {terms}
            <div class="card-links">
              {T("a", "Register", "سجل", f'class="button dark" href="register.html?course={cid}"')}
              {T("a", "Ask a question", "اسأل", f'class="text-link" href="contact.html?course={cid}"')}
            </div>
          </article>
"""


WHY = [
    ("scale", "Specialized English law education", "تعليم متخصص في القانون باللغة الإنجليزية", "Everything is built around the English Section at Cairo University's Faculty of Law.", "كل ما نقدمه مصمم لقسم اللغة الإنجليزية بكلية الحقوق، جامعة القاهرة."),
    ("people", "Experienced legal instructors", "محاضرون قانونيون ذوو خبرة", "Learn from instructors who know the subjects and how to explain them.", "تعلّم على يد محاضرين يعرفون المواد جيداً ويعرفون كيف يشرحونها."),
    ("book", "Comprehensive academic content", "محتوى أكاديمي شامل", "Lectures and study materials organized by year and subject.", "محاضرات ومواد دراسية منظمة حسب الفرقة والمادة."),
    ("screen", "In-center and online learning", "التعلم في المركز وأونلاين", "Study in the way that suits your schedule.", "ادرس بالطريقة التي تناسب وقتك."),
    ("chat", "Student-focused support", "دعم يركز على الطالب", "Ask when a topic is unclear and get guidance.", "اسأل عندما يصعب عليك موضوع واحصل على التوجيه."),
]


def why_list():
    rows = "".join(f"          <li>{icon(i)}<div>{T('h3', e, a)}{T('p', e2, a2)}</div></li>\n" for i, e, a, e2, a2 in WHY)
    return f'        <ul class="why-list">\n{rows}        </ul>\n'


def year_cards(level):
    out = ""
    for n, en, ar, s_en, s_ar in YEARS:
        items = "".join(f'<li>{T("a", c[2], c[3], f"""href="register.html?course={c[0]}" """.strip())}</li>' for c in COURSES if c[1] == n)
        if not items:
            items = f'<li>{T("a", "Ask for the current subjects", "اسأل عن المواد الحالية", f"""href="contact.html?year={n}" """.strip())}</li>'
        out += f"""          <article>
            <header>{T(level, en, ar)}{T("p", s_en, s_ar)}</header>
            <ul>{items}</ul>
            {T("a", "See courses", "عرض الكورسات", f'class="text-link" href="courses.html?year={n}"')}
          </article>
"""
    return f'        <div class="years">\n{out}        </div>\n'


def field(fid, en, ar, control, error=None, wide=False):
    err = T("p", error[0], error[1], f'class="error" id="{fid}-error" hidden') if error else ""
    return f'          <div class="field{" wide" if wide else ""}">{T("label", en, ar, f"""for="{fid}" """.strip())}{control}{err}</div>\n'


def year_select(required):
    options = "".join(T("option", y[1], y[2], f'value="{y[0]}"') for y in YEARS)
    req = ' required data-check="filled" aria-describedby="year-select-error"' if required else ""
    return f'<select id="year-select"{req}>{T("option", "Choose your year", "اختر فرقتك", """value="" """.strip())}{options}</select>'


def course_select():
    options = "".join(T("option", c[2], c[3], f'value="{c[0]}" data-year="{c[1]}"') for c in COURSES)
    return f'<select id="course">{T("option", "Not sure yet", "لم أقرر بعد", """value="" """.strip())}{options}</select>'


NAME = field("name", "Full name", "الاسم بالكامل", '<input id="name" autocomplete="name" required data-check="filled" aria-describedby="name-error">', ("Please enter your name.", "من فضلك اكتب اسمك."))
PHONE = field("phone", "Phone number", "رقم الهاتف", '<input id="phone" type="tel" dir="ltr" autocomplete="tel" required data-check="phone" aria-describedby="phone-error">', ("Please enter a valid phone number.", "من فضلك اكتب رقم هاتف صحيحاً."))


def whatsapp_button():
    if not WHATSAPP:
        return ""
    return T("button", "Send by WhatsApp", "الإرسال عبر WhatsApp", 'class="button whatsapp" type="submit" value="whatsapp"') + "\n              "


def whatsapp_link():
    if not WHATSAPP:
        return ""
    return f'<a href="tel:+{WHATSAPP}"><bdi dir="ltr">+{WHATSAPP}</bdi></a>\n        <a href="https://wa.me/{WHATSAPP}">WhatsApp</a>\n        '


def form(subject_en, subject_ar, fields):
    return f"""        <form id="form" novalidate data-subject="{subject_en}" data-subject-ar="{subject_ar}">
{fields}          <div class="wide">
            {T("p", "Choose how to send. Your message will be ready, and you press Send there.", "اختر طريقة الإرسال. ستجد رسالتك جاهزة، ثم اضغط إرسال هناك.", 'class="note"')}
            <div class="buttons">
              {whatsapp_button()}{T("button", "Open in Gmail", "الفتح في Gmail", 'class="button gmail" type="submit" value="gmail"')}
              {T("button", "Use my email app", "استخدام تطبيق البريد", 'class="button app" type="submit" value="app"')}
              {T("button", "Copy message", "نسخ الرسالة", 'class="button plain" type="button" id="copy"')}
            </div>
            <p class="status" id="status" role="status"></p>
          </div>
        </form>
"""


MAIL = f'<a class="mail" href="mailto:{EMAIL}">{icon("mail")}<bdi>{EMAIL}</bdi></a>'


def steps(items):
    return '<ol class="steps">' + "".join(f"<li>{T('h3', e, a)}{T('p', e2, a2)}</li>" for e, a, e2, a2 in items) + "</ol>"


HOW = [
    ("Choose your course", "اختر الكورس", "Pick your year and the subject you need.", "اختر فرقتك والمادة التي تحتاجها."),
    ("Send your registration", "أرسل طلب التسجيل", "Fill in one short form and send it by email.", "املأ نموذجاً قصيراً وأرسله بالبريد."),
    ("Confirm your place", "أكد مكانك", "We reply to confirm the dates, the price and your place.", "نرد عليك لتأكيد المواعيد والسعر ومكانك."),
]

# ---------------------------------------------------------------- Home
page("index.html", "Home", "الرئيسية", "Specialized legal education for Cairo University English Section law students.", f"""
    <section class="hero">
      <div class="hero-photo"><img src="assets/cairo-university.webp" width="1500" height="1060" alt="The dome of Cairo University" data-ar-alt="قبة جامعة القاهرة"></div>
      <div class="wrap">
        <div class="hero-text">
          {T("h1", "Your Success in Law Begins with the Right Foundation.", "نجاحك في دراسة القانون يبدأ من التأسيس الصحيح.")}
          {T("p", "Specialized legal education for Cairo University English Section Law Students.", "تعليم قانوني متخصص لطلاب كلية الحقوق بجامعة القاهرة، قسم اللغة الإنجليزية.")}
          <div class="buttons">
            {T("a", "Explore Our Courses", "استكشف الكورسات", 'class="button gold" href="courses.html"')}
            {T("a", "Register Now", "سجل الآن", 'class="button outline" href="register.html"')}
          </div>
        </div>
      </div>
    </section>

    <section class="band">
      <div class="wrap why">
        <div>
          {T("h2", "Why CENTER JUST?", "لماذا CENTER JUST؟")}
          {T("p", "Studying law in English means learning a new subject and its language at the same time. We help you with both.", "دراسة القانون باللغة الإنجليزية تعني تعلم مادة جديدة ولغتها في الوقت نفسه. نحن نساعدك في الاثنين.", 'class="lead"')}
          {T("a", "More about us", "المزيد عنا", 'class="text-link" href="about.html"')}
        </div>
{why_list()}      </div>
    </section>

    <section class="band white">
      <div class="wrap">
        <div class="heading">{T("h2", "Academic Programs", "البرامج الدراسية")}{T("p", "Start with your academic year.", "ابدأ بفرقتك الدراسية.")}</div>
{year_cards("h3")}      </div>
    </section>

    <section class="band">
      <div class="wrap">
        <div class="heading row">{T("h2", "Featured Courses", "كورسات مختارة")}{T("a", "See all courses", "عرض كل الكورسات", 'class="text-link" href="courses.html"')}</div>
        <div class="courses">
{"".join(course_card(c) for c in COURSES if c[0] in FEATURED)}        </div>
      </div>
    </section>

    <section class="photo-band writing">
      <div class="wrap">
        <div>
          {T("h2", "Prepare for exams with a clear method", "استعد للامتحانات بطريقة واضحة")}
          {T("p", "See how we support students through lectures, materials and exam practice, and learn a simple way to structure a legal answer.", "تعرّف على دعمنا للطلاب من خلال المحاضرات والمواد والتدريب على الامتحانات، وعلى طريقة بسيطة لتنظيم الإجابة القانونية.")}
          {T("a", "Student Success", "نجاح الطلاب", 'class="button gold" href="student-success.html"')}
        </div>
      </div>
    </section>

    <section class="band white">
      <div class="wrap">
        <div class="heading">{T("h2", "How to register", "كيف تسجل")}</div>
        {steps(HOW)}
      </div>
    </section>

""" + closing("Ready to start?", "مستعد للبدء؟", "Send your registration, or ask us a question first.", "أرسل طلب التسجيل، أو اسألنا أولاً."))

# ---------------------------------------------------------------- About
page("about.html", "About Us", "من نحن", "CENTER JUST is a legal education center for Cairo University English Section law students.",
     banner("library", "About CENTER JUST", "عن CENTER JUST", "A legal education center for English Section law students.", "مركز تعليم قانوني لطلاب الحقوق بقسم اللغة الإنجليزية.") + f"""
    <section class="band">
      <div class="wrap split">
        <div class="prose">
          {T("h2", "A clearer path through the study of law", "طريق أوضح في دراسة القانون")}
          {T("p", "CENTER JUST helps students of the English Section at the Faculty of Law, Cairo University. We take complex legal subjects and teach them through organized courses, clear study materials and steady academic support.", "يساعد CENTER JUST طلاب قسم اللغة الإنجليزية بكلية الحقوق، جامعة القاهرة. نقدم المواد القانونية الصعبة من خلال كورسات منظمة ومواد دراسية واضحة ودعم أكاديمي مستمر.")}
          {T("p", "Our courses follow the four academic years, so you can go straight to what you are studying now. You can learn in the center or online.", "تتبع كورساتنا الفرق الدراسية الأربع، لتصل مباشرة إلى ما تدرسه الآن. ويمكنك التعلم في المركز أو أونلاين.")}
          {T("p", "Knowledge is the foundation of justice.", "المعرفة أساس العدالة.", 'class="motto"')}
        </div>
        <img class="framed" src="assets/writing.webp" width="1500" height="649" loading="lazy" alt="A hand writing study notes" data-ar-alt="يد تكتب ملاحظات دراسية">
      </div>
    </section>

    <section class="band white">
      <div class="wrap why">
        {T("h2", "What you can expect from us", "ماذا تتوقع منا")}
{why_list()}      </div>
    </section>

""" + closing("Find your courses", "ابحث عن كورساتك", "See the subjects for your academic year.", "شاهد مواد فرقتك الدراسية.", "Explore Our Courses", "استكشف الكورسات", "courses.html"))

# ---------------------------------------------------------------- Programs
page("programs.html", "Academic Programs", "البرامج الدراسية", "Law courses for the four academic years of the English Section.",
     banner("library", "Academic Programs", "البرامج الدراسية", "Four academic years, each with its own subjects.", "أربع فرق دراسية، لكل منها موادها.") + f"""
    <section class="band">
      <div class="wrap">
{year_cards("h2")}      </div>
    </section>

""" + closing("Not sure which course you need?", "لست متأكداً من الكورس المناسب؟", "Tell us your year and what you find difficult.", "أخبرنا بفرقتك وما تجده صعباً.", "Contact Us", "تواصل معنا", "contact.html"))

# ---------------------------------------------------------------- Courses
filters = "".join(f'\n          <button type="button" data-filter="{y[0]}" aria-pressed="false" data-ar="{y[2]}">{y[1]}</button>' for y in YEARS)
cards = "".join(course_card(c, "h2") for c in COURSES)
page("courses.html", "Courses", "الكورسات", "Law subjects by academic year at CENTER JUST.",
     banner("library", "Courses", "الكورسات", "Choose your year to see its subjects.", "اختر فرقتك لعرض موادها.") + f"""
    <section class="band">
      <div class="wrap">
        <div class="filters" role="group" aria-label="Academic year" data-ar-label="الفرقة الدراسية">
          {T("button", "All years", "كل الفرق", 'type="button" data-filter="all" aria-pressed="true"')}{filters}
        </div>
        <div class="courses">
{cards}        </div>
      </div>
    </section>

""" + closing("Looking for another subject?", "تبحث عن مادة أخرى؟", "Tell us which one and we will let you know.", "أخبرنا بها وسنفيدك.", "Contact Us", "تواصل معنا", "contact.html"))

# ---------------------------------------------------------------- Instructors
rows = "".join(f"""          <li><div>{T("h3", c[2], c[3])}{T("p", YEAR[c[1]][1], YEAR[c[1]][2])}</div>{T("a", "Ask who teaches it", "اسأل من يدرّسها", f'class="text-link" href="contact.html?topic=instructor&amp;course={c[0]}"')}</li>
""" for c in COURSES)
page("instructors.html", "Our Instructors", "المحاضرون", "The legal instructors of CENTER JUST.",
     banner("campus", "Our Instructors", "المحاضرون", "Experienced legal instructors for English Section students.", "محاضرون قانونيون ذوو خبرة لطلاب قسم اللغة الإنجليزية.") + f"""
    <section class="band">
      <div class="wrap split">
        <div class="prose">
          {T("h2", "Who will teach you", "من سيدرّس لك")}
          {T("p", "Instructor profiles are not published here yet. Choose your subject and ask us: we will tell you who teaches it.", "لم ننشر صفحات المحاضرين هنا بعد. اختر مادتك واسألنا، وسنخبرك بمن يدرّسها.")}
          {T("p", "You can ask before you register.", "يمكنك السؤال قبل التسجيل.")}
        </div>
        <ul class="rows">
{rows}        </ul>
      </div>
    </section>

""" + closing("Ready to start?", "مستعد للبدء؟", "Send your registration in one short form.", "أرسل طلب التسجيل في نموذج قصير."))

# ---------------------------------------------------------------- Student success
HELP = [
    ("play", "Lectures", "المحاضرات", "Learn each subject step by step, in the center or online.", "ادرس كل مادة خطوة بخطوة، في المركز أو أونلاين."),
    ("book", "Study materials", "المواد الدراسية", "Organized materials to follow and revise from.", "مواد منظمة للمتابعة والمراجعة."),
    ("check", "Exam practice", "التدريب على الامتحانات", "Practise answering questions before the real exam.", "تدرّب على حل الأسئلة قبل الامتحان الفعلي."),
    ("chat", "Academic support", "الدعم الأكاديمي", "Ask when a topic is unclear and get guidance.", "اسأل عندما يصعب عليك موضوع واحصل على التوجيه."),
]
IRAC = [
    ("Issue", "المسألة", "State the legal question the facts raise.", "حدد السؤال القانوني الذي تثيره الوقائع."),
    ("Rule", "القاعدة", "Give the law that answers it: the article, principle or case.", "اذكر القانون الذي يجيب عنه: المادة أو المبدأ أو الحكم."),
    ("Application", "التطبيق", "Apply that rule to the facts, one point at a time.", "طبّق القاعدة على الوقائع، نقطة بعد نقطة."),
    ("Conclusion", "النتيجة", "Answer the question directly in one or two sentences.", "أجب عن السؤال مباشرة في جملة أو جملتين."),
]
help_html = "".join(f"          <div>{icon(i)}{T('h3', e, a)}{T('p', e2, a2)}</div>\n" for i, e, a, e2, a2 in HELP)
page("student-success.html", "Student Success", "نجاح الطلاب", "How CENTER JUST supports law students, and a simple method for exam answers.",
     banner("writing", "Student Success", "نجاح الطلاب", "Support during the course, and a clear method for the exam.", "دعم خلال الكورس، وطريقة واضحة للامتحان.") + f"""
    <section class="band">
      <div class="wrap">
        <div class="heading">{T("h2", "How we support you", "كيف ندعمك")}</div>
        <div class="help">
{help_html}        </div>
      </div>
    </section>

    <section class="band white">
      <div class="wrap">
        <div class="heading">{T("h2", "Structure a legal answer in four steps", "نظّم إجابتك القانونية في أربع خطوات")}{T("p", "This method, known as IRAC, is widely used to answer problem questions in English.", "تُستخدم هذه الطريقة، المعروفة باسم IRAC، على نطاق واسع لحل المسائل القانونية بالإنجليزية.")}</div>
        {steps(IRAC)}
      </div>
    </section>

    <section class="band">
      <div class="wrap split middle">
        <div class="prose">
          {T("h2", "Have you studied with us?", "هل درست معنا؟")}
          {T("p", "We would like to hear how it went. We publish a student's words only with their permission.", "يسعدنا أن نعرف تجربتك. لا ننشر كلام أي طالب إلا بإذنه.")}
        </div>
        {T("a", "Share your experience", "شارك تجربتك", 'class="button dark" href="contact.html?topic=story"')}
      </div>
    </section>

""" + closing("Start preparing now", "ابدأ الاستعداد الآن", "Choose your course and send your registration.", "اختر الكورس وأرسل طلب التسجيل."))

# ---------------------------------------------------------------- Contact
topics = "".join(T("option", e, a, f'value="{v}"') for v, e, a in [
    ("course", "A course", "كورس"), ("instructor", "An instructor", "محاضر"),
    ("story", "My experience as a student", "تجربتي كطالب"), ("other", "Something else", "موضوع آخر")])
contact_fields = NAME + PHONE + \
    field("topic", "What is it about?", "ما موضوع رسالتك؟", f'<select id="topic">{topics}</select>') + \
    field("year-select", "Academic year (optional)", "الفرقة الدراسية (اختياري)", year_select(False)) + \
    field("course", "Course (optional)", "الكورس (اختياري)", course_select(), wide=True) + \
    field("message", "Your message", "رسالتك", '<textarea id="message" rows="5" required data-check="filled" aria-describedby="message-error"></textarea>', ("Please write your message.", "من فضلك اكتب رسالتك."), True)
page("contact.html", "Contact Us", "تواصل معنا", "Contact CENTER JUST about courses, instructors and registration.",
     banner("campus", "Contact Us", "تواصل معنا", "Ask about courses, instructors, dates or prices.", "اسأل عن الكورسات أو المحاضرين أو المواعيد أو الأسعار.") + f"""
    <section class="band">
      <div class="wrap split form-split">
        <div class="prose">
          {T("h2", "Send us a message", "أرسل لنا رسالة")}
          {T("p", "Tell us your year and subject so we can give you a useful answer. You can also write to us directly:", "أخبرنا بفرقتك ومادتك لنقدم لك إجابة مفيدة. ويمكنك أيضاً مراسلتنا مباشرة:")}
          {MAIL}
          {T("p", "Ready to join a course?", "مستعد للانضمام إلى كورس؟")}
          {T("a", "Go to registration", "انتقل إلى التسجيل", 'class="text-link" href="register.html"')}
        </div>
{form("Question", "استفسار", contact_fields)}      </div>
    </section>
""")

# ---------------------------------------------------------------- Registration
register_fields = NAME + PHONE + \
    field("email", "Email address", "البريد الإلكتروني", '<input id="email" type="email" dir="ltr" autocomplete="email" required data-check="email" aria-describedby="email-error">', ("Please enter a valid email address.", "من فضلك اكتب بريداً إلكترونياً صحيحاً."), True) + \
    field("year-select", "Academic year", "الفرقة الدراسية", year_select(True), ("Please choose your year.", "من فضلك اختر فرقتك.")) + \
    field("course", "Course", "الكورس", course_select()) + \
    field("mode", "How would you like to study?", "كيف تفضل الدراسة؟", f'<select id="mode">{T("option", "No preference", "لا تفضيل")}{T("option", "In the center", "في المركز")}{T("option", "Online", "أونلاين")}</select>', wide=True) + \
    field("message", "Anything we should know? (optional)", "هل هناك ما تود إخبارنا به؟ (اختياري)", '<textarea id="message" rows="4"></textarea>', wide=True)
page("register.html", "Registration", "التسجيل", "Register for a law course at CENTER JUST.",
     banner("library", "Registration", "التسجيل", "One short form to request your place.", "نموذج قصير واحد لطلب مكانك.") + f"""
    <section class="band">
      <div class="wrap split form-split">
        <div class="prose">
          {T("h2", "How to register", "كيف تسجل")}
          {steps(HOW)}
          {T("p", "This form is a request. Your place is confirmed only when we reply to you.", "هذا النموذج طلب تسجيل. لا يتأكد مكانك إلا عندما نرد عليك.")}
        </div>
{form("Course registration", "تسجيل في كورس", register_fields)}      </div>
    </section>
""")

# ---------------------------------------------------------------- Student login
page("student-login.html", "Student Login", "دخول الطلاب", "Student access to the CENTER JUST learning portal.", f"""
    <section class="access">
      <div class="access-card">
        <img src="assets/logo-full.webp" width="640" height="467" alt="CENTER JUST Legal Education Center" data-ar-alt="CENTER JUST مركز التعليم القانوني">
        {T("h1", "Student Login", "دخول الطلاب")}
        {T("p", "Online student accounts are not open yet. When the learning portal opens, you will sign in from this page to reach your courses, lectures and results.", "حسابات الطلاب الإلكترونية غير متاحة بعد. عند افتتاح بوابة التعلم، ستسجل الدخول من هذه الصفحة للوصول إلى كورساتك ومحاضراتك ونتائجك.")}
        {T("p", "Until then, contact us for anything about your course.", "حتى ذلك الحين، تواصل معنا بشأن أي شيء يخص الكورس.")}
        <div class="buttons">
          {T("a", "Contact Us", "تواصل معنا", 'class="button gold" href="contact.html"')}
          {T("a", "Register for a course", "سجل في كورس", 'class="button outline" href="register.html"')}
        </div>
      </div>
    </section>
""")
