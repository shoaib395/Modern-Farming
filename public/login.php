<?php
require_once __DIR__ . '/../config/init.php';

if (is_logged_in()) {
    redirect(role_home(current_user()['role']));
}

$bodyClass = 'auth-page';
$mainClass = 'auth-shell';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    $email = sanitize_text_input($_POST['email'] ?? '', 120);
    $password = (string) ($_POST['password'] ?? '');
    $rememberMe = isset($_POST['remember_me']);

    if (!validate_email_address($email)) {
        set_flash('error', 'Enter a valid email address.');
        redirect('/login.php');
    }

    if (Middleware::isLoginLocked($pdo, $email)) {
        set_flash('error', 'Too many failed login attempts. Try again in 15 minutes.');
        redirect('/login.php');
    }

    $stmt = $pdo->prepare('SELECT userId, name, email, phone, role, password FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        Middleware::recordLoginFailure($pdo, $email);
        set_flash('error', 'Invalid email or password.');
        redirect('/login.php');
    }

    Middleware::clearLoginFailures($pdo, $email);
    Auth::login($pdo, $user, $rememberMe);

    set_flash('success', 'Login successful. Welcome ' . $user['name'] . '!');
    redirect(role_home($user['role']));
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="auth-card">
    <h2>Login</h2>
    <p class="auth-subtitle">Sign in to manage your account, orders, and marketplace activity.</p>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <label for="loginEmail">Email address</label>
        <input id="loginEmail" type="email" name="email" placeholder="you@example.com" required>

        <label for="loginPassword">Password</label>
        <input id="loginPassword" type="password" name="password" placeholder="Enter your password" required>

        <label class="inline-check"><input type="checkbox" name="remember_me" value="1"> Remember me</label>

        <button class="btn" type="submit">Login</button>
    </form>
    <p class="auth-switch">Don't have an account? <a href="<?= BASE_URL ?>/signup.php">Create one</a></p>
    <div class="login-divider"><span>or continue with</span></div>
    <div class="social-login">
        <a class="social-btn google-btn" href="<?= BASE_URL ?>/google-login.php">Continue with Google</a>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
