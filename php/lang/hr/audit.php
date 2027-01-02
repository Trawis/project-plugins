<?php

declare(strict_types=1);

// Actions of the base. An app names its own in lang/<language>/audit.php; dots become underscores.
return [
    'sign_in' => 'Prijava',
    'sign_in_refused' => 'Neuspjela prijava (kriva lozinka ili neaktivan račun)',
    'sign_in_locked' => 'Prijava zaustavljena zbog previše pokušaja',
    'backup_download' => 'Preuzeta sigurnosna kopija',
    'password_change' => 'Promjena vlastite lozinke',
    'password_recover' => 'Nova lozinka poveznicom iz poruke',
    'password_set' => 'Postavljanje lozinke drugom računu',
    'invitation_send' => 'Slanje pozivnice',
    'invitation_link' => 'Izdavanje poveznice za aktivaciju',
    'account_activate' => 'Aktivacija računa',
    'privacy_copy' => 'Preuzeta kopija osobnih podataka',
    'privacy_remove' => 'Uklonjeni osobni podaci',
];
