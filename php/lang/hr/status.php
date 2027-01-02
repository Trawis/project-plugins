<?php

declare(strict_types=1);

return [
    'title' => 'Stanje sustava',
    'warnings' => 'Upozorenja',
    'no_warnings' => 'Nema upozorenja.',
    'warning' => [
        'task_never' => 'Zadatak „:task” još se nije pokrenuo. Provjerite je li cron podešen na hostingu.',
        'task_late' => 'Zadatak „:task” kasni. Provjerite radi li cron na hostingu.',
        'task_failed' => 'Zadatak „:task” nije uspio. Razlog potražite među nedavnim pogreškama.',
        'debug' => 'Uključen je način za razvoj. U datoteci .env postavite APP_DEBUG na false.',
        'mail' => 'Postavke e-pošte nisu potpune. Provjerite SMTP_* i MAIL_FROM u datoteci .env.',
        'push_math' => 'Za brže slanje push obavijesti uključite PHP ekstenziju GMP ili BCMath.',
        'proxy' => 'Posjetitelji dolaze preko posrednika (na primjer Cloudflare), a aplikacija vidi samo njegovu adresu :address. Zato svi dijele isto ograničenje pokušaja. U datoteku .env upišite TRUSTED_PROXIES=cloudflare ili adresu posrednika.',
        'disk' => 'Na disku je ostalo samo :size MB.',
    ],
    'tasks' => 'Zakazani zadaci',
    'task' => ['name' => 'Zadatak', 'state' => 'Stanje', 'started' => 'Zadnje pokretanje', 'succeeded' => 'Zadnji uspjeh'],
    'mail' => [
        'title' => 'E-pošta',
        'help' => 'Probna poruka stiže na adresu vašeg računa.',
        'send' => 'Pošalji probnu poruku',
        'sent' => 'Probna poruka predana je poslužitelju za adresu :address. Provjerite i neželjenu poštu.',
    ],
    'errors' => 'Nedavne pogreške',
    'errors_help' => 'Unesene vrijednosti i adrese skrivene su. Cijeli zapis je u privatnim datotekama zapisnika.',
    'no_errors' => 'U zapisniku nema pogrešaka.',
    'log' => ['title' => 'Dnevnik promjena', 'empty' => 'Još nema zapisa.', 'when' => 'Vrijeme', 'who' => 'Tko', 'what' => 'Radnja', 'about' => 'Na što se odnosi', 'nobody' => 'Aplikacija'],
    'versions' => 'Verzije',
    'version' => ['base' => 'Zajednička osnova', 'laravel' => 'Laravel', 'php' => 'PHP', 'database' => 'Baza podataka'],
];
