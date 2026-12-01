<?php
declare(strict_types=1);
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(): void { if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Invalid or expired form token. Reload and try again.'); } }
function flash(string $type, string $message): void { $_SESSION['flash'] = [$type, $message]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function redirect(string $path): never { header('Location: ' . $path); exit; }
function app_url(string $path): string { return APP_BASE . '/' . ltrim($path, '/'); }
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_user(): array { if (!user()) redirect(app_url('/login.php')); return user(); }
function require_admin(): array { if (empty($_SESSION['admin'])) redirect(app_url('/admin/login.php')); return $_SESSION['admin']; }
function send_mail(string $to, string $subject, string $html): bool
{
    $base = dirname(__DIR__) . '/vendor/phpmailer/src/';
    if (is_file($base . 'PHPMailer.php')) {
        require_once $base . 'Exception.php'; require_once $base . 'PHPMailer.php'; require_once $base . 'SMTP.php';
    } elseif (is_file(dirname(__DIR__) . '/vendor/autoload.php')) {
        require_once dirname(__DIR__) . '/vendor/autoload.php';
    } else { error_log('PHPMailer missing. Install with composer require phpmailer/phpmailer'); return false; }
    if (SMTP_USERNAME === 'your-email@gmail.com' || SMTP_PASSWORD === 'your-16-character-app-password') { error_log('SMTP credentials are not configured.'); return false; }
    try {
        $m = new PHPMailer\PHPMailer\PHPMailer(true);
        $m->isSMTP(); $m->Host = SMTP_HOST; $m->SMTPAuth = true; $m->Username = SMTP_USERNAME; $m->Password = SMTP_PASSWORD;
        $m->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; $m->Port = SMTP_PORT;
        $m->CharSet = 'UTF-8'; $m->setFrom(MAIL_FROM, MAIL_FROM_NAME); $m->addAddress($to); $m->isHTML(true); $m->Subject = $subject; $m->Body = $html; $m->AltBody = strip_tags($html); $m->send(); return true;
    } catch (Throwable $ex) { error_log('Mail error: ' . $ex->getMessage()); return false; }
}
function otp_mail(string $email, string $name, string $code, string $purpose): bool { return send_mail($email, 'Your Bank System verification code', '<p>Hello ' . e($name) . ',</p><p>Your ' . e($purpose) . ' code is <strong>' . e($code) . '</strong>. It expires in 10 minutes.</p><p>If you did not request this, ignore this email.</p>'); }
function issue_otp(PDO $pdo, int $userId, string $purpose): string
{
    $code = (string)random_int(100000, 999999);
    $pdo->prepare('DELETE FROM otp_codes WHERE user_id=? AND purpose=?')->execute([$userId, $purpose]);
    $pdo->prepare('INSERT INTO otp_codes(user_id,purpose,code_hash,expires_at) VALUES(?,?,?,DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 MINUTE))')->execute([$userId, $purpose, password_hash($code, PASSWORD_DEFAULT)]);
    return $code;
}
function complete_transfer(PDO $pdo,int $senderId,int $receiverId,float $amount,?int $pendingId=null,?string $otp=null):string
{
    $pdo->beginTransaction();
    try {
        if ($pendingId !== null) {
            $p=$pdo->prepare('SELECT * FROM pending_transfers WHERE id=? AND sender_id=? AND receiver_id=? AND consumed_at IS NULL AND expires_at>UTC_TIMESTAMP() FOR UPDATE');
            $p->execute([$pendingId,$senderId,$receiverId]); $pending=$p->fetch();
            if (!$pending || (int)$pending['attempts'] >= 5 || round((float)$pending['amount'],2) !== round($amount,2)) throw new RuntimeException('Invalid or expired OTP.');
            if (!password_verify((string)$otp,$pending['otp_hash'])) {
                $pdo->prepare('UPDATE pending_transfers SET attempts=attempts+1 WHERE id=?')->execute([$pendingId]);
                $pdo->commit();
                throw new RuntimeException('Invalid or expired OTP.');
            }
        }
        $ids=[$senderId,$receiverId]; sort($ids);
        $stmt=$pdo->prepare('SELECT id,balance,status FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE'); $stmt->execute($ids); $rows=$stmt->fetchAll();
        if (count($rows)!==2) throw new RuntimeException('Account unavailable.');
        $byId=[]; foreach($rows as $row) { if($row['status']!=='active') throw new RuntimeException('Account unavailable.'); $byId[(int)$row['id']]=$row; }
        if ((float)$byId[$senderId]['balance'] < $amount) throw new RuntimeException('Insufficient funds');
        $pdo->prepare('UPDATE users SET balance=balance-? WHERE id=?')->execute([$amount,$senderId]);
        $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$amount,$receiverId]);
        $ref=bin2hex(random_bytes(12)); $ins=$pdo->prepare('INSERT INTO transactions(reference,user_id,counterparty_id,type,amount,status) VALUES(?,?,?,?,?,"completed")');
        $ins->execute([$ref,$senderId,$receiverId,'transfer_debit',$amount]); $ins->execute([$ref,$receiverId,$senderId,'transfer_credit',$amount]);
        if($pendingId!==null) $pdo->prepare('UPDATE pending_transfers SET consumed_at=UTC_TIMESTAMP() WHERE id=?')->execute([$pendingId]);
        $pdo->commit(); return $ref;
    } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
