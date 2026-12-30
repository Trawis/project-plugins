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
];
