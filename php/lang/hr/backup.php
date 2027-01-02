<?php

declare(strict_types=1);

return [
    'title' => 'Sigurnosna kopija',
    'help' => 'Preuzima jednu ZIP datoteku s bazom podataka, postavkama i privatnim datotekama. Napravite je prije svake nadogradnje.',
    'secret' => 'Datoteka sadrži lozinke za bazu i e-poštu te osobne podatke. Čuvajte je na sigurnom mjestu i nikome je ne šaljite.',
    'last' => 'Zadnja preuzeta kopija: :time',
    'never' => 'Kopija još nije preuzeta.',
    'password' => 'Vaša lozinka',
    'download' => 'Preuzmi kopiju',
    'no_zip' => 'Za sigurnosnu kopiju na hostingu uključite PHP ekstenziju zip.',
    'failed' => 'Kopija nije napravljena. Provjerite ima li na disku mjesta i pogledajte nedavne pogreške. Kopiju možete napraviti i alatima hostinga.',
    'readme' => "Sigurnosna kopija: :app\nVerzija: :version\nVrijeme: :time\n\nVraćanje\n\n1. Na hosting prenesite ZIP aplikacije iste verzije (:version).\n2. U postojeću ili praznu bazu uvezite datoteku :file, na primjer alatom phpMyAdmin. Tablice s istim nazivom zamjenjuju se.\n3. Sadržaj mape files kopirajte u korijensku mapu aplikacije. Mapa files sadrži i datoteku .env, koja je na nekim računalima skrivena.\n4. Ako su podaci za bazu drukčiji nego prije, promijenite DB_* u datoteci .env. APP_KEY ne mijenjajte.\n5. Otvorite aplikaciju i prijavite se.\n\nOva datoteka sadrži lozinke i osobne podatke. Čuvajte je na sigurnom mjestu.",
];
