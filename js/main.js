// Compass-rose registration mark: the Phase II brand mark, traced from the
// identity deck. Sits at the crosshair intersection.
const COMPASS_MARKER = '<img src="img/brand/270west-symbol-light.svg" alt="" width="52" height="52">';

// ── Landscape photo injector (data-photo) ──
function initPhotos() {
  document.querySelectorAll('[data-photo]').forEach(el => {
    const d = el.dataset;
    const alt = (d.alt || '').replace(/"/g, '&quot;');
    el.style.aspectRatio = d.aspect || '16/9';
    // LCP candidate (hero): high priority, never lazy. Everything else: lazy.
    const loadAttrs = el.hasAttribute('data-priority')
      ? 'fetchpriority="high" decoding="async"'
      : 'loading="lazy" decoding="async"';
    const base = (window.W270 && window.W270.assets) ? window.W270.assets + '/img/' : 'img/';
    const img = `<img src="${base}${d.photo}.jpg" alt="${alt}" ${loadAttrs} style="object-position:${d.pos || 'center'}">`;
    const isScene = el.hasAttribute('data-scene') || d.headline || el.hasAttribute('data-tagline') || el.hasAttribute('data-marker') || d.tl || d.tr;
    if (!isScene) { el.classList.add('photo'); el.innerHTML = img; return; }
    el.classList.add('photo-scene', 'photo-scene-hover');
    if (d.crossY) el.style.setProperty('--cross-y', d.crossY);
    let html = img + '<div class="photo-scene-overlay"></div>';
    // Crosshair registration lines (campaign motif), present whenever a marker is shown
    if (el.hasAttribute('data-marker')) {
      el.classList.add('photo-scene--cross');
      html += '<div class="photo-scene-cross"><span class="v"></span><span class="h"></span></div>';
    }
    if (d.tl) html += `<div class="photo-scene-corner tl">${d.tl}</div>`;
    if (d.tr) html += `<div class="photo-scene-corner tr">${d.tr}</div>`;
    if (d.headline || el.hasAttribute('data-marker')) {
      html += '<div class="photo-scene-body">';
      if (el.hasAttribute('data-marker')) html += `<div class="photo-scene-marker">${COMPASS_MARKER}</div>`;
      if (d.headline) html += `<div class="photo-scene-h">${d.headline}</div>`;
      html += '</div>';
    }
    if (el.hasAttribute('data-tagline')) html += '<div class="photo-scene-tagline">In service of your story.</div>';
    el.innerHTML = html;
  });
}

// ── Decorative SVG injection (data-decor) ──
// <div data-decor="topoLinesSVG" data-decor-args='["#A0B5C1",0.12]'></div> calls topoLinesSVG('#A0B5C1', 0.12).
// Replaces the per-page inline scripts; the WordPress generator emits these attributes.
function initDecor() {
  document.querySelectorAll('[data-decor]').forEach(el => {
    const fn = window[el.dataset.decor];
    if (typeof fn !== 'function') return;
    let args = [];
    try { args = JSON.parse(el.dataset.decorArgs || '[]'); } catch (e) { args = []; }
    el.innerHTML = fn.apply(null, args);
  });
}

// ── Header shadow on scroll ──
function initHeaderScroll() {
  const header = document.querySelector('.site-header');
  if (!header) return;
  // The compact header is ~24px shorter. Because the header sits in the page flow (sticky),
  // that change shifts the content and the browser's scroll anchoring moves scrollY to
  // compensate. With a single threshold the compensation crosses it straight back, and the
  // header (and its logo) flickers between the two sizes. Two thresholds further apart than
  // the size change make each state stable.
  const COMPACT_AT = 64, EXPAND_AT = 16;
  const onScroll = () => {
    const y = window.scrollY;
    if (y > COMPACT_AT) header.classList.add('is-scrolled');
    else if (y < EXPAND_AT) header.classList.remove('is-scrolled');
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });
}

// ── Scroll reveal (flash-free, reduced-motion safe) ──
function initScrollReveal() {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
  const selectors = [
    '.section-pad > *', '.testimonials-grid > *', '.tcard-grid > *', '.steps-grid > *',
    '.services-2col > *', '.resources-featured > *', '.values-grid > *',
    '.team-grid > *', '.svc-outcomes > *', '.faq-group', '.hiw-step-row',
    '.service-row', '.cta-grid > *', '.page-hero > *'
  ];
  const vh = window.innerHeight, candidates = [];
  selectors.forEach(sel => document.querySelectorAll(sel).forEach(el => candidates.push(el)));
  const toReveal = [];
  candidates.forEach(el => { if (el.getBoundingClientRect().top > vh * 0.85) { el.setAttribute('data-reveal', ''); toReveal.push(el); } });
  const counters = new Map();
  toReveal.forEach(el => { const p = el.parentElement; const i = counters.get(p) || 0; counters.set(p, i + 1); el.style.transitionDelay = Math.min(i, 4) * 70 + 'ms'; });
  const io = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
  }, { rootMargin: '0px 0px -10% 0px', threshold: 0.05 });
  toReveal.forEach(el => io.observe(el));
}

// ── Compass Rose SVG ──
function compassRoseSVG(size, stroke, sw, bearing) {
  stroke = stroke || 'currentColor';
  sw = sw || 1;
  bearing = bearing !== undefined ? bearing : 270;
  const lines = [];
  for (let i = 0; i < 72; i++) {
    const a = (i * 5 * Math.PI) / 180;
    const r1 = i % 6 === 0 ? 86 : i % 2 === 0 ? 92 : 95;
    const op = i % 6 === 0 ? 1 : 0.4;
    const x1 = (Math.cos(a) * r1).toFixed(3), y1 = (Math.sin(a) * r1).toFixed(3);
    const x2 = (Math.cos(a) * 98).toFixed(3), y2 = (Math.sin(a) * 98).toFixed(3);
    lines.push(`<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" opacity="${op}"/>`);
  }
  const rot = bearing - 90;
  return `<svg viewBox="-100 -100 200 200" width="${size}" height="${size}" fill="none" stroke="${stroke}" stroke-width="${sw}" style="display:block">
  <circle cx="0" cy="0" r="98"/>
  <circle cx="0" cy="0" r="78" opacity="0.4"/>
  <circle cx="0" cy="0" r="58" opacity="0.25"/>
  ${lines.join('')}
  <path d="M 0,-78 L 6,0 L 0,-78 L -6,0 Z" fill="${stroke}" opacity="0.9" stroke="none"/>
  <path d="M 0,78 L 6,0 L 0,78 L -6,0 Z" fill="${stroke}" opacity="0.3" stroke="none"/>
  <path d="M -78,0 L 0,6 L -78,0 L 0,-6 Z" fill="${stroke}" opacity="0.6" stroke="none"/>
  <path d="M 78,0 L 0,6 L 78,0 L 0,-6 Z" fill="${stroke}" opacity="0.6" stroke="none"/>
  <circle cx="0" cy="0" r="3" fill="${stroke}" stroke="none"/>
  <g transform="rotate(${rot})">
    <line x1="0" y1="0" x2="92" y2="0" stroke-width="${sw * 1.5}"/>
    <polygon points="92,0 84,-4 84,4" fill="${stroke}" stroke="none"/>
  </g>
  <text x="0" y="-62" text-anchor="middle" font-size="9" fill="${stroke}" stroke="none" font-family="'Inter Tight',system-ui,sans-serif" letter-spacing="1">N</text>
  <text x="62" y="3" text-anchor="middle" font-size="9" fill="${stroke}" stroke="none" font-family="'Inter Tight',system-ui,sans-serif">E</text>
  <text x="0" y="68" text-anchor="middle" font-size="9" fill="${stroke}" stroke="none" font-family="'Inter Tight',system-ui,sans-serif">S</text>
  <text x="-62" y="3" text-anchor="middle" font-size="9" fill="${stroke}" stroke="none" font-family="'Inter Tight',system-ui,sans-serif">W</text>
</svg>`;
}

// ── Topo Lines SVG ──
function topoLinesSVG(stroke, opacity) {
  stroke = stroke || '#A0B5C1';
  opacity = opacity !== undefined ? opacity : 0.12;
  const paths = [200,240,280,320,360,400,440,480,520].map(y =>
    `<path d="M -50 ${y} Q 200 ${y-60}, 400 ${y+20} T 850 ${y-20}"/>`
  ).join('');
  return `<svg viewBox="0 0 800 600" preserveAspectRatio="xMidYMid slice" class="topo-bg" aria-hidden="true">
  <g fill="none" stroke="${stroke}" stroke-width="1" opacity="${opacity}">${paths}</g>
</svg>`;
}

// ── Map Grid SVG ──
function mapGridSVG(stroke, opacity, size) {
  stroke = stroke || '#A0B5C1';
  opacity = opacity !== undefined ? opacity : 0.06;
  size = size || 32;
  return `<svg class="map-grid" aria-hidden="true">
  <defs><pattern id="mg${size}" width="${size}" height="${size}" patternUnits="userSpaceOnUse">
    <path d="M ${size} 0 L 0 0 0 ${size}" fill="none" stroke="${stroke}" stroke-width="1" opacity="${opacity}"/>
  </pattern></defs>
  <rect width="100%" height="100%" fill="url(#mg${size})"/>
</svg>`;
}

// ── Image Placeholder ──
function imgPlaceholder(label, spec, aspect, note, dark) {
  aspect = aspect || '16/10';
  const cls = dark ? 'img-placeholder dark' : 'img-placeholder';
  const noteHtml = note ? `<div class="img-placeholder-note">${note}</div>` : '';
  const specHtml = spec ? `<div class="img-placeholder-spec">${spec}</div>` : '';
  return `<div class="${cls}" style="aspect-ratio:${aspect}">
  <div style="position:relative;max-width:85%">
    <div class="img-placeholder-tag">⌖ Image placeholder</div>
    <div class="img-placeholder-label">${label}</div>
    ${specHtml}${noteHtml}
  </div>
</div>`;
}

// ── Mobile Menu ──
function initMobileMenu() {
  const btn = document.querySelector('.mobile-menu-btn');
  const nav = document.querySelector('.mobile-nav');
  if (btn && nav) {
    btn.addEventListener('click', () => nav.classList.toggle('open'));
  }
}

// ── VAC Status Checker ──
// Interface wording for the widgets that draw their text with JavaScript (the status checker and the
// video lightbox). In WordPress the theme prints the same wording, hidden, in #w270-i18n; TranslatePress
// translates it with the rest of the page, so on /fr/ these widgets are French from the first paint.
// The English fallbacks here are the prototype's (and must match inc/checker.php's w270_ui_strings()).
function t(key, fallback, vars) {
  const el = document.querySelector('#w270-i18n [data-k="' + key + '"]');
  let s = (el && el.textContent.trim()) || fallback;
  if (vars) Object.keys(vars).forEach(k => { s = s.split('{' + k + '}').join(vars[k]); });
  return s;
}

// Option values are what the checker submits (English, for Creatio); the labels shown are translated.
const QUIZ_QUESTIONS = [
  { id:'served', q:'Have you served in the Canadian Armed Forces or RCMP?', options:['Regular Force','Reserve Force','RCMP','No'] },
  { id:'decision', q:'Have you received a VAC decision or assessment for the claim or condition you are asking about?', options:['Yes','No','Partially'] },
  { id:'health', q:'Are you experiencing service-related health issues?', options:['Yes','Not sure','No'] },
  { id:'filed', q:'Have you previously filed a claim with VAC?', options:['Yes – approved','Yes – denied','No','Not sure'] },
  { id:'goal', q:'What are you looking to do?', options:['Start a new claim','Continue a claim already in progress','Review a VAC decision','Reassess a condition that has worsened','Help for a friend or family member','General information','Not sure yet'] }
];
// Someone who has not served (Q1 "No") takes a shorter path: who the support is for, and what kind.
const QUIZ_FAMILY = [
  { id:'for', q:'Who are you looking for information or support for?', options:['Spouse, partner or survivor','Family member or caregiver','Friend','General information','Not sure'] },
  { id:'need', q:'What would you like help with?', options:['Understanding VAC benefits','Helping with an existing VAC matter','Caregiver or family support','Finding other veteran resources','General information or not sure'] }
];
// ── Google Tag Manager: every event the site reports goes through one dataLayer helper ──
function track(event, data) {
  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push(Object.assign({ event: event, page_path: location.pathname }, data || {}));
}

function quizPath(answers) {
  return answers.served === 'No' ? [QUIZ_QUESTIONS[0]].concat(QUIZ_FAMILY) : QUIZ_QUESTIONS;
}

function initQuiz(containerId) {
  const container = document.getElementById(containerId || 'quiz-widget');
  if (!container) return;
  // Its wording is already translated (from #w270-i18n); TranslatePress would otherwise hide each new
  // step for a moment while it re-checks the text.
  container.setAttribute('data-no-dynamic-translation', '');
  let step = 0, answers = {}, contact = { name:'', email:'', phone:'', method:'', website:'', consent:false }, error = '', sending = false;
  // Values are the Gravity Form's choices (English, for Creatio's contact-method column); labels are translated.
  const METHODS = [['Phone Call', t('quiz.method.0', 'Phone call')], ['Text/SMS', t('quiz.method.1', 'Text message')], ['Email', t('quiz.method.2', 'Email')]];
  const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));
  // The path (and so the step count) depends on the first answer.
  const path = () => quizPath(answers);
  const count = () => path().length;
  const pad = n => String(n).padStart(2, '0');

  function progress() {
    return step === 0 ? 0 : Math.min(1, step / (count() + 2));
  }

  function render() {
    const pct = Math.round(progress() * 100);
    const N = count(), total = N + 2;
    const stepLabel = step === 0 ? '00' : pad(Math.min(step, total));
    let body = '';

    if (step === 0) {
      body = `
        <div class="quiz-step-label">${esc(t('quiz.intro.label', 'About two minutes · Confidential · No cost'))}</div>
        <div class="quiz-h3">${esc(t('quiz.intro.h', 'Where could you use support with VAC benefits?'))}</div>
        <div class="quiz-lead">${esc(t('quiz.intro.lead', 'Answer a few short questions about your service, VAC history and what you would like help with. It is fine if you are unsure about an answer. A 270 West team member will review your answers and contact you to discuss possible next steps.'))}</div>
        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
          <button class="quiz-start-btn" onclick="quizGo(1)">${esc(t('quiz.intro.start', 'Start now →'))}</button>
        </div>`;
    } else if (step >= 1 && step <= N) {
      const Q = path()[step - 1];
      const twoCol = Q.options.length > 3 ? ' two-col' : '';
      const opts = Q.options.map((opt, i) => {
        const sel = answers[Q.id] === opt ? ' selected' : '';
        return `<button class="quiz-option${sel}" onclick="quizAnswer('${Q.id}',${i},${step})">${esc(t('quiz.' + Q.id + '.' + i, opt))}<span class="quiz-option-arrow">→</span></button>`;
      }).join('');
      body = `
        <div class="quiz-step-label">${esc(t('quiz.question.label', 'Question {n} of {total}', { n: pad(step), total: pad(N) }))}</div>
        <div class="quiz-h3">${esc(t('quiz.' + Q.id + '.q', Q.q))}</div>
        <div class="quiz-options${twoCol}">${opts}</div>
        <div class="quiz-nav">
          ${step > 1 ? `<button class="quiz-back" onclick="quizGo(${step-1})">${esc(t('quiz.back', '← Back'))}</button>` : '<span></span>'}
          <span>${esc(t('quiz.progress', '{pct}% complete', { pct }))}</span>
        </div>`;
    } else if (step === N + 1) {
      body = `
        <div class="quiz-step-label">${esc(t('quiz.contact.label', 'Almost there'))}</div>
        <div class="quiz-h3">${esc(t('quiz.contact.h', 'How should we contact you?'))}</div>
        <div class="quiz-fields">
          <div class="quiz-field"><label class="quiz-field-label" for="qf-name">${esc(t('quiz.field.name', 'Full name'))}</label><input type="text" id="qf-name" autocomplete="name" required value="${esc(contact.name)}" oninput="quizContact('name',this.value)" placeholder="${esc(t('quiz.field.name.ph', 'Your name'))}"/></div>
          <div class="quiz-field"><label class="quiz-field-label" for="qf-email">${esc(t('quiz.field.email', 'Email'))}</label><input type="email" id="qf-email" autocomplete="email" required value="${esc(contact.email)}" oninput="quizContact('email',this.value)" placeholder="you@example.ca"/></div>
          <div class="quiz-field"><label class="quiz-field-label" for="qf-phone">${esc(t('quiz.field.phone', 'Phone'))}</label><input type="tel" id="qf-phone" autocomplete="tel" value="${esc(contact.phone)}" oninput="quizContact('phone',this.value)" placeholder="(902) 555-0142"/></div>
          <div class="quiz-field"><label class="quiz-field-label" for="qf-method">${esc(t('quiz.field.method', 'Preferred contact method'))}</label><select id="qf-method" onchange="quizContact('method',this.value)"><option value=""${contact.method ? '' : ' selected'}>${esc(t('quiz.field.method.ph', 'Choose one'))}</option>${METHODS.map(([v, l]) => `<option value="${esc(v)}"${contact.method === v ? ' selected' : ''}>${esc(l)}</option>`).join('')}</select></div>
          <input type="text" class="quiz-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" oninput="quizContact('website',this.value)"/>
        </div>
        <label class="quiz-consent"><input type="checkbox" id="qf-consent"${contact.consent ? ' checked' : ''} onchange="quizContact('consent',this.checked)"/><span>${esc(t('quiz.consent', 'I agree to be contacted by a member of the 270 West Consulting team.'))}</span></label>
        <div class="quiz-error" role="alert">${esc(error)}</div>
        <button class="quiz-start-btn" onclick="quizSubmit()"${sending ? ' disabled' : ''}>${esc(sending ? t('quiz.sending', 'Sending…') : t('quiz.submit', 'Submit'))}</button>
        <div class="quiz-privacy"><svg class="quiz-privacy-icon" viewBox="0 0 16 16" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></svg>${esc(t('quiz.privacy', 'Confidential. We share your information only with your consent or where the law requires it.'))}</div>`;
    } else {
      const first = (contact.name || '').trim().split(/\s+/)[0];
      body = `
        <div class="quiz-result-label">● ${esc(t('quiz.done.label', 'Answers received'))}</div>
        <div class="quiz-result-h">${esc(first ? t('quiz.done.h.named', 'Thank you, {name}.', { name: first }) : t('quiz.done.h', 'Thank you.'))}</div>
        <div class="quiz-result-p">${esc(t('quiz.done.p', 'We have received your answers. A 270 West team member will review them and contact you to discuss your options.'))}</div>
        <div class="quiz-result-p quiz-result-urgent">${esc(t('quiz.done.urgent', 'This service is not monitored for emergencies. If you need immediate assistance, call 911. For 24/7 mental health support, call the VAC Assistance Service at 1-800-268-7708.'))}</div>
        <div class="quiz-result-btns">
          <a href="${window.W270 ? (location.pathname.startsWith('/fr/') ? '/fr/book-a-consult/' : '/book-a-consult/') : 'consult.html'}" class="btn-accent" style="font-size:14px;padding:16px 28px">${esc(t('quiz.done.book', 'Book a Free Call →'))}</a>
          <button class="quiz-restart" onclick="quizReset()">${esc(t('quiz.restart', 'Restart'))}</button>
        </div>`;
    }

    container.innerHTML = `
      <div class="quiz-widget">
        <div class="quiz-header"><span>${esc(t('quiz.title', 'VAC Status Check'))}</span><span>${stepLabel} / ${pad(total)}</span></div>
        <div class="quiz-progress-track"><div class="quiz-progress-fill" style="width:${pct}%"></div></div>
        ${body}
      </div>`;
  }

  window.quizGo = function(s) {
    if (step === 0 && s === 1) track('quiz_start', { quiz_name: 'vac_status_check' });
    step = s; render();
  };
  window.quizAnswer = function(id, idx, s) {
    const Q = QUIZ_QUESTIONS.concat(QUIZ_FAMILY).find(q => q.id === id);
    answers[id] = Q ? Q.options[idx] : idx;   // the English value, whatever language is showing
    if (id === 'served') { Object.keys(answers).forEach(k => { if (k !== 'served') delete answers[k]; }); }   // a changed Q1 changes the path
    track('quiz_answer', { quiz_name: 'vac_status_check', quiz_step: s, quiz_question: id, quiz_answer: answers[id] });
    render();
    setTimeout(() => { step = s + 1; render(); }, 220);
  };
  window.quizContact = function(key, val) { contact[key] = val; };
  window.quizReset = function() { step = 0; answers = {}; contact = {name:'',email:'',phone:'',method:'',website:'',consent:false}; error = ''; sending = false; render(); };
  // Final step: in WordPress the answers go to the theme endpoint, which submits them to the
  // "VAC Status Checker" Gravity Form (its Webhooks feed sends the lead to Creatio). The static
  // prototype has no endpoint and simply shows the result.
  const ERR = {
    invalid: () => t('quiz.err.invalid', 'Please enter your name and a valid email address.'),
    consent: () => t('quiz.err.consent', 'Please agree to be contacted so a 270 West team member can follow up.'),
    method:  () => t('quiz.err.method', 'Please choose how you would like us to contact you.'),
    phone:   () => t('quiz.err.phone', 'Please add a phone number so we can reach you that way.'),
    busy:    () => t('quiz.err.busy', 'Too many submissions. Please try again in a few minutes.'),
    failed:  () => t('quiz.err.failed', 'We could not send your answers. Please try again.'),
  };
  window.quizSubmit = async function() {
    if (sending) return;
    const name = (contact.name || '').trim(), email = (contact.email || '').trim();
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { error = ERR.invalid(); render(); return; }
    if (!contact.method) { error = ERR.method(); render(); return; }
    if (contact.method !== 'Email' && !(contact.phone || '').trim()) { error = ERR.phone(); render(); return; }
    if (!contact.consent) { error = ERR.consent(); render(); return; }
    const url = window.W270 && window.W270.checker;
    if (!url) { error = ''; step = count() + 2; track('quiz_complete', { quiz_name: 'vac_status_check', quiz_path: answers.served || '' }); render(); return; }
    let lead = {};
    try { lead = JSON.parse(sessionStorage.getItem('w270_lead_src') || '{}'); } catch (e) { lead = {}; }
    sending = true; error = ''; render();
    try {
      const res = await fetch(url, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name, email, phone: contact.phone || '', method: contact.method || '', website: contact.website || '', consent: true, answers, lead })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.ok) {
        // The endpoint answers in English; show the translated message for its error code.
        const code = String(data.code || '').replace('w270_checker_', '');
        error = (ERR[code] || ERR.failed)();
      } else {
        step = count() + 2;
        track('quiz_complete', { quiz_name: 'vac_status_check', quiz_path: answers.served || '' });
      }
    } catch (e) {
      error = ERR.failed();
    }
    sending = false; render();
  };

  render();
}

// ── Compass Rose brand mark SVG ──
function brandMarkSVG(size) {
  // Sept 2026 brand symbol, tinted with the parent's text colour (see .brand-symbol).
  return `<span class="brand-symbol" aria-hidden="true" style="width:${size}px"></span>`;
}

// ── Dot Pattern SVG ──
function dotPatternSVG(stroke, opacity, size) {
  stroke = stroke || '#A0B5C1';
  opacity = opacity !== undefined ? opacity : 0.18;
  size = size || 24;
  const half = size / 2;
  return `<svg style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none" aria-hidden="true">
  <defs><pattern id="dotp${size}" width="${size}" height="${size}" patternUnits="userSpaceOnUse">
    <circle cx="${half}" cy="${half}" r="1" fill="${stroke}" opacity="${opacity}"/>
  </pattern></defs>
  <rect width="100%" height="100%" fill="url(#dotp${size})"/>
</svg>`;
}

// ── Book Consult Widget ──
const CONSULT_SLOTS = [
  { date: 'Thu May 22', day: 'THU', num: '22', times: ['9:30 AM', '11:00 AM', '2:00 PM'] },
  { date: 'Fri May 23', day: 'FRI', num: '23', times: ['10:00 AM', '1:30 PM'] },
  { date: 'Mon May 26', day: 'MON', num: '26', times: ['9:00 AM', '11:30 AM', '3:00 PM', '4:30 PM'] },
  { date: 'Tue May 27', day: 'TUE', num: '27', times: ['10:30 AM', '2:00 PM'] }
];

function initConsultWidget(containerId) {
  const container = document.getElementById(containerId || 'consult-widget');
  if (!container || container.dataset.inited) return;
  container.dataset.inited = '1';
  let dayIdx = 0, time = null, stage = 'pick';
  let info = { name: '', email: '', phone: '', topic: '' };

  function render() {
    const slot = CONSULT_SLOTS[dayIdx];

    if (stage === 'pick') {
      const dayBtns = CONSULT_SLOTS.map((s, i) => {
        const sel = i === dayIdx ? ' consult-day-sel' : '';
        return `<button class="consult-day-btn${sel}" onclick="consultDay(${i})"><span style="font-family:var(--font-mono);font-size:9px;letter-spacing:0.12em;opacity:0.7;display:block">${s.day}</span><span class="consult-day-num">${s.num}</span></button>`;
      }).join('');
      const timeBtns = slot.times.map(t => {
        const sel = t === time ? ' consult-time-sel' : '';
        const chk = t === time ? '<span style="font-size:11px;font-family:var(--font-mono)">✓</span>' : '';
        return `<button class="consult-time-btn${sel}" onclick="consultTime('${t}')">${t}${chk}</button>`;
      }).join('');
      const active = time ? '' : ' disabled';
      const btnLabel = time ? `Continue · ${slot.date}, ${time}` : 'Pick a time to continue';

      container.innerHTML = `<div class="consult-widget">
        <div class="consult-header"><span>Benefits Analysis Consult</span><span>30 min · free</span></div>
        <h3 class="consult-h3">Book a free 30-minute conversation.</h3>
        <p class="consult-lead">One-on-one with a 270 West team member. We will talk through your situation, explain the VAC programs or routes that may be relevant and answer your questions. No obligation.</p>
        <div class="consult-advisor-row">
          <div class="consult-avatars">
            <span class="consult-avatar" style="background:var(--olive)">JM</span>
            <span class="consult-avatar" style="background:#8a95a6">SK</span>
            <span class="consult-avatar" style="background:#5a6472">AT</span>
          </div>
          <span class="consult-advisor-label">Matched with the next available 270 West team member</span>
        </div>
        <div class="consult-sublabel">1. Choose a day</div>
        <div class="consult-days">${dayBtns}</div>
        <div class="consult-sublabel">2. Pick a time (AT)</div>
        <div class="consult-times">${timeBtns}</div>
        <button class="consult-continue${time ? '' : ' disabled'}" onclick="consultContinue()"${active}>${btnLabel} <span>→</span></button>
      </div>`;

    } else if (stage === 'details') {
      container.innerHTML = `<div class="consult-widget">
        <div class="consult-header"><span>Benefits Analysis Consult</span><span>30 min · free</span></div>
        <button class="consult-back" onclick="consultBack()">← BACK</button>
        <h3 class="consult-h3">Hold your spot.</h3>
        <p class="consult-lead"><strong>${slot.date} · ${time} AT</strong>. We will send a calendar invite and call link.</p>
        <div class="consult-fields">
          <div class="consult-field consult-field-first"><label class="consult-field-label" for="ci-name">Full name</label><input type="text" id="ci-name" value="${info.name}" oninput="consultInfo('name',this.value)" placeholder="Your name"/></div>
          <div class="consult-field"><label class="consult-field-label" for="ci-email">Email</label><input type="email" id="ci-email" value="${info.email}" oninput="consultInfo('email',this.value)" placeholder="you@example.ca"/></div>
          <div class="consult-field"><label class="consult-field-label" for="ci-phone">Phone (optional)</label><input type="tel" id="ci-phone" value="${info.phone}" oninput="consultInfo('phone',this.value)" placeholder="(902) 555-0142"/></div>
          <div class="consult-field"><label class="consult-field-label" for="ci-topic">What would you like to focus on?</label><input type="text" id="ci-topic" value="${info.topic}" oninput="consultInfo('topic',this.value)" placeholder="First claim, appeal, reassessment..."/></div>
        </div>
        <button class="consult-confirm" onclick="consultConfirm()">Confirm booking →</button>
        <div class="consult-privacy"><svg class="quiz-privacy-icon" viewBox="0 0 16 16" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></svg>Confidential. No obligation. Free of charge.</div>
      </div>`;

    } else {
      container.innerHTML = `<div class="consult-widget">
        <div class="consult-header"><span>Benefits Analysis Consult</span><span>30 min · free</span></div>
        <div class="consult-confirmed-label">● Booking confirmed</div>
        <h3 class="consult-h3">Thanks, ${info.name || 'veteran'}. You are on the calendar.</h3>
        <p class="consult-lead">We have sent a calendar invite to <strong>${info.email || 'your email'}</strong> with a call link for <strong>${slot.date} at ${time} AT</strong>. Talk soon.</p>
        <button class="consult-restart" onclick="consultRestart()">Book another time</button>
      </div>`;
    }
  }

  window.consultDay = function(i) { dayIdx = i; time = null; render(); };
  window.consultTime = function(t) { time = t; render(); };
  window.consultContinue = function() { if (time) { stage = 'details'; render(); } };
  window.consultBack = function() { stage = 'pick'; render(); };
  window.consultInfo = function(k, v) { info[k] = v; };
  window.consultConfirm = function() { stage = 'done'; render(); };
  window.consultRestart = function() { stage = 'pick'; time = null; info = { name: '', email: '', phone: '', topic: '' }; render(); };

  render();
}

// ── Story cards (R7): show four, then reveal the next four per click ──
function initStoryGrid() {
  document.querySelectorAll('.story-grid').forEach(grid => {
    const cards = [...grid.querySelectorAll('.story-card')];
    const STEP = 4;
    if (cards.length <= STEP) return;
    cards.slice(STEP).forEach(c => { c.hidden = true; });
    const wrap = document.createElement('div');
    wrap.className = 'story-more';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn-ink';
    btn.textContent = 'Load more stories';
    btn.addEventListener('click', () => {
      const hidden = cards.filter(c => c.hidden);
      hidden.slice(0, STEP).forEach(c => { c.hidden = false; });
      if (hidden.length <= STEP) wrap.remove();
      if (hidden[0]) hidden[0].focus();
    });
    wrap.appendChild(btn);
    grid.after(wrap);
  });
}

// ── Video lightbox: poster cards open the film in a dialog (data-video-src) ──
function initVideoLightbox() {
  const cards = [...document.querySelectorAll('.video-card')];
  if (!cards.length) return;
  let dialog, frame, opener;
  function build() {
    dialog = document.createElement('dialog');
    dialog.className = 'video-lightbox';
    dialog.setAttribute('data-no-dynamic-translation', '');
    dialog.innerHTML = '<div class="video-lightbox-inner"><button type="button" class="video-lightbox-close">' + t('video.close', 'Close') + ' ✕</button><div class="video-lightbox-frame"></div></div>';
    frame = dialog.querySelector('.video-lightbox-frame');
    dialog.querySelector('.video-lightbox-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => { frame.innerHTML = ''; if (opener) opener.focus(); });
    document.body.appendChild(dialog);
  }
  cards.forEach(card => card.addEventListener('click', e => {
    e.preventDefault(); // in WordPress the card is an <a href="#"> container
    if (!dialog) build();
    opener = card;
    // The prototype keeps data-video-* on the card; the WordPress build keeps them on the play icon.
    const data = Object.assign({}, card.querySelector('.video-card-play')?.dataset, card.dataset);
    const src = data.videoSrc;
    const title = data.videoTitle || 'Video';
    dialog.setAttribute('aria-label', title);
    const placement = card.classList.contains('hero-video') ? 'hero' : card.classList.contains('pillar-video') ? 'pillar' : 'card';
    const ytId = (src && (src.match(/youtube\.com\/embed\/([\w-]{11})/) || [])[1]) || '';
    const meta = { video_title: title, video_provider: ytId ? 'youtube' : 'file', video_id: ytId || src || '', video_placement: placement };
    if (src) {
      track('video_play', meta);
      if (/\.(mp4|webm)$/i.test(src)) {
        frame.innerHTML = `<video src="${src}" controls autoplay playsinline></video>`;
      } else {
        frame.innerHTML = `<iframe src="${ytId ? ytEmbedSrc(src) : src}" title="${title}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; picture-in-picture" allowfullscreen></iframe>`;
        if (ytId) watchYouTube(frame.querySelector('iframe'), meta);
      }
    } else {
      frame.innerHTML = `<div class="video-lightbox-pending"><strong>${title}</strong><span>${t('video.pending', 'Coming soon. This film is in production.')}</span></div>`;
    }
    dialog.showModal();
  }));
}

// ── YouTube watch events: video_start, video_progress (25/50/75) and video_complete through the
//    IFrame API. The embed gets enablejsapi so GTM's own YouTube trigger can also see it. ──
function ytEmbedSrc(src) {
  try { const u = new URL(src, location.href); u.searchParams.set('enablejsapi', '1'); u.searchParams.set('origin', location.origin); return u.toString(); }
  catch (e) { return src; }
}
let ytApiPromise = null;
function ytApi() {
  if (window.YT && window.YT.Player) return Promise.resolve(window.YT);
  if (!ytApiPromise) {
    ytApiPromise = new Promise(resolve => {
      const prev = window.onYouTubeIframeAPIReady;
      window.onYouTubeIframeAPIReady = () => { if (prev) prev(); resolve(window.YT); };
      const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; s.async = true; document.head.appendChild(s);
    });
  }
  return ytApiPromise;
}
function watchYouTube(iframe, meta) {
  if (!iframe) return;
  ytApi().then(YT => {
    if (!document.contains(iframe)) return;
    let started = false, done = false, timer = null;
    const hit = {};
    const stop = () => { if (timer) { clearInterval(timer); timer = null; } };
    const player = new YT.Player(iframe, { events: { onStateChange: e => {
      if (e.data === YT.PlayerState.PLAYING) {
        if (!started) { started = true; track('video_start', meta); }
        stop();
        timer = setInterval(() => {
          if (!document.contains(iframe)) { stop(); return; }
          const d = player.getDuration ? player.getDuration() : 0;
          if (!d) return;
          const pct = Math.floor(player.getCurrentTime() / d * 100);
          [25, 50, 75].forEach(m => { if (pct >= m && !hit[m]) { hit[m] = true; track('video_progress', Object.assign({ video_percent: m }, meta)); } });
        }, 1000);
      } else if (e.data === YT.PlayerState.ENDED) {
        stop();
        if (!done) { done = true; track('video_complete', Object.assign({ video_percent: 100 }, meta)); }
      } else {
        stop();
      }
    } } });
  });
}
// Self-hosted films (<video>) report the same watch events from the media element itself.
function watchVideoFile(video, meta) {
  let started = false, done = false;
  const hit = {};
  video.addEventListener('play', () => { if (!started) { started = true; track('video_start', meta); } });
  video.addEventListener('timeupdate', () => {
    const d = video.duration;
    if (!d || !isFinite(d)) return;
    const pct = Math.floor(video.currentTime / d * 100);
    [25, 50, 75].forEach(m => { if (pct >= m && !hit[m]) { hit[m] = true; track('video_progress', Object.assign({ video_percent: m }, meta)); } });
  });
  video.addEventListener('ended', () => { if (!done) { done = true; track('video_complete', Object.assign({ video_percent: 100 }, meta)); } });
}
// Story pages render their film as a plain iframe (YouTube) or a <video> (Media Library file);
// both report the same watch events.
function initStoryVideoTracking() {
  document.querySelectorAll('.story-single-video video').forEach(video => {
    const src = video.currentSrc || video.getAttribute('src') || '';
    watchVideoFile(video, { video_title: document.title, video_provider: 'file', video_id: src.split('/').pop(), video_placement: 'story' });
  });
  document.querySelectorAll('.story-single-video iframe[src*="youtube.com/embed/"]').forEach(iframe => {
    const ytId = (iframe.src.match(/embed\/([\w-]{11})/) || [])[1] || '';
    if (!/enablejsapi=1/.test(iframe.src)) iframe.src = ytEmbedSrc(iframe.src);
    watchYouTube(iframe, { video_title: document.title, video_provider: 'youtube', video_id: ytId, video_placement: 'story' });
  });
}

// ── WordPress phone menu: parents toggle their sub-menu instead of navigating ──
// Elementor Pro runs SmartMenus in its "default" collapsible mode: the first tap on Services opens
// the sub-menu and the second tap (text or arrow) follows the link, so the sub-menu can never be
// closed by hand. "accordion-toggle" makes every tap on the parent open/close it (and closes the
// other open parent); the parent pages are reachable through their "All …" sub-items instead.
function initMobileMenuToggle() {
  let tries = 0;
  const arm = () => {
    const ul = document.querySelector('nav.elementor-nav-menu--dropdown .elementor-nav-menu');
    if (!ul) return;
    const sm = window.jQuery && window.jQuery(ul).data('smartmenus');
    if (!sm) { if (tries++ < 40) setTimeout(arm, 250); return; }
    sm.opts.collapsibleBehavior = 'accordion-toggle';
  };
  arm();
}

// ── Lead attribution: keep campaign data for the session and stamp it on every form ──
function initLeadTracking() {
  const KEY = 'w270_lead_src';
  const params = new URLSearchParams(location.search);
  let data = {};
  try { data = JSON.parse(sessionStorage.getItem(KEY) || '{}'); } catch (e) { data = {}; }
  const keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'msclkid'];
  let fresh = false;
  // A new campaign touch replaces the whole set, so one lead never mixes two campaigns.
  if (keys.some(k => params.get(k))) {
    data = {};
    keys.forEach(k => { const v = params.get(k); if (v) data[k] = v; });
    data.landing_page = location.pathname + location.search;
    fresh = true;
  }
  if (!data.landing_page) { data.landing_page = location.pathname + location.search; fresh = true; }
  if (!data.referrer && document.referrer && !document.referrer.includes(location.host)) { data.referrer = document.referrer; fresh = true; }
  if (fresh) { try { sessionStorage.setItem(KEY, JSON.stringify(data)); } catch (e) {} }
  document.querySelectorAll('[data-lead-field]').forEach(el => { el.value = data[el.dataset.leadField] || ''; });
  // Direct scheduler links (landing-page CTAs) carry the campaign values too, as the embed does;
  // Calendly hands them back in the booking webhook, so the lead keeps its attribution.
  document.querySelectorAll('a[href*="calendly.com/"]').forEach(a => {
    try {
      const u = new URL(a.href);
      Object.entries(data).forEach(([k, v]) => { if (v && /^utm_|^gclid$|^msclkid$/.test(k)) u.searchParams.set(k, v); });
      a.href = u.toString();
    } catch (e) {}
    // The GA cookies may only appear after this runs, so stamp them when the link is used.
    const stamp = () => { try { a.href = withGaIds(a.href); } catch (e) {} };
    a.addEventListener('pointerdown', stamp);
    a.addEventListener('click', stamp);
  });
  fillGravityFormFields(data);
  return data;
}

// ── GA4 visitor IDs for Calendly ──
// Calendly bookings reach WordPress from Calendly's server, without the visitor's cookies, so the
// server-side generate_lead event (mu-plugin 270west-ga4-server-events) cannot see the GA session.
// Calendly hands back salesforce_uuid in the booking webhook's "tracking"; carry the GA client and
// session IDs in it as "ga.<client_id>.<session_id>" (inc/calendly.php reads them back).
function gaIds() {
  const get = name => { const m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)')); return m ? decodeURIComponent(m[1]) : ''; };
  const ga = get('_ga').split('.');
  if (ga.length < 4 || !/^\d+$/.test(ga[2]) || !/^\d+$/.test(ga[3])) return null;
  const stream = ((window.W270 && window.W270.ga4) || '').replace(/^G-/, '');
  const raw = stream ? get('_ga_' + stream) : '';
  let session = '';
  if (raw.startsWith('GS2.')) { const m = raw.match(/\.s(\d+)/); session = m ? m[1] : ''; }
  else { const p = raw.split('.'); session = /^\d+$/.test(p[2] || '') ? p[2] : ''; }
  return { client: ga[2] + '.' + ga[3], session };
}
function withGaIds(url) {
  const ids = gaIds();
  if (!ids) return url;
  const u = new URL(url);
  u.searchParams.set('salesforce_uuid', 'ga.' + ids.client + (ids.session ? '.' + ids.session : ''));
  return u.toString();
}

// WordPress renders the team's Gravity Forms, whose hidden fields are named input_<form>_<id>.
// The theme publishes the id -> parameter map. The browser's own session values win: a full-page
// cache (GoDaddy keys pages by path alone) can serve HTML whose server-filled hidden fields carry
// another visitor's campaign, so a value rendered into the page is only kept when this session has
// no attribution of its own.
function fillGravityFormFields(data) {
  const map = (window.W270 && window.W270.gfFields) || null;
  if (!map) return;
  const own = Object.keys(data).some(k => /^utm_|^gclid$|^msclkid$/.test(k) && data[k]);
  const fill = () => Object.keys(map).forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    if (own || !el.value) el.value = data[map[id]] || '';
  });
  fill();
  // AJAX submissions and validation errors re-render the form, clearing the values.
  if (window.jQuery) window.jQuery(document).on('gform_post_render', fill);
}

// ── Google Ads conversion for a Calendly booking ──
// The embedded widget posts "calendly.event_scheduled" to this page once a time is booked.
// The page's Google tag (Site Kit) only configures GA4, so configure the Ads destination before
// sending the conversion; without that gtag drops an event sent to an unconfigured destination.
const ADS_ID = 'AW-11353052442';
const ADS_CALENDLY_BOOKING = ADS_ID + '/cUFYCLfsgMMdEJqqx6Uq';
function adsGtag() {
  window.dataLayer = window.dataLayer || [];
  if (typeof window.gtag !== 'function') window.gtag = function () { window.dataLayer.push(arguments); };
  if (!document.querySelector('script[src*="googletagmanager.com/gtag/js"]')) {
    const s = document.createElement('script');
    s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + ADS_ID;
    document.head.appendChild(s);
    window.gtag('js', new Date());
  }
  if (!adsGtag.configured) { window.gtag('config', ADS_ID, { send_page_view: false }); adsGtag.configured = true; }
  return window.gtag;
}
function initCalendlyConversion() {
  if (initCalendlyConversion.done) return;
  initCalendlyConversion.done = true;
  const sent = new Set();
  window.addEventListener('message', e => {
    if (!/^https:\/\/([a-z0-9-]+\.)?calendly\.com$/.test(e.origin)) return;
    if (!e.data || e.data.event !== 'calendly.event_scheduled') return;
    const invitee = (e.data.payload && e.data.payload.invitee && e.data.payload.invitee.uri) || '';
    const id = invitee.split('/').pop();
    if (sent.has(id || '-')) return;
    sent.add(id || '-');
    const params = { send_to: ADS_CALENDLY_BOOKING };
    if (id) params.transaction_id = id; // lets Google Ads de-duplicate a repeated booking event
    adsGtag()('event', 'conversion', params);
    track('calendly_booking', { scheduler: 'calendly' });
  });
}

// ── Scheduler embed (Calendly today, our own booking plugin later) ──
function initScheduler(lead) {
  const host = document.getElementById('consult-scheduler');
  if (!host) return;
  const url = host.dataset.schedulerUrl;
  if (!url) return; // no link configured yet: the sample scheduler stays in place
  const sample = document.getElementById('consult-widget');
  const note = document.querySelector('.consult-sample-note');
  if (sample) sample.remove();
  if (note) note.remove();
  // The events kiosk takes its campaign values (rep, event…) from the link the iPad was opened with
  // and keeps them on the device, so every reload and reset books under the same values until a
  // link with different UTMs is opened. Without any, the defaults in data-scheduler-url apply.
  const kiosk = host.hasAttribute('data-kiosk');
  if (kiosk) lead = kioskUtms();
  const u = new URL(url);
  if (kiosk && Object.keys(lead).length) [...u.searchParams.keys()].filter(k => /^utm_/.test(k)).forEach(k => u.searchParams.delete(k));
  Object.entries(lead || {}).forEach(([k, v]) => { if (v && /^utm_|^gclid$|^msclkid$/.test(k)) u.searchParams.set(k, v); });
  u.searchParams.set('hide_gdpr_banner', '1');
  if (/calendly\.com/.test(u.hostname)) {
    const div = document.createElement('div');
    div.className = 'calendly-inline-widget';
    div.dataset.url = withGaIds(u.toString());
    div.style.minWidth = '320px';
    div.style.height = (host.dataset.schedulerHeight || 720) + 'px';
    host.appendChild(div);
    const css = document.createElement('link');
    css.rel = 'stylesheet'; css.href = 'https://assets.calendly.com/assets/external/widget.css';
    document.head.appendChild(css);
    const js = document.createElement('script');
    js.src = 'https://assets.calendly.com/assets/external/widget.js'; js.async = true;
    // Blocked or slow embed: offer the calendar as a plain link so it is always reachable.
    const fallback = () => {
      if (host.querySelector('iframe') || host.querySelector('.consult-scheduler-fallback')) return;
      const a = document.createElement('a');
      a.className = 'btn btn-primary consult-scheduler-fallback';
      a.href = u.toString(); a.target = '_blank'; a.rel = 'noopener';
      a.textContent = 'Open the calendar to choose a time \u2192';
      div.style.height = 'auto';
      host.appendChild(a);
    };
    js.onerror = fallback;
    setTimeout(fallback, 8000);
    initCalendlyConversion();
    // On a first visit straight to this page the GA tag may not have set its cookies yet: give it up
    // to 1.5s so the booking carries the visitor's GA IDs, then load the widget either way.
    let waited = 0;
    const load = () => {
      if (!gaIds() && waited < 1500) { waited += 250; setTimeout(load, 250); return; }
      div.dataset.url = withGaIds(u.toString());
      document.body.appendChild(js);
    };
    load();
  } else {
    const frame = document.createElement('iframe');
    frame.src = u.toString();
    frame.title = 'Book a consult';
    frame.loading = 'lazy';
    frame.style.cssText = 'width:100%;border:0;height:' + (host.dataset.schedulerHeight || 720) + 'px';
    host.appendChild(frame);
  }
}


// ── Events kiosk: campaign values that survive reloads ──
// A link carrying any utm_ value replaces the saved set (localStorage, so it outlives the browser
// session); a load without them restores the saved set and puts it back in the address bar.
function kioskUtms() {
  const KEY = 'w270_kiosk_utms';
  const keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
  const params = new URLSearchParams(location.search);
  let set = {};
  if (keys.some(k => params.get(k))) {
    keys.forEach(k => { const v = params.get(k); if (v) set[k] = v; });
    try { localStorage.setItem(KEY, JSON.stringify(set)); } catch (e) {}
  } else {
    try { set = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { set = {}; }
    if (Object.keys(set).length) {
      Object.entries(set).forEach(([k, v]) => params.set(k, v));
      try { history.replaceState(null, '', location.pathname + '?' + params.toString() + location.hash); } catch (e) {}
    }
  }
  return set;
}

// ── Events kiosk (iPads at in-person events): reset between people ──
// "Start over" reloads the page; a finished booking shows a short note, then reloads, so the next
// person never sees the previous person's details or confirmation.
function initKiosk() {
  const host = document.querySelector('#consult-scheduler[data-kiosk]');
  if (!host) return;
  const reset = () => location.replace(location.pathname + location.search);
  document.querySelectorAll('[data-kiosk-reset]').forEach(b => b.addEventListener('click', reset));
  let done = false;
  window.addEventListener('message', e => {
    if (done || !/calendly\.com$/.test((() => { try { return new URL(e.origin).hostname; } catch (x) { return ''; } })())) return;
    if (!e.data || e.data.event !== 'calendly.event_scheduled') return;
    done = true;
    // Built here: the page builder keeps no class or hook on a plain paragraph.
    const note = document.createElement('p');
    note.className = 'lp-kiosk-done is-shown';
    note.setAttribute('role', 'status');
    note.textContent = 'Your call is booked. This screen will reset for the next person in a few seconds.';
    host.parentNode.insertBefore(note, host);
    setTimeout(reset, 20000);
  });
}

// ── Landing page lead forms: confirm in place, push a dataLayer event ──
function initLandingForms() {
  document.querySelectorAll('.lp-form').forEach(form => {
    form.addEventListener('submit', e => {
      e.preventDefault();
      if (!form.reportValidity()) return;
      const card = form.closest('.lp-form-card');
      const done = card && card.querySelector('.lp-form-done');
      // The live site posts through Gravity Forms; this confirms the design in the prototype.
      track('lead_submit', { form_id: form.closest('[id]') ? form.closest('[id]').id : 'lead', page_type: 'landing' });
      if (done) { form.hidden = true; done.hidden = false; done.setAttribute('tabindex', '-1'); done.focus(); }
    });
  });
}

// ── Resource archives: topic/category filters and load more ──
function initArchives() {
  const chips = [...document.querySelectorAll('.filter-chip, [data-filter-link]')];
  if (!chips.length) return;
  const cards = [...document.querySelectorAll('.guide-card')];
  const featured = document.querySelector('.guide-featured');
  const entries = [...document.querySelectorAll('.news-entry')];
  const months = [...document.querySelectorAll('.news-month')];
  const empty = document.querySelector('.archive-empty');
  const more = document.getElementById('guide-more');
  const count = document.getElementById('guide-count');
  const STEP = 8;
  let shown = STEP, filter = 'all';

  function render() {
    let visible = 0;
    if (featured) {
      const match = filter === 'all' || featured.dataset.topic === filter;
      featured.hidden = !match;
      if (match) visible++;
    }
    cards.forEach(card => {
      const match = filter === 'all' || card.dataset.topic === filter;
      const within = visible < shown;
      card.hidden = !(match && within);
      if (match) visible++;
    });
    entries.forEach(e => {
      const cat = (e.querySelector('.news-cat') || {}).textContent;
      const match = filter === 'all' || cat === filter;
      e.hidden = !match;
      if (match) visible++;
    });
    months.forEach(m => { m.hidden = ![...m.querySelectorAll('.news-entry')].some(e => !e.hidden); });
    if (more) more.hidden = filter !== 'all' ? true : cards.filter(c => c.dataset.topic).length <= shown;
    if (count) count.textContent = cards.filter(c => filter === 'all' || c.dataset.topic === filter).length
      + (featured && (filter === 'all' || featured.dataset.topic === filter) ? 1 : 0);
    if (empty) empty.hidden = visible > 0;
  }
  function setFilter(value) {
    filter = value; shown = STEP;
    document.querySelectorAll('.filter-chip').forEach(c => c.setAttribute('aria-pressed', String(c.dataset.filter === value)));
    render();
  }
  chips.forEach(el => el.addEventListener('click', e => {
    e.preventDefault();
    setFilter(el.dataset.filter || el.dataset.filterLink);
  }));
  if (more) more.addEventListener('click', () => {
    const first = cards.filter(c => c.hidden)[0];
    shown += STEP; render();
    if (first) { const link = first.querySelector('a'); if (link) link.focus(); }
  });
  render();
}

// ── Init all ──
// ── Resource table of contents: the link for the section in view is .active ──
function initToc() {
  const links = [...document.querySelectorAll('.article-toc-links a[href^="#"]')];
  if (!links.length) return;
  const byId = new Map(links.map(a => [a.getAttribute('href').slice(1), a]));
  const headings = [...byId.keys()].map(id => document.getElementById(id)).filter(Boolean);
  if (!headings.length) return;
  let lock = 0;
  const setActive = (id) => links.forEach(a => a.classList.toggle('active', a.getAttribute('href') === '#' + id));
  // Clicking a link marks it at once; the observer takes over again once the jump has settled.
  links.forEach(a => a.addEventListener('click', () => { setActive(a.getAttribute('href').slice(1)); lock = Date.now() + 800; }));
  // The section whose heading was last scrolled past the header line is the current one.
  const headerH = () => (document.querySelector('.site-header') || { offsetHeight: 90 }).offsetHeight;
  const update = () => {
    if (Date.now() < lock) return;
    const line = headerH() + 24;
    let current = headings[0];
    for (const h of headings) { if (h.getBoundingClientRect().top <= line) current = h; else break; }
    setActive(current.id);
  };
  window.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update);
  update();
}

document.addEventListener('DOMContentLoaded', function() {
  initToc();
  initMobileMenu();
  initHeaderScroll();

  // Inject compass rose where placeholder exists
  document.querySelectorAll('[data-compass]').forEach(el => {
    const size = el.dataset.size || 340;
    const stroke = el.dataset.stroke || '#A0B5C1';
    const sw = el.dataset.sw || 1;
    el.innerHTML = compassRoseSVG(size, stroke, sw, 270);
  });

  // Inject image placeholders
  document.querySelectorAll('[data-imgph]').forEach(el => {
    el.innerHTML = imgPlaceholder(
      el.dataset.label || 'Image',
      el.dataset.spec || '',
      el.dataset.aspect || '16/10',
      el.dataset.note || '',
      el.dataset.dark === 'true'
    );
  });

  initDecor();
  initPhotos();
  initArchives();
  initLandingForms();
  const w270Lead = initLeadTracking();
  initScheduler(w270Lead);
  initKiosk();
  initVideoLightbox();
  initStoryVideoTracking();
  initMobileMenuToggle();
  // WordPress builds the FAQ as an Elementor accordion; on a page whose items all start open
  // (the FAQ page itself) the widget can only open the first, so open the rest here.
  document.querySelectorAll('.w-faq-open details:not([open])').forEach(d => {
    d.open = true;
    const summary = d.querySelector('summary');
    if (summary) summary.setAttribute('aria-expanded', 'true');
  });
  initStoryGrid();
  initQuiz();
  if (document.getElementById('consult-widget')) initConsultWidget('consult-widget');
  requestAnimationFrame(() => requestAnimationFrame(initScrollReveal));
});
