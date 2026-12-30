<?php

declare(strict_types=1);

return [
    'failure' => [
        'off' => 'Sending e-mail is switched off.',
        'settings' => 'The e-mail settings are incomplete or wrong.',
        'connection' => 'The mail server can\'t be reached. Check the address and the port.',
        'encryption' => 'The encrypted connection to the mail server failed. Check the kind of encryption, the port and the certificate.',
        'sign_in' => 'The mail server refused the sign-in. Check the user name and the password.',
        'sender' => 'The mail server doesn\'t accept the sender\'s address.',
        'recipient' => 'The recipient\'s address is wrong or the mail server doesn\'t accept it.',
        'unknown' => 'The message was not sent. Try again later.',
    ],
    'test' => [
        'subject' => ':app – Test message',
        'body' => "This is a test message from :app.\n\nIf you received it, sending e-mail works.",
        'sent' => 'The mail server accepted the test message. Check whether it arrived.',
    ],
];
