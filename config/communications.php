<?php

return [
    'email_enabled' => env('SHAREHOLDER_EMAIL_NOTIFICATIONS_ENABLED') === null
        ? null
        : filter_var(env('SHAREHOLDER_EMAIL_NOTIFICATIONS_ENABLED'), FILTER_VALIDATE_BOOLEAN),
];
