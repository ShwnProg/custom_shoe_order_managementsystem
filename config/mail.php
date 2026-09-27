<?php

return [
    'host' => getenv('SMTP_HOST') ?: '',
    'port' => (int) (getenv('SMTP_PORT') ?: 587),
    'username' => getenv('SMTP_USERNAME') ?: '',
    'password' => getenv('SMTP_PASSWORD') ?: '',
    'encryption' => strtolower(getenv('SMTP_ENCRYPTION') ?: 'tls'),
    'from_address' => getenv('SMTP_FROM_ADDRESS') ?: '',
    'from_name' => getenv('SMTP_FROM_NAME') ?: 'Soleform',
];

