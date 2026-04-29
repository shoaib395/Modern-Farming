<?php
require_once __DIR__ . '/../config/init.php';

if (is_logged_in()) {
    redirect(role_home(current_user()['role']));
}

$bodyClass = 'auth-page';
$mainClass = 'auth-shell';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();

    $name = sanitize_text_input($_POST['name'] ?? '', 100);
    $email = sanitize_text_input($_POST['email'] ?? '', 120);
    $phone = sanitize_text_input($_POST['phone'] ?? '', 20);
    $role = sanitize_text_input($_POST['role'] ?? '', 20);
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '' || $role === '') {
        set_flash('error', 'All required fields must be filled.');
        redirect('/signup.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Invalid email format.');
        redirect('/signup.php');
    }

    if ($password !== $confirmPassword) {
        set_flash('error', 'Passwords do not match.');
        redirect('/signup.php');
    }

    if (!in_array($role, ['buyer', 'farmer', 'supplier', 'advisor'], true)) {
        set_flash('error', 'Invalid role selected.');
        redirect('/signup.php');
    }

    $check = $pdo->prepare('SELECT userId FROM users WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetch()) {
        set_flash('error', 'Email already exists.');
        redirect('/signup.php');
    }

    $hash = Security::securePasswordHash($password);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $hash, $phone, $role]);
        $userId = (int) $pdo->lastInsertId();

        if ($role === 'farmer') {
            $fStmt = $pdo->prepare('INSERT INTO farmers (userId, farmLocation, soilType, farmSize) VALUES (?, ?, ?, ?)');
            $fStmt->execute([
                $userId,
                sanitize_text_input($_POST['farmLocation'] ?? 'Unknown', 150) ?: 'Unknown',
                sanitize_text_input($_POST['soilType'] ?? 'Unknown', 100) ?: 'Unknown',
                validate_numeric_value($_POST['farmSize'] ?? 0, 0) ? (float) $_POST['farmSize'] : 0,
            ]);
        } elseif ($role === 'supplier') {
            $sStmt = $pdo->prepare('INSERT INTO suppliers (userId, companyName, licenseNumber) VALUES (?, ?, ?)');
            $sStmt->execute([
                $userId,
                sanitize_text_input($_POST['companyName'] ?? 'Unnamed Company', 150) ?: 'Unnamed Company',
                sanitize_text_input($_POST['licenseNumber'] ?? 'N/A', 80) ?: 'N/A',
            ]);
        } elseif ($role === 'advisor') {
            $aStmt = $pdo->prepare('INSERT INTO advisors (userId, specialization, experienceYears) VALUES (?, ?, ?)');
            $aStmt->execute([
                $userId,
                sanitize_text_input($_POST['specialization'] ?? 'General', 120) ?: 'General',
                validate_integer_value($_POST['experienceYears'] ?? 0, 0) ? (int) $_POST['experienceYears'] : 0,
            ]);
        }

        $pdo->commit();
        set_flash('success', 'Account created successfully. Please login.');
        redirect('/login.php');
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Failed to create account. ' . $e->getMessage());
        redirect('/signup.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="auth-card">
    <h2>Sign Up</h2>
    <p class="auth-subtitle">Create your account in a compact, focused form that keeps the process simple.</p>
    <form method="post" id="signupForm" class="form-grid">
        <?= csrf_field() ?>
        <label for="signupName">Name</label>
        <input id="signupName" type="text" name="name" placeholder="Your full name" required>

        <label for="signupEmail">Email address</label>
        <input id="signupEmail" type="email" name="email" placeholder="you@example.com" required>

        <label for="signupPhone">Phone</label>
        <input id="signupPhone" type="text" name="phone" placeholder="Optional phone number">

        <label for="roleSelect">Role</label>
        <select name="role" id="roleSelect" required>
            <option value="">Select role</option>
            <option value="buyer">Buyer</option>
            <option value="farmer">Farmer</option>
            <option value="supplier">Supplier</option>
            <option value="advisor">Advisor</option>
        </select>
        <div id="farmerFields" class="role-fields hidden">
            <label for="farmLocation">Farm Location</label>
            <input id="farmLocation" type="text" name="farmLocation" placeholder="Farm location">

            <label for="soilType">Soil Type</label>
            <input id="soilType" type="text" name="soilType" placeholder="Soil type">

            <label for="farmSize">Farm Size (acres)</label>
            <input id="farmSize" type="number" step="0.1" name="farmSize" placeholder="0.0">
        </div>
        <div id="supplierFields" class="role-fields hidden">
            <label for="companyName">Company Name</label>
            <input id="companyName" type="text" name="companyName" placeholder="Company name">

            <label for="licenseNumber">License Number</label>
            <input id="licenseNumber" type="text" name="licenseNumber" placeholder="License number">
        </div>
        <div id="advisorFields" class="role-fields hidden">
            <label for="specialization">Specialization</label>
            <input id="specialization" type="text" name="specialization" placeholder="Area of expertise">

            <label for="experienceYears">Experience Years</label>
            <input id="experienceYears" type="number" name="experienceYears" placeholder="Years of experience">
        </div>
        <label for="signupPassword">Password</label>
        <input id="signupPassword" type="password" name="password" placeholder="Create a password" required>

        <label for="signupConfirmPassword">Confirm Password</label>
        <input id="signupConfirmPassword" type="password" name="confirm_password" placeholder="Confirm your password" required>

        <button class="btn" type="submit">Create Account</button>
    </form>
    <p class="auth-switch">Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
    <div class="login-divider"><span>or continue with</span></div>
    <div class="social-login">
        <a class="social-btn google-btn" href="<?= BASE_URL ?>/google-login.php">Continue with Google</a>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
