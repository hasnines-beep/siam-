<?php
declare(strict_types=1);

// Keep real SMTP credentials in the ignored config/mail.local.php file.
// The example keeps fresh clones safe and makes missing configuration clear.
$localMailConfig = __DIR__ . '/mail.local.php';
require_once is_file($localMailConfig) ? $localMailConfig : __DIR__ . '/mail.example.php';
