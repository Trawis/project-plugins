<?php

declare(strict_types=1);

return [
    'home' => 'Open the start page of :app',
    '403' => ['title' => 'Access denied', 'text' => 'You may not open this page, or you need to sign in again.'],
    '404' => ['title' => 'Page not found', 'text' => 'Check the address or go to the start page.'],
    '419' => ['title' => 'The form has expired', 'text' => 'Go back, refresh the page and try again.'],
    '429' => ['title' => 'Too many requests', 'text' => 'Wait a moment and try again.'],
    '500' => ['title' => 'Something went wrong', 'text' => 'The request was not completed. Try again later.'],
    '503' => ['title' => 'Temporarily unavailable', 'text' => 'The app is being maintained or is temporarily unavailable. Try again later.'],
    // Answers of the API: code => text. The app's own lang/en/errors.php comes first.
    'codes' => [
        'captcha_failed' => 'The security check failed. Try again.',
        'invalid' => 'Check what you entered.',
        'invalid_request' => 'The request is not valid. Reload the page and try again.',
        'method_not_allowed' => 'This is not possible here.',
        'not_allowed' => 'You are not allowed to do this.',
        'not_authenticated' => 'Sign in again.',
        'not_found' => 'This was not found.',
        'page_expired' => 'The page has expired. Reload it and try again.',
        'rate_limited' => 'Too many requests. Wait a moment and try again.',
        'request_failed' => 'The request was not completed. Try again later.',
        'request_too_large' => 'The data is too large.',
        'unavailable' => 'The service is not available at the moment. Try again later.',
    ],
];
