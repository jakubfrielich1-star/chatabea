<?php
// =========================================================
// Chata Bea – nastavenia rezervačného systému
// Toto je jediný súbor, ktorý treba pred spustením upraviť.
// =========================================================
return [
    // Kam majú chodiť nové rezervácie
    'owner_email'    => 'info@chatabea.sk',
    'owner_name'     => 'Bystrík Frielich',
    'owner_phone'    => '0915 526 696',

    // Odosielateľ e-mailov – musí byť adresa na tvojej doméne (napr. rezervacie@chatabea.sk),
    // inak môžu e-maily padať do spamu.
    'mail_from'      => 'rezervacie@chatabea.sk',
    'site_name'      => 'Chata Bea',
    'site_url'       => 'https://www.chatabea.sk',

    // Heslo do administrácie (/admin). ZMEŇ HO!
    'admin_password' => 'ZmenMa-2026!',

    // Ceny za celú chatu a noc
    'price_night'    => 115,   // bežná noc
    'price_weekend'  => 180,   // noc z piatka na sobotu a zo soboty na nedeľu
    'min_nights'     => 2,

    // Synchronizácia s Megaubytovanie / Booking (iCal).
    // Vlož sem odkazy na ich kalendáre (export iCal) – dni obsadené tam sa zablokujú aj tu.
    // Príklad: 'https://www.megaubytovanie.sk/ical/xxxxx.ics'
    'ical_import'    => [
        // '',
    ],

    // Tajný kľúč pre export kalendára (ical.php?key=...). Zmeň na náhodný text.
    'ical_key'       => 'zmen-ma-na-nahodny-text',

    // Priečinok s databázou rezervácií. Najbezpečnejšie je mimo verejného webu,
    // napr. __DIR__ . '/../chata-data'. Ak necháš data/, chráni ho súbor .htaccess (Apache).
    'data_dir'       => __DIR__ . '/data',
];
