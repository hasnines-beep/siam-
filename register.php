<?php
require_once __DIR__.'/includes/bootstrap.php'; csrf_check();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
    if (strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<10) { flash('danger','Enter a valid name and email; password must be at least 10 characters.'); redirect(app_url('/register.php')); }
    $pdo=db();
    try {
        $pdo->beginTransaction();
        $stmt=$pdo->prepare("INSERT INTO users(name,email,password_hash,account_number,status,balance) VALUES(?,?,?,'0000000000','pending',0.00)");
        $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]); $id=(int)$pdo->lastInsertId();
        $account=''; for($i=0;$i<8;$i++){ $candidate=(string)random_int(1000000000,9999999999); $q=$pdo->prepare('UPDATE users SET account_number=? WHERE id=?'); try{$q->execute([$candidate,$id]);$account=$candidate;break;}catch(PDOException $e){if($e->getCode()!=='23000')throw $e;} }
        if(!$account) throw new RuntimeException('Could not allocate account number');
        $code=issue_otp($pdo,$id,'registration'); $pdo->commit();
        if(!otp_mail($email,$name,$code,'registration')) { flash('warning','Account created. Configure SMTP in config/mail.php, then request a new code from the verification page.'); }
        $_SESSION['pending_user_id']=$id; redirect(app_url('/verify.php'));
    } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack(); error_log($e->getMessage()); flash('danger','Registration failed. The email may already be registered.'); redirect(app_url('/register.php'));}
}
$title='Create account'; require __DIR__.'/includes/header.php'; ?>
<div class="card auth-card"><div class="card-body p-4"><h1 class="h3">Create your account</h1><p class="muted">Accounts require email verification and administrator approval.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label class="form-label">Full name</label><input class="form-control mb-3" name="name" required maxlength="120"><label class="form-label">Email</label><input class="form-control mb-3" name="email" type="email" required maxlength="190"><label class="form-label">Password</label><input class="form-control mb-3" name="password" type="password" minlength="10" required><button class="btn btn-primary w-100">Register and send OTP</button></form></div></div><?php require __DIR__.'/includes/footer.php'; ?>
