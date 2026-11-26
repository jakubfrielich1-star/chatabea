# Chata Bea – web s rezerváciami

## Čo je v priečinku

| Súbor / priečinok | Na čo slúži |
|---|---|
| `index.html`, `style.css`, `script.js` | samotný web |
| `booking.js` | kalendár a rezervačný formulár na webe |
| `config.php` | **nastavenia – jediný súbor, ktorý treba upraviť** |
| `api/` | serverová časť: obsadenosť a príjem rezervácií |
| `admin/` | administrácia rezervácií (adresa `tvoj-web.sk/admin/`) |
| `ical.php` | export obsadenosti pre Megaubytovanie / Booking |
| `inc/` | spoločný kód (nemeniť) |
| `data/` | sem sa automaticky uloží databáza rezervácií |
| `img/` | fotky |

## 1. Hosting

Rezervácie potrebujú hosting s **PHP 8 a SQLite**. To má prakticky každý bežný slovenský webhosting
(napr. Websupport, Webglobe, Active24). Netreba nastavovať žiadnu databázu – vytvorí sa sama.

## 2. Nastav `config.php`

- `owner_email` – kam majú chodiť nové rezervácie
- `mail_from` – odosielateľ e-mailov, musí byť adresa **na tvojej doméne** (napr. `rezervacie@chatabea.sk`), inak môžu e-maily padať do spamu. Adresu si vytvor v administrácii hostingu.
- `site_url` – adresa webu
- `admin_password` – **heslo do administrácie, určite ho zmeň**
- `ical_key` – ľubovoľný dlhý náhodný text
- ceny (`price_night`, `price_weekend`) a minimálny počet nocí

## 3. Nahraj na hosting

Celý priečinok nahraj cez FTP (v PhpStorme: Tools → Deployment) do koreňa webu (`public_html` / `www`).
Priečinok `data/` musí byť zapisovateľný (väčšinou je automaticky).

## 4. Vyskúšaj

1. Otvor web, v kalendári vyber termín a pošli skúšobnú rezerváciu.
2. Mal by ti prísť e-mail a hosťovi potvrdenie o prijatí.
3. Otvor `tvoj-web.sk/admin/`, prihlás sa heslom z `config.php` a rezerváciu potvrď alebo zmaž.

## Ako to funguje

1. Hosť vyberie termín v kalendári a vyplní formulár.
2. Termín sa hneď zablokuje (stav **Čaká**), aby ho nikto iný nezobral.
3. Tebe príde e-mail, hosťovi potvrdenie o prijatí.
4. V administrácii rezerváciu **potvrdíš** (hosťovi príde e-mail – môžeš pripísať napr. číslo účtu na zálohu)
   alebo **zamietneš** (termín sa uvoľní).
5. Termíny obsadené inak (telefón, Megaubytovanie) zablokuješ v administrácii v časti **Zablokovať termín**.

## Prepojenie s Megaubytovaním (aby nevznikli dvojité rezervácie)

- **Z webu na Megaubytovanie:** odkaz z administrácie (časť „Prepojenie“) vlož na Megaubytovaní do synchronizácie kalendára (iCal).
- **Z Megaubytovania na web:** na Megaubytovaní nájdi export kalendára (iCal odkaz) a vlož ho do `config.php` do `ical_import`.
  Kalendár na webe sa potom obnovuje každých 30 minút.

Ak Megaubytovanie synchronizáciu neponúka, obsadené termíny jednoducho zablokuj v administrácii.

## Testovanie na vlastnom počítači (PhpStorm)

Na počítači musí byť nainštalované PHP. V termináli PhpStormu v priečinku webu spusti:

```
php -S localhost:8000
```

a otvor `http://localhost:8000`. E-maily sa lokálne neodošlú (uvidíš ich v `data/mail.log`), všetko ostatné funguje.

> Keď otvoríš iba `index.html` dvojklikom, web sa zobrazí, ale kalendár napíše, že sa nepodarilo načítať obsadenosť – rezervácie fungujú iba cez PHP server.

## Ochrana osobných údajov

Web zbiera meno, e-mail a telefón hostí. Pridaj na web stránku so zásadami ochrany osobných údajov (GDPR)
a odkaz na ňu daj k zaškrtávaciemu políčku so súhlasom vo formulári.
