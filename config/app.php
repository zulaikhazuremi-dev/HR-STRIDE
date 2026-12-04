
<?php

// Application Configuration

define('APP_NAME', $_ENV['APP_NAME'] ?? 'HR STRIDE');

define('APP_ENV', $_ENV['APP_ENV'] ?? 'development');

define('APP_DEBUG', filter_var(
    $_ENV['APP_DEBUG'] ?? false,
    FILTER_VALIDATE_BOOLEAN
));

define('APP_URL', rtrim(
    $_ENV['APP_URL'] ?? 'http://localhost/hr_stride',
    '/'
));

date_default_timezone_set('Asia/Kuala_Lumpur');

?>
