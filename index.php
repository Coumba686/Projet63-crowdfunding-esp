<?php
require_once __DIR__ . '/../includes/auth.php';

// Deja connecte -> direction dashboard
if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Veuillez renseigner votre email et votre mot de passe.';
    } elseif (attempt_login($email, $password)) {
        redirect('dashboard.php');
    } else {
        $error = 'Identifiants incorrects ou compte inactif.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | Gestion du Contentieux</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="card login-card shadow">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="bi bi-bank2" style="font-size: 2.5rem; color: #1a2942;"></i>
                <h4 class="mt-2 mb-0">Gestion du Contentieux</h4>
                <small class="text-muted">Master CCA - ESP Dakar</small>
            </div>

            <?php if (!empty($_GET['expired'])): ?>
                <div class="alert alert-warning py-2 small">Votre session a expire par inactivite. Veuillez vous reconnecter.</div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Adresse email</label>
                    <input type="email" name="email" class="form-control" required autofocus
                           value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-box-arrow-in-right"></i> Se connecter
                </button>
            </form>

            <hr>
            <p class="small text-muted mb-1"><strong>Comptes de demonstration</strong> (mot de passe : <code>Password@123</code>)</p>
            <ul class="small text-muted mb-0">
                <li>Admin : admin@cabinet-cd.sn</li>
                <li>Avocat : avocat@cabinet-cd.sn</li>
                <li>Collaborateur : collaborateur@cabinet-cd.sn</li>
            </ul>
        </div>
    </div>
</body>
</html>
