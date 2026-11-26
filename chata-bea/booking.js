// =========================================================
// Chata Bea – rezervačný kalendár a formulár
// Komunikuje so serverom: api/availability.php a api/book.php
// =========================================================
{
  const API = 'api/';
  const MONTHS = ['Január', 'Február', 'Marec', 'Apríl', 'Máj', 'Jún', 'Júl', 'August', 'September', 'Október', 'November', 'December'];
  const DAYS = ['Po', 'Ut', 'St', 'Št', 'Pi', 'So', 'Ne'];

  const $ = id => document.getElementById(id);
  const monthsEl = $('calMonths');
  const note = $('calNote');
  const form = $('bookForm');
  const msg = $('bookMsg');

  // Nastavenia (prepíšu sa údajmi zo servera)
  let conf = { minNights: 2, priceNight: 115, priceWeekend: 180, today: iso(new Date()) };
  let busy = new Set();          // obsadené noci (dátum noci = deň príchodu)
  let online = false;
  let view = firstOfMonth(new Date());
  let from = null, to = null;

  // ---------- pomocné funkcie na dátumy ----------
  function iso(d) { return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; }
  function parse(s) { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); }
  function addDays(s, n) { const d = parse(s); d.setDate(d.getDate() + n); return iso(d); }
  function firstOfMonth(d) { return new Date(d.getFullYear(), d.getMonth(), 1); }
  function nightsBetween(a, b) { return Math.round((parse(b) - parse(a)) / 86400000); }
  function nice(s) { const d = parse(s); return `${d.getDate()}. ${d.getMonth() + 1}. ${d.getFullYear()}`; }
  function rangeFree(a, b) { for (let d = a; d < b; d = addDays(d, 1)) if (busy.has(d)) return false; return true; }
  function price(a, b) {
    let sum = 0;
    for (let d = a; d < b; d = addDays(d, 1)) {
      const dow = parse(d).getDay(); // 5 = piatok, 6 = sobota
      sum += (dow === 5 || dow === 6) ? conf.priceWeekend : conf.priceNight;
    }
    return sum;
  }

  // ---------- načítanie obsadenosti ----------
  async function load() {
    try {
      const r = await fetch(API + 'availability.php', { cache: 'no-store' });
      if (!r.ok) throw new Error();
      const data = await r.json();
      conf = { ...conf, ...data };
      busy = new Set();
      for (const b of data.busy) for (let d = b.from; d < b.to; d = addDays(d, 1)) busy.add(d);
      online = true;
      note.textContent = '';
    } catch {
      online = false;
      note.innerHTML = 'Kalendár obsadenosti sa nepodarilo načítať. Termín nám prosím overte na <a href="tel:+421915526696">0915 526 696</a>.';
    }
    render();
  }

  // ---------- vykreslenie kalendára ----------
  function monthHtml(start) {
    const y = start.getFullYear(), m = start.getMonth();
    const offset = (start.getDay() + 6) % 7;            // pondelok = prvý deň
    const count = new Date(y, m + 1, 0).getDate();
    let cells = '<span class="cd empty"></span>'.repeat(offset);
    for (let day = 1; day <= count; day++) {
      const d = iso(new Date(y, m, day));
      const past = d < conf.today;
      const isBusy = busy.has(d);
      const cls = ['cd'];
      if (past) cls.push('past');
      else if (isBusy) cls.push('busy');
      if (from && d === from) cls.push('start');
      if (to && d === to) cls.push('end');
      if (from && to && d > from && d < to) cls.push('in');
      // deň je klikateľný: ako príchod (voľná noc) alebo ako odchod (voľné noci od príchodu)
      const canEnd = from && !to && d > from && rangeFree(from, d);
      const disabled = past || (isBusy && !canEnd);
      cells += `<button type="button" class="${cls.join(' ')}" data-d="${d}" ${disabled ? 'disabled' : ''} aria-label="${nice(d)}${isBusy ? ', obsadené' : ''}">${day}</button>`;
    }
    return `<div class="month"><h4>${MONTHS[m]} ${y}</h4>
      <div class="dow">${DAYS.map(x => `<span>${x}</span>`).join('')}</div>
      <div class="days">${cells}</div></div>`;
  }

  function render() {
    const count = window.matchMedia('(min-width: 720px)').matches ? 2 : 1;
    let html = '';
    for (let i = 0; i < count; i++) html += monthHtml(new Date(view.getFullYear(), view.getMonth() + i, 1));
    monthsEl.innerHTML = html;
    $('calPrev').disabled = view <= firstOfMonth(parse(conf.today));
    summary();
  }

  function summary() {
    if (!$('pFrom')) return;
    $('pFrom').textContent = from ? nice(from) : 'vyberte v kalendári';
    $('pTo').textContent = to ? nice(to) : (from ? 'kliknite na deň odchodu' : '—');
    if (from && to) {
      const n = nightsBetween(from, to);
      $('pPrice').textContent = `${price(from, to).toLocaleString('sk-SK')} € · ${n} ${n < 5 ? 'noci' : 'nocí'}`;
    } else $('pPrice').textContent = '—';
  }

  // ---------- výber termínu ----------
  monthsEl.addEventListener('click', e => {
    const btn = e.target.closest('button[data-d]');
    if (!btn || btn.disabled) return;
    const d = btn.dataset.d;
    msg.textContent = ''; msg.className = 'form-msg';

    const startNew = () => { from = d; to = null; note.textContent = 'Teraz kliknite na deň odchodu.'; };
    if (!from || to || d <= from || !rangeFree(from, d)) {   // začíname nový výber
      if (busy.has(d)) return;
      startNew();
    } else {                                  // vyberáme odchod
      if (nightsBetween(from, d) < conf.minNights) { note.textContent = `Minimálny pobyt je ${conf.minNights} noci.`; return; }
      to = d;
      note.textContent = '';
    }
    render();
  });

  $('calPrev').addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() - 1, 1); render(); });
  $('calNext').addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() + 1, 1); render(); });
  window.matchMedia('(min-width: 720px)').addEventListener('change', render);

  // ---------- odoslanie rezervácie ----------
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const fd = new FormData(form);
    const data = Object.fromEntries(fd.entries());
    data.pet = fd.has('pet'); data.consent = fd.has('consent');
    data.from = from; data.to = to;

    const problem =
      !from || !to ? 'Najprv vyberte v kalendári príchod a odchod.' :
      !data.name.trim() ? 'Vyplňte meno.' :
      !/^\S+@\S+\.\S+$/.test(data.email) ? 'Zadajte platný e-mail.' :
      data.phone.replace(/\D/g, '').length < 6 ? 'Zadajte telefónne číslo.' :
      !data.consent ? 'Potvrďte súhlas so spracovaním údajov.' : '';
    if (problem) return show(problem, true);
    if (!online) return show('Rezervačný systém je momentálne nedostupný. Zavolajte nám prosím na 0915 526 696.', true);

    const btn = $('bookBtn');
    btn.disabled = true; btn.textContent = 'Odosielam…';
    try {
      const r = await fetch(API + 'book.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data),
      });
      const res = await r.json().catch(() => ({}));
      if (!r.ok || !res.ok) {
        show(res.error || 'Rezerváciu sa nepodarilo odoslať. Skúste to znova alebo nám zavolajte.', true);
        if (r.status === 409) { from = to = null; await load(); }
        return;
      }
      form.innerHTML = `<div class="done">
        <h3>Ďakujeme, rezervácia je odoslaná!</h3>
        <p>Termín <b>${nice(from)} – ${nice(to)}</b> máme pre vás zablokovaný. Na váš e-mail sme poslali zhrnutie a do 24 hodín vám rezerváciu potvrdíme.</p>
        <p class="muted">Orientačná cena: <b>${res.price} €</b> za ${res.nights} noci (bez miestneho poplatku a energií).</p>
      </div>`;
      from = to = null;
      load();
    } catch {
      show('Spojenie so serverom zlyhalo. Skúste to znova alebo nám zavolajte na 0915 526 696.', true);
    } finally {
      if (document.body.contains(btn)) { btn.disabled = false; btn.textContent = 'Odoslať rezerváciu'; }
    }
  });

  function show(text, isError) {
    msg.textContent = text;
    msg.className = 'form-msg' + (isError ? ' err' : ' ok');
  }

  load();
}
