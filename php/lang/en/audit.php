<?php

declare(strict_types=1);

// Actions of the base. An app names its own in lang/<language>/audit.php; dots become underscores.
return [
    'sign_in' => 'Sign-in',
    'password_change' => 'Changed the own password',
    'password_recover' => 'New password through a link',
    'password_set' => 'Set the password of another account',
    'invitation_send' => 'Sent an invitation',
    'invitation_link' => 'Issued an activation link',
    'account_activate' => 'Activated an account',
    'privacy_copy' => 'Downloaded a copy of personal data',
    'privacy_remove' => 'Removed personal data',
];
