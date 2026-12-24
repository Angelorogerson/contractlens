<?php

return [
    'home' => 'Go to the home page',
    403 => ['title' => 'No access', 'text' => 'You do not have permission to view this page.'],
    404 => ['title' => 'Page not found', 'text' => 'This address does not exist, or the content belongs to another account.'],
    419 => ['title' => 'Session expired', 'text' => 'The page was open for too long. Please open it again and retry.'],
    429 => ['title' => 'Too many requests', 'text' => 'That was a bit fast. Please wait a minute and try again.'],
    500 => ['title' => 'Something went wrong', 'text' => 'The error is on our side and has been logged. Please try again in a few minutes.'],
    503 => ['title' => 'Temporarily unavailable', 'text' => 'ContractLens is being maintained or restarted. Please try again in a minute.'],
];
