<?php
require __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
require __DIR__ . '/vendor/phpmailer/src/SMTP.php';
require __DIR__ . '/vendor/phpmailer/src/Exception.php';
require __DIR__ . '/vendor/fpdf/fpdf.php';

echo class_exists('PHPMailer\PHPMailer\PHPMailer') ? "PHPMailer OK<br>" : "PHPMailer FAIL<br>";
echo class_exists('FPDF') ? "FPDF OK" : "FPDF