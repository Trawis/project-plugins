<?php

declare(strict_types=1);

return [
    'home' => 'Otvori početnu stranicu aplikacije :app',
    '403' => ['title' => 'Pristup nije dopušten', 'text' => 'Nemate ovlasti za ovu stranicu ili trebate ponovnu prijavu.'],
    '404' => ['title' => 'Stranica nije pronađena', 'text' => 'Provjerite adresu ili krenite od početne stranice.'],
    '419' => ['title' => 'Obrazac je istekao', 'text' => 'Vratite se na prethodnu stranicu, osvježite je i pokušajte ponovno.'],
    '429' => ['title' => 'Previše zahtjeva', 'text' => 'Pričekajte trenutak i pokušajte ponovno.'],
    '500' => ['title' => 'Došlo je do pogreške', 'text' => 'Zahtjev nije dovršen. Pokušajte ponovno kasnije.'],
    '503' => ['title' => 'Usluga privremeno nije dostupna', 'text' => 'Aplikacija se održava ili je privremeno nedostupna. Pokušajte ponovno kasnije.'],
    // Answers of the API: code => text. The app's own lang/hr/errors.php comes first.
    'codes' => [
        'captcha_failed' => 'Sigurnosna provjera nije uspjela. Pokušajte ponovno.',
        'invalid' => 'Provjerite unesene podatke.',
        'invalid_request' => 'Zahtjev nije ispravan. Osvježite stranicu i pokušajte ponovno.',
        'method_not_allowed' => 'Ova radnja ovdje nije moguća.',
        'not_allowed' => 'Nemate ovlasti za ovu radnju.',
        'not_authenticated' => 'Prijavite se ponovno.',
        'not_found' => 'Traženi sadržaj nije pronađen.',
        'page_expired' => 'Stranica je istekla. Osvježite je i pokušajte ponovno.',
        'rate_limited' => 'Previše zahtjeva. Pričekajte trenutak i pokušajte ponovno.',
        'request_failed' => 'Zahtjev nije dovršen. Pokušajte ponovno kasnije.',
        'request_too_large' => 'Poslani podaci su preveliki.',
        'unavailable' => 'Usluga privremeno nije dostupna. Pokušajte ponovno kasnije.',
    ],
];
