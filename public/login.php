<?php
require_once __DIR__ . '/../config.php';

session_name(SESSION_NAME);
session_start();

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_BASE_URL . '/public/dashboard.php');
    exit;
}

// Handle POST login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $errors = [];

    if (!$email)
        $errors['email'] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors['email'] = 'Invalid email.';
    if (!$password)
        $errors['password'] = 'Password is required.';

    if (!$errors) {
        try {
            $stmt = db()->prepare('SELECT id, name, password FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
        } catch (RuntimeException $e) {
            error_log('[login] ' . $e->getMessage());
            $errors['general'] = 'A server error occurred.';
        }

        if (!$errors) {
            if (!$user || !password_verify($password, $user['password'])) {
                $errors['general'] = 'Invalid email or password.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header('Location: ' . APP_BASE_URL . '/public/dashboard.php');
                exit;
            }
        }
    }

    $_SESSION['login_errors'] = $errors;
    $_SESSION['login_email'] = $email;
    header('Location: ' . APP_BASE_URL . '/public/login.php');
    exit;
}

// Pull and clear flash errors
$errors = $_SESSION['login_errors'] ?? [];
$oldEmail = $_SESSION['login_email'] ?? '';
unset($_SESSION['login_errors'], $_SESSION['login_email']);


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login to access the lead management dashboard.">
    <title>Login — Lead Capture Dashboard</title>
    <link rel="stylesheet" href="<?= h(APP_BASE_URL) ?>/public/css/style.css?v=<?= time() ?>">
</head>

<body>
    <div class="login-page">

        <!-- Right: Login Form Panel -->
        <div class="login-form-panel">
            <div class="login-card">
                <h1>Welcome back</h1>
                <p>Sign in to manage your leads</p>

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert--error" role="alert">
                        <?= h($errors['general']) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= h(APP_BASE_URL) ?>/public/login.php" novalidate>


                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="<?= h($oldEmail) ?>" required
                            autocomplete="email" placeholder="admin@gmail.com"
                            class="<?= !empty($errors['email']) ? 'is-invalid' : '' ?>">
                        <?php if (!empty($errors['email'])): ?>
                            <span class="field-error"><?= h($errors['email']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required autocomplete="current-password"
                            placeholder="••••••••" class="<?= !empty($errors['password']) ? 'is-invalid' : '' ?>">
                        <?php if (!empty($errors['password'])): ?>
                            <span class="field-error"><?= h($errors['password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <button type="submit" id="login-btn" class="btn btn--primary"
                        style="width:100%;margin-top:.75rem;padding:.75rem">
                        Sign In →
                    </button>
                </form>

                <p class="text-muted text-sm mt-2" style="text-align:center">
                    <a href="<?= h(APP_BASE_URL) ?>/public/index.php">← Back to Lead Form</a>
                </p>
            </div>
        </div>

    </div>
</body>

</html>