<?php

declare(strict_types=1);

return [
    'password_rules' => 'Lozinka mora imati najmanje 8 znakova, najviše 72 bajta i podudarati se s potvrdom.',
    'password_common' => 'Ta se lozinka prva isprobava pri provalama. Odaberite manje očitu, na primjer nekoliko nepovezanih riječi.',
    'password_current' => 'Trenutačna lozinka nije ispravna.',
    'password_help' => 'Najmanje 8 znakova. Česte lozinke i vaša adresa e-pošte nisu dopuštene.',
    'sign_in' => [
        'ok' => 'Prijavljeni ste.',
        'refused' => 'Prijava nije uspjela. Provjerite adresu e-pošte i lozinku.',
        'too_many' => 'Previše pokušaja. Pokušajte ponovno kasnije.',
        'captcha' => 'Sigurnosna provjera nije uspjela. Pokušajte ponovno.',
    ],
    'page' => ['request' => 'Zaboravljena lozinka', 'reset' => 'Nova lozinka', 'activate' => 'Aktivirajte račun'],
    'field' => ['email' => 'Adresa e-pošte', 'link' => 'Cijela poveznica iz poruke', 'password' => 'Nova lozinka', 'password_confirmation' => 'Ponovite lozinku'],
    'button' => ['request' => 'Pošalji poveznicu', 'reset' => 'Spremi lozinku', 'activate' => 'Aktiviraj račun'],
    'back' => 'Natrag na prijavu',
    'recovery' => [
        'off' => 'Slanje e-pošte nije uključeno. Za novu lozinku obratite se administratoru.',
        'sent' => 'Ako račun postoji i aktivan je, poslat ćemo vam poveznicu za postavljanje nove lozinke.',
        'invalid' => 'Poveznica nije valjana ili je istekla.',
        'again' => 'Zatraži novu poveznicu',
        'done' => 'Lozinka je promijenjena. Prijavite se ponovno.',
        'subject' => ':app – Postavljanje nove lozinke',
        'body' => "Za postavljanje nove lozinke u aplikaciji :app otvorite poveznicu. Vrijedi :minutes minuta:\n:url\n\nAko niste zatražili promjenu lozinke, zanemarite ovu poruku.",
    ],
    'changed' => [
        'subject' => ':app – Lozinka je promijenjena',
        'body' => "Lozinka vašeg računa u aplikaciji :app promijenjena je :time.\n\nAko ste to bili vi, ne trebate ništa učiniti. Ako niste, odmah postavite novu lozinku na stranici za prijavu (:url) i javite se administratoru.",
    ],
    'invitation' => [
        'invalid' => 'Poveznica za aktivaciju nije valjana, iskorištena je ili je istekla. Zatražite novu od administratora.',
        'done' => 'Račun je aktiviran. Prijavite se svojom novom lozinkom.',
        'subject' => ':app – Aktivirajte račun',
        'body' => "Pozdrav :name,\n\nadministrator vas je pozvao u aplikaciju :app.\n\nZa aktivaciju računa i postavljanje lozinke otvorite poveznicu. Vrijedi :hours sata:\n:url\n\nAko ne očekujete ovu pozivnicu, zanemarite poruku.",
    ],
];
