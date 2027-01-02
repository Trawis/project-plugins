<?php

declare(strict_types=1);

return [
    'password_rules' => 'The password needs at least 8 characters, at most 72 bytes, and must match the confirmation.',
    'password_common' => 'Attackers try this password first. Choose a less obvious one, for example a few unrelated words.',
    'password_current' => 'The current password is wrong.',
    'password_help' => 'At least 8 characters. Common passwords and your e-mail address are not allowed.',
    'sign_in' => [
        'ok' => 'You are signed in.',
        'refused' => 'The sign-in failed. Check the e-mail address and the password.',
        'too_many' => 'Too many attempts. Try again later.',
        'captcha' => 'The security check failed. Try again.',
    ],
    'page' => ['request' => 'Forgotten password', 'reset' => 'New password', 'activate' => 'Activate your account'],
    'field' => ['email' => 'E-mail address', 'link' => 'The whole link from the message', 'password' => 'New password', 'password_confirmation' => 'Repeat the password'],
    'button' => ['request' => 'Send the link', 'reset' => 'Save the password', 'activate' => 'Activate the account'],
    'back' => 'Back to the sign-in',
    'recovery' => [
        'off' => 'Sending e-mail is switched off. Ask the administrator for a new password.',
        'sent' => 'If the account exists and is active, we will send you a link to set a new password.',
        'invalid' => 'The link is not valid or has expired.',
        'again' => 'Request a new link',
        'done' => 'The password was changed. Sign in again.',
        'subject' => ':app – Set a new password',
        'body' => "Open this link to set a new password for :app. It works for :minutes minutes:\n:url\n\nIf you didn't ask for this, ignore the message.",
    ],
    'changed' => [
        'subject' => ':app – Your password was changed',
        'body' => "The password of your account in :app was changed on :time.\n\nIf this was you, there is nothing to do. If not, set a new password at once on the sign-in page (:url) and tell the administrator.",
    ],
    'invitation' => [
        'invalid' => 'The activation link is not valid, was already used or has expired. Ask the administrator for a new one.',
        'done' => 'The account is active. Sign in with your new password.',
        'subject' => ':app – Activate your account',
        'body' => "Hello :name,\n\nthe administrator invited you to :app.\n\nOpen this link to activate your account and choose a password. It works for :hours hours:\n:url\n\nIf you don't expect this invitation, ignore the message.",
    ],
];
