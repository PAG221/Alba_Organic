<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

secure_session_start();

$errors = [];

if (!empty($_SESSION['admin_id'])) {
    redirect('admin/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expirée, merci de réessayer.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $errors[] = 'Veuillez saisir votre identifiant et votre mot de passe.';
        } else {
            $stmt = db()->prepare('SELECT * FROM admins WHERE username = :u LIMIT 1');
            $stmt->execute([':u' => $username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['created_at'] = time();
                $upd = db()->prepare('UPDATE admins SET last_login = NOW() WHERE id = :id');
                $upd->execute([':id' => $admin['id']]);
                redirect('admin/index.php');
            }
            $errors[] = 'Identifiants incorrects.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Administration – ALBA ORGANIC</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="<?= u('assets/img/logo.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= u('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= u('assets/css/admin.css') ?>">
</head>
<body class="admin-body">

<div class="login-box">
    <img src="<?= u('assets/img/logo.png') ?>" alt="ALBA ORGANIC" width="84" height="84" class="login-logo">
    <h1>Espace administrateur</h1>

    <?php if ($errors): ?>
    <div class="flash-error"><ul><li><?= e(implode('</li><li>', $errors)) ?></li></ul></div>
    <?php endif; ?>

    <form method="post" action="<?= u('admin/login.php') ?>">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Identifiant</label>
            <input type="text" id="username" name="username" required autofocus autocomplete="username">
        </div>
        <div class="form-group">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>

    <p class="login-back"><a href="<?= u('index.php') ?>">← Retour au site</a></p>
</div>

</body>
</html>
