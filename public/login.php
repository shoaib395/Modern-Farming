<?php
require_once __DIR__ . '/../config/init.php';

if (is_logged_in()) {
    redirect(role_home(current_user()['role']));
}

$bodyClass = 'auth-page';
$mainClass = 'auth-shell';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT userId, name, email, phone, role, password FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        set_flash('error', 'Invalid email or password.');
        redirect('/login.php');
    }

    unset($user['password']);
    $_SESSION['user'] = $user;

    set_flash('success', 'Login successful. Welcome ' . $user['name'] . '!');
    redirect(role_home($user['role']));
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="auth-card">
    <h2>Login</h2>
    <p class="auth-subtitle">Sign in to manage your account, orders, and marketplace activity.</p>
    <form method="post" class="form-grid">
        <label for="loginEmail">Email address</label>
        <input id="loginEmail" type="email" name="email" placeholder="you@example.com" required>

        <label for="loginPassword">Password</label>
        <input id="loginPassword" type="password" name="password" placeholder="Enter your password" required>

        <button class="btn" type="submit">Login</button>
    </form>
    <p class="auth-switch">Don't have an account? <a href="<?= BASE_URL ?>/signup.php">Create one</a></p>
    <div class="login-divider"><span>or continue with</span></div>
    <div class="social-login">
        <a class="social-btn google-btn" href="<?= BASE_URL ?>/google-login.php">Continue with Google</a>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
