<?php

declare(strict_types=1);

return [
    'title' => 'Backup',
    'help' => 'Downloads one ZIP file with the database, the settings and the private files. Make one before every upgrade.',
    'secret' => 'The file holds the passwords of the database and the mailbox, and personal data. Keep it in a safe place and send it to nobody.',
    'last' => 'Last downloaded backup: :time',
    'never' => 'No backup has been downloaded yet.',
    'password' => 'Your password',
    'download' => 'Download backup',
    'no_zip' => 'For backups, switch on the PHP extension zip at your hosting.',
    'failed' => 'The backup was not made. Check the free space on the disk and the recent errors. You can also make one with the tools of your hosting.',
    'readme' => "Backup: :app\nVersion: :version\nTime: :time\n\nRestoring\n\n1. Upload the app's ZIP of the same version (:version) to the hosting.\n2. Import the file :file into the existing or an empty database, for example with phpMyAdmin. Tables with the same name are replaced.\n3. Copy the content of the folder files into the root folder of the app. It also holds the file .env, which some computers hide.\n4. If the database has other details than before, change DB_* in .env. Don't change APP_KEY.\n5. Open the app and sign in.\n\nThis file holds passwords and personal data. Keep it in a safe place.",
];
