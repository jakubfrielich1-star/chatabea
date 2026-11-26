// =========================================================
// Chata Bea – skript
// =========================================================

// ---------- Fotky ----------
// Všetky fotky sú v priečinku img/ (formát .webp).
// Keď chceš fotku vymeniť, stačí prepísať súbor v img/ s rovnakým názvom.
const photoUrl = name => `img/${name}.webp`;

// Vloží obrázok do prvku; ak sa nenačíta, ostane pekné pozadie s popisom.
function fillPhoto(el, name, alt) {
  const img = new Image();
  img.alt = alt;
  img.loading = 'lazy';
  img.decoding = 'async';
  img.onerror = () => { img.remove(); el.classList.add('noimg'); };
  img.src = photoUrl(name);
  el.appendChild(img);
}

// Hlavná fotka v hlavičke – ak chýba, ostane nakreslená chata
const hero = document.getElementById('heroPhoto');
hero.onerror = () => { hero.hidden = true; };
if (hero.complete && !hero.naturalWidth) hero.hidden = true;

// Fotky v sekciách (atribút data-photo v HTML)
document.querySelectorAll('[data-photo]').forEach(el =>
  fillPhoto(el, el.dataset.photo, el.dataset.alt || ''));

// ---------- Vybavenie ----------
const icons = {
  kitchen: '<path d="M4 3v8a3 3 0 0 0 3 3v7M10 3v8M7 3v6M17 21V3c-2 1-3 4-3 8h3"/>',
  fire: '<path d="M12 22c4 0 7-3 7-7 0-5-5-7-5-12-3 2-5 5-5 8-1-1-2-2-2-4-2 2-3 5-3 8 0 4 3 7 8 7z"/><path d="M12 22c-2 0-3-1.5-3-3.5S12 14 12 14s3 2.5 3 4.5S14 22 12 22z"/>',
  tree: '<path d="M12 2 5 12h4l-5 7h16l-5-7h4z"/><path d="M12 19v3"/>',
  kids: '<circle cx="12" cy="5" r="2.5"/><path d="M12 8v7M8 11h8M9 22l3-7 3 7"/>',
};
const amen = [
  ['kitchen', 'Kuchyňa', ['Rúra a keramická doska', 'Umývačka riadu', 'Kávovar a mikrovlnka', 'Chladnička s mrazničkou']],
  ['fire', 'Oddych', ['Krb, drevo v cene', 'Vírivka s hydromasážou', 'TV, satelit, Wi-Fi', 'Spoločenské hry']],
  ['tree', 'Vonku', ['Altánok, gril a ohnisko', 'Veľký trávnik a hojdačka', 'Terasa s posedením', 'Bicykle a úschova lyží']],
  ['kids', 'Pre deti', ['Ihrisko a šmykľavka', 'Trampolína a pieskovisko', 'Detská postieľka', 'Hračky a detský kútik']],
];
document.getElementById('amen').innerHTML = amen.map(([ic, title, items]) => `
  <div class="am reveal">
    <svg viewBox="0 0 24 24" aria-hidden="true">${icons[ic]}</svg>
    <h3>${title}</h3>
    <ul>${items.map(i => `<li>${i}</li>`).join('')}</ul>
  </div>`).join('');

// ---------- Hodnotenia (z Megaubytovanie.sk) ----------
const scores = [
  ['Čistota', 9.5], ['Vybavenie', 9.5], ['Služby', 9.4], ['Personál', 9.5],
  ['Poloha', 9.7], ['Aktivity', 9.5], ['Pomer cena/kvalita', 9.4],
];
document.getElementById('bars').innerHTML = scores.map(([n, v]) =>
  `<div class="bar"><span>${n}</span><b>${v.toFixed(1).replace('.', ',')}</b><i style="--w:${v * 10}%"></i></div>`).join('');

// ---------- Galéria ----------
// [názov súboru v img/, popis, kategória, veľkosť dlaždice: big / wide / nič]
const photos = [
  ['chata-hlavna', 'Chata Bea', 'von', 'big'],
  ['exterier_1', 'Chata s altánkom', 'von'],
  ['exterier', 'Pohľad na chatu a ihrisko', 'von'],
  ['exterier_3', 'Chata pri lese', 'von', 'wide'],
  ['exterier_2', 'Posedenie na terase', 'von'],
  ['exterier4', 'Záhrada', 'von'],
  ['exterier5', 'Záhrada a príjazd', 'von'],
  ['okolie10', 'Zima pri chate', 'von'],

  ['virivka_2', 'Vírivka večer', 'spa', 'big'],
  ['virivka', 'Relax vo vírivke', 'spa'],
  ['virivka4', 'Hydromasáž', 'spa'],
  ['virivka_altanok', 'Vírivka a altánok', 'spa', 'wide'],
  ['altanok1', 'Altánok a vírivka', 'spa'],
  ['altanok2', 'Posedenie v altánku', 'spa'],
  ['altanok', 'Altánok s grilom', 'spa'],
  ['virivka5', 'Vírivka s krytom', 'spa'],

  ['prizemie', 'Prízemie s krbom', 'dnu', 'big'],
  ['spolocenska_miestnost', 'Spoločenská miestnosť', 'dnu'],
  ['spolocenska_miestnost_2', 'Jedálenský kút', 'dnu'],
  ['kuchynka', 'Kuchyňa', 'dnu', 'wide'],
  ['interier', 'Kuchyňa a jedáleň', 'dnu'],
  ['kuchynka_5', 'Kuchyňa večer', 'dnu'],
  ['kuchynka_3', 'Rúra v retro štýle', 'dnu'],
  ['kuchynka_2', 'Kanvica a mikrovlnka', 'dnu'],
  ['kuchynka_4', 'Keramický drez', 'dnu'],

  ['spalna5', 'Spálňa v podkroví', 'izby', 'big'],
  ['spalna_3', 'Spálňa s prístelkou', 'izby'],
  ['spalna_2', 'Trojlôžková izba', 'izby'],
  ['spalna4', 'Dvojlôžková izba', 'izby', 'wide'],
  ['spalna_6', 'Posteľ pod oknom', 'izby'],
  ['spalna_1', 'Detský kútik s teepee', 'izby'],
  ['kupelna_2', 'Kúpeľňa so sprchou', 'izby'],
  ['kupelna_1', 'Kúpeľňa', 'izby'],

  ['okolie1', 'Oravská priehrada a Tatry', 'okolie', 'big'],
  ['okolie', 'Cesta k priehrade', 'okolie'],
  ['okolie2', 'Hrádza Oravskej priehrady', 'okolie'],
  ['okolie7', 'Západ slnka nad priehradou', 'okolie', 'wide'],
  ['okolie5', 'Oravský hrad v zime', 'okolie'],
  ['okolie8', 'Roháče', 'okolie'],
  ['okolie4', 'Vyhliadka nad Oravou', 'okolie', 'wide'],
  ['okolie3', 'Nočná vyhliadka', 'okolie'],
];
const cats = [['vsetko', 'Všetko'], ['von', 'Exteriér'], ['spa', 'Vírivka a altánok'], ['dnu', 'Kuchyňa a obývačka'], ['izby', 'Spálne a kúpeľne'], ['okolie', 'Okolie']];
const grid = document.getElementById('grid');
const chips = document.getElementById('chips');
let shown = [];

chips.innerHTML = cats.map(([k, n], i) =>
  `<button type="button" role="tab" data-cat="${k}" class="${i ? '' : 'on'}" aria-selected="${!i}">${n}</button>`).join('');

// V záložke „Všetko“ sa najprv ukáže výber najkrajších fotiek, zvyšok po kliknutí.
const PICKS = ['chata-hlavna', 'virivka_2', 'prizemie', 'spalna5', 'exterier_1', 'altanok2', 'kuchynka',
  'spalna_3', 'virivka', 'spolocenska_miestnost', 'okolie1', 'kupelna_2', 'exterier_3', 'okolie10', 'kuchynka_3', 'spalna_2'];
const moreBtn = document.getElementById('more');
let showAll = false;

function renderGrid(cat) {
  const all = photos.filter(p => cat === 'vsetko' || p[2] === cat);
  shown = cat === 'vsetko' && !showAll ? PICKS.map(n => photos.find(p => p[0] === n)) : all;
  moreBtn.parentElement.hidden = !(cat === 'vsetko' && !showAll);
  moreBtn.textContent = `Zobraziť všetkých ${photos.length} fotiek`;
  grid.innerHTML = '';
  shown.forEach(([id, cap, , size], i) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'ph reveal in';
    b.dataset.alt = cap;
    b.setAttribute('aria-label', 'Zväčšiť: ' + cap);
    b.onclick = () => openLb(i);
    fillPhoto(b, id, cap);
    grid.appendChild(b);
  });
}
chips.addEventListener('click', e => {
  const btn = e.target.closest('button');
  if (!btn) return;
  chips.querySelectorAll('button').forEach(x => { x.classList.toggle('on', x === btn); x.setAttribute('aria-selected', x === btn); });
  renderGrid(btn.dataset.cat);
});
moreBtn.addEventListener('click', () => { showAll = true; renderGrid('vsetko'); });
renderGrid('vsetko');

// ---------- Lightbox (zväčšenie fotky) ----------
const lb = document.getElementById('lb');
const lbImg = document.getElementById('lbImg');
let cur = 0;
function showLb(i) {
  cur = (i + shown.length) % shown.length;
  const [id, cap] = shown[cur];
  lbImg.src = photoUrl(id);
  lbImg.alt = cap;
}
function openLb(i) { showLb(i); lb.showModal(); }
document.getElementById('lbX').onclick = () => lb.close();
document.getElementById('lbP').onclick = () => showLb(cur - 1);
document.getElementById('lbN').onclick = () => showLb(cur + 1);
lb.addEventListener('click', e => { if (e.target === lb) lb.close(); });
document.addEventListener('keydown', e => {
  if (!lb.open) return;
  if (e.key === 'ArrowRight') showLb(cur + 1);
  if (e.key === 'ArrowLeft') showLb(cur - 1);
});

// ---------- Spokojní hostia (sekcia je v HTML skrytá, kým ju nezapneš) ----------
const guests = document.getElementById('guests');
if (guests) {
  guests.innerHTML = Array.from({ length: 20 }, (_, i) =>
    `<div class="ph"><img src="img/hostia/hostia_${String(i + 1).padStart(2, '0')}.webp" alt="Hostia pred chatou" loading="lazy"></div>`).join('');
}

// ---------- Okolie ----------
const around = [
  ['Autokino Orava', '0,5 km'], ['Plavby po priehrade', '0,9 km'],
  ['Oravská priehrada', '2,3 km'], ['Slanický ostrov umenia', '3,3 km'],
  ['Tvrdošínska nádrž', '3,5 km'], ['Laser Game Vulkán', '3,5 km'],
  ['Rozhľadňa Borová', '3,8 km'], ['Ranč u Edyho', '4,3 km'],
];
document.getElementById('around').innerHTML = around.map(([n, d]) => `<li><span>${n}</span><b>${d}</b></li>`).join('');

// ---------- Kalkulačka ----------
const state = { nights: 3, rate: 115 };
const limits = { nights: [2, 30] };
const $ = id => document.getElementById(id);
const eur = n => n.toLocaleString('sk-SK') + ' €';

function calc() {
  $('nights').textContent = state.nights;
  const lines = [
    [`Ubytovanie ${state.nights} × ${state.rate} €`, state.nights * state.rate],
  ];
  if ($('energy').checked) lines.push(['Energie', 50]);
  if ($('pet').checked) lines.push(['Psík', 20]);
  $('sum').textContent = eur(lines.reduce((s, l) => s + l[1], 0));
  $('lines').innerHTML = lines.map(([t, v]) => `<li><span>${t}</span><span>${eur(v)}</span></li>`).join('');
}
document.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () => {
  const [key, d] = b.dataset.step.split(':');
  const [min, max] = limits[key];
  state[key] = Math.min(max, Math.max(min, state[key] + +d));
  calc();
}));
$('season').addEventListener('click', e => {
  const b = e.target.closest('button');
  if (!b) return;
  $('season').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b));
  state.rate = +b.dataset.rate;
  calc();
});
['energy', 'pet'].forEach(id => $(id).addEventListener('change', calc));
calc();

// ---------- Navigácia: zmena pozadia pri scrollovaní + aktívna sekcia ----------
const nav = $('nav');
const onScroll = () => {
  nav.classList.toggle('solid', scrollY > 40);
  document.body.classList.toggle('scrolled', scrollY > innerHeight * 0.8);
};
addEventListener('scroll', onScroll, { passive: true });
onScroll();

const navLinks = [...document.querySelectorAll('.links a')];
const spy = new IntersectionObserver(entries => entries.forEach(en => {
  if (en.isIntersecting) navLinks.forEach(a => a.classList.toggle('on', a.hash === '#' + en.target.id));
}), { rootMargin: '-45% 0px -50% 0px' });
document.querySelectorAll('section[id]').forEach(s => spy.observe(s));

// ---------- Jemné objavovanie prvkov ----------
document.querySelectorAll('.head, .about-txt, .collage, .room, .rate, .calc, .big-score, .form, .spa-photos, .spa-txt, .mosaic').forEach(el => el.classList.add('reveal'));
const rev = new IntersectionObserver(entries => entries.forEach(en => {
  if (en.isIntersecting) { en.target.classList.add('in'); rev.unobserve(en.target); }
}), { threshold: .12 });
document.querySelectorAll('.reveal:not(.in)').forEach(el => rev.observe(el));
