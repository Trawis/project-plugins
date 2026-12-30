<?php

declare(strict_types=1);

return [
    'failure' => [
        'off' => 'Slanje e-pošte nije uključeno.',
        'settings' => 'Postavke e-pošte nisu potpune ili ispravne.',
        'connection' => 'Poslužitelj e-pošte nije dostupan. Provjerite adresu i port.',
        'encryption' => 'Šifrirana veza s poslužiteljem e-pošte nije uspjela. Provjerite vrstu zaštite, port i certifikat.',
        'sign_in' => 'Poslužitelj e-pošte odbio je prijavu. Provjerite korisničko ime i lozinku.',
        'sender' => 'Poslužitelj e-pošte ne prihvaća adresu pošiljatelja.',
        'recipient' => 'Adresa primatelja nije ispravna ili je poslužitelj ne prihvaća.',
        'unknown' => 'Poruka nije poslana. Pokušajte ponovno kasnije.',
    ],
    'test' => [
        'subject' => ':app – Probna poruka',
        'body' => "Ovo je probna poruka aplikacije :app.\n\nAko ste je primili, slanje e-pošte radi.",
        'sent' => 'Poslužitelj e-pošte preuzeo je probnu poruku. Provjerite je li stigla.',
    ],
];
