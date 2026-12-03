<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/mailer.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (is_authenticated()) {
    header('Location: /home');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $username         = trim($_POST['username'] ?? '');
    $email            = strtolower(trim($_POST['email'] ?? ''));
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $domain           = substr(strrchr($email, '@') ?: '', 1);

    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($domain === '' || (!checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A'))) {
        $error = 'Please use an email address with a valid mail domain.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare('SELECT id, email_verified_at FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $existingUser = $stmt->fetch();

        if ($existingUser && !empty($existingUser['email_verified_at'])) {
            $error = 'An account with this email address already exists.';
        } else {
            try {
                $pdo->beginTransaction();

                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                $rawToken       = bin2hex(random_bytes(32));
                $tokenHash      = hash('sha256', $rawToken);

                if ($existingUser) {
                    $userId = (int) $existingUser['id'];
                    $update = $pdo->prepare('
                        UPDATE users
                        SET username = ?,
                            password = ?,
                            verification_token = ?,
                            verification_expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
                        WHERE id = ?
                    ');
                    $update->execute([$username, $hashedPassword, $tokenHash, $userId]);
                } else {
                    $insert = $pdo->prepare('
                        INSERT INTO users (username, email, password, verification_token, verification_expires_at)
                        VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))
                    ');
                    $insert->execute([$username, $email, $hashedPassword, $tokenHash]);
                    $userId = (int) $pdo->lastInsertId();
                }

                // Initialize user streak and total XP (10 starting XP)
                $streak = $pdo->prepare('
                    INSERT IGNORE INTO user_streaks (user_id, current_streak, last_login_date, total_xp)
                    VALUES (?, 1, CURRENT_DATE(), 10)
                ');
                $streak->execute([$userId]);

                if (!send_verification_email($email, $username, $rawToken)) {
                    $pdo->rollBack();
                    $error = 'Could not send verification email. Please check your email address and try again.';
                } else {
                    $pdo->commit();
                    header('Location: /login?check_email=1');
                    exit();
                }
            } catch (\Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Signup Error: ' . $e->getMessage());
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create Account - Physics Simulations Lab';
$bodyClass = 'bg-[#F6F6FF] text-slate-800 flex items-center justify-center min-h-screen p-4 sm:p-6 selection:bg-indigo-500 selection:text-white';
include 'includes/head.php';
?>

<div class="bg-white border border-[#CEB5EF]/40 shadow-2xl shadow-indigo-100/50 p-6 sm:p-10 rounded-[28px] sm:rounded-[32px] w-full max-w-md relative overflow-hidden my-auto">
    <div class="absolute -right-10 -top-10 w-40 h-40 bg-indigo-500/10 rounded-full blur-2xl pointer-events-none"></div>

    <div class="text-center mb-6 sm:mb-8 relative z-10">
        <a href="/" class="bg-indigo-600 hover:bg-indigo-700 text-white p-3 rounded-2xl text-base inline-block mb-3 sm:mb-4 shadow-lg shadow-indigo-200 transition-all active:scale-95">⚛</a>
        <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Join Physics Simulations Lab</h2>
        <p class="text-slate-500 text-xs sm:text-sm mt-1">Create your student account to access the physics sandbox</p>
    </div>

    <?php if ($error): ?>
        <div class="bg-rose-50 text-rose-600 p-3.5 rounded-2xl mb-6 text-xs sm:text-sm text-center border border-rose-200 font-medium">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="relative z-10">
        <a href="/oauth-login.php" class="w-full py-3.5 px-4 bg-white hover:bg-slate-50 active:bg-slate-100 text-slate-700 font-bold rounded-2xl border border-slate-200 shadow-sm hover:border-slate-300 transition-all flex items-center justify-center gap-3 text-sm sm:text-base active:scale-[0.98]">
            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.275c0-.85-.075-1.675-.215-2.475H12v4.685h6.445c-.28 1.495-1.125 2.765-2.395 3.615v3.005h3.875c2.265-2.085 3.565-5.155 3.565-8.83z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.955-1.075 7.94-2.91l-3.875-3.005c-1.075.72-2.45 1.15-4.065 1.15-3.125 0-5.77-2.11-6.715-4.945H1.28v3.1C3.255 21.31 7.31 24 12 24z"/>
                <path fill="#FBBC05" d="M5.285 14.29c-.24-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29v-3.1H1.28C.465 8.235 0 10.065 0 12s.465 3.765 1.28 5.39l4.005-3.1z"/>
                <path fill="#EA4335" d="M12 4.765c1.76 0 3.34.605 4.585 1.795l3.435-3.435C17.95 1.19 15.235 0 12 0 7.31 0 3.255 2.69 1.28 6.61l4.005 3.1C6.23 6.875 8.875 4.765 12 4.765z"/>
            </svg>
            <span>Continue with Google</span>
        </a>

        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-slate-200"></div>
            </div>
            <div class="relative flex justify-center text-[11px] uppercase font-mono tracking-wider">
                <span class="bg-white px-3 text-slate-400 font-bold">or register with email</span>
            </div>
        </div>
    </div>

    <form method="POST" action="/signup" class="space-y-4 sm:space-y-5 relative z-10" autocomplete="on">
        <?php echo csrf_field(); ?>
        <div>
            <label for="username" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-2">Username</label>
            <input type="text" id="username" name="username" required autocomplete="username" placeholder="PhysicsExplorer" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" class="w-full px-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl focus:outline-none focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 text-slate-800 text-base sm:text-sm transition-all">
        </div>

        <div>
            <label for="email" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-2">Email Address</label>
            <input type="email" id="email" name="email" required autocomplete="email" placeholder="student@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" class="w-full px-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl focus:outline-none focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 text-slate-800 text-base sm:text-sm transition-all">
        </div>

        <div>
            <label for="password" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-2">Password</label>
            <div class="relative">
                <input type="password" id="password" name="password" required autocomplete="new-password" placeholder="Min. 6 characters" class="w-full px-4 py-3.5 pr-12 bg-slate-50 border border-slate-200 rounded-2xl focus:outline-none focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 text-slate-800 text-base sm:text-sm transition-all">
                <button type="button" onclick="togglePassword('password', 'eyeIconPass')" aria-label="Toggle password visibility" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-indigo-600 focus:outline-none p-1">
                    <svg id="eyeIconPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </button>
            </div>
        </div>

        <div>
            <label for="confirm_password" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-2">Confirm Password</label>
            <div class="relative">
                <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password" placeholder="Repeat password" class="w-full px-4 py-3.5 pr-12 bg-slate-50 border border-slate-200 rounded-2xl focus:outline-none focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 text-slate-800 text-base sm:text-sm transition-all">
                <button type="button" onclick="togglePassword('confirm_password', 'eyeIconConfirm')" aria-label="Toggle password visibility" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-indigo-600 focus:outline-none p-1">
                    <svg id="eyeIconConfirm" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </button>
            </div>
        </div>

        <button type="submit" class="w-full py-4 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-extrabold rounded-2xl transition-all shadow-xl shadow-indigo-200/80 text-sm sm:text-base active:scale-[0.98]">
            Create Account
        </button>
    </form>

    <p class="mt-6 sm:mt-8 text-center text-xs sm:text-sm text-slate-500 relative z-10">
        Already have an account? <a href="/login" class="text-indigo-600 hover:underline font-bold">Sign in</a>
    </p>
</div>

<script>
function togglePassword(fieldId, iconId) {
    const input = document.getElementById(fieldId);
    const icon = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />`;
    } else {
        input.type = 'password';
        icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />`;
    }
}
</script>

</body>
</html>