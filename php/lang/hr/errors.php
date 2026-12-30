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
];
