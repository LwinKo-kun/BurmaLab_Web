<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/progress.php';

require_auth();

$user_id    = (int)$_SESSION['user_id'];
$user_stats = get_user_stats($pdo, $user_id);
$prefs      = user_preferences();

// Fetch current account auth state (local password vs. Google OAuth)
$userStmt = $pdo->prepare('SELECT username, email, password, oauth_provider FROM users WHERE id = ? LIMIT 1');
$userStmt->execute([$user_id]);
$userRow = $userStmt->fetch();

if (!$userRow) {
    header('Location: /logout');
    exit();
}

$isGoogleUser = (($userRow['oauth_provider'] ?? '') === 'google');
$hasPassword  = !empty($userRow['password']);

$feedback_message = '';
$feedback_type    = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $newUsername = trim((string)($_POST['username'] ?? ''));
        $newEmail    = $isGoogleUser
            ? strtolower(trim((string)$userRow['email']))
            : strtolower(trim((string)($_POST['email'] ?? '')));

        if (mb_strlen($newUsername) < 2 || mb_strlen($newUsername) > 80) {
            $feedback_type    = 'error';
            $feedback_message = 'Username must be between 2 and 80 characters.';
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $feedback_type    = 'error';
            $feedback_message = 'Please enter a valid email address.';
        } else {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $dup->execute([$newEmail, $user_id]);
            if ($dup->fetch()) {
                $feedback_type    = 'error';
                $feedback_message = 'That email address is already registered to another account.';
            } else {
                $upd = $pdo->prepare('UPDATE users SET username = ?, email = ? WHERE id = ?');
                $upd->execute([$newUsername, $newEmail, $user_id]);
                $_SESSION['username'] = $newUsername;
                $_SESSION['email']    = $newEmail;
                $userRow['username']  = $newUsername;
                $userRow['email']     = $newEmail;
                $feedback_type        = 'success';
                $feedback_message     = $isGoogleUser
                    ? 'Display name updated successfully!'
                    : 'Profile credentials updated successfully!';
            }
        }
    } elseif ($action === 'save_preferences') {
        $prefs = save_user_preferences([
            'fps_target'      => $_POST['fps_target'] ?? '60',
            'vector_color'    => $_POST['vector_color'] ?? 'indigo',
            'telemetry_theme' => $_POST['telemetry_theme'] ?? 'dark',
            'show_grid'       => isset($_POST['show_grid']),
            'reduced_motion'  => isset($_POST['reduced_motion']),
        ]);
        $feedback_type    = 'success';
        $feedback_message = 'Lab rendering & UI preferences saved!';
    } elseif ($action === 'change_password') {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass     = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if ($hasPassword && !password_verify($currentPass, (string)$userRow['password'])) {
            $feedback_type    = 'error';
            $feedback_message = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 8) {
            $feedback_type    = 'error';
            $feedback_message = 'New password must be at least 8 characters long.';
        } elseif (!hash_equals($newPass, $confirmPass)) {
            $feedback_type    = 'error';
            $feedback_message = 'New password and confirmation do not match.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd  = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->execute([$hash, $user_id]);
            $userRow['password'] = $hash;
            $hasPassword         = true;
            session_regenerate_id(true);
            $feedback_type    = 'success';
            $feedback_message = 'Password saved and session refreshed.';
        }
    } elseif ($action === 'reset_progress') {
        $confirm = trim((string)($_POST['confirm_reset'] ?? ''));
        if ($confirm !== 'RESET') {
            $feedback_type    = 'error';
            $feedback_message = 'Type RESET in capital letters to confirm clearing your progress.';
        } else {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM user_progress WHERE user_id = ?')->execute([$user_id]);
            $pdo->prepare('UPDATE user_streaks SET total_xp = 0, current_streak = 1 WHERE user_id = ?')->execute([$user_id]);
            $pdo->commit();
            $user_stats       = get_user_stats($pdo, $user_id);
            $feedback_type    = 'success';
            $feedback_message = 'All completed labs, chapters, and XP have been reset.';
        }
    }
}

$pageTitle = 'Account Settings - Physics Simulations Lab';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/nav.php';
?>

<main class="w-full max-w-[1140px] mx-auto px-4 sm:px-8 py-8 sm:py-10 flex-grow space-y-8">
    <!-- Header Banner -->
    <div class="bg-white p-6 sm:p-10 rounded-3xl border border-[#CEB5EF]/40 shadow-xl shadow-indigo-100/40 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <span class="inline-block bg-indigo-50 text-indigo-600 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider border border-indigo-200/60 mb-2">Account &amp; Lab Controls</span>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900">Settings &amp; Preferences</h1>
            <p class="text-slate-500 text-sm mt-1">Customize simulation frame rate, visual contrast, security credentials, and progress data.</p>
        </div>
        <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl">
            <div class="w-10 h-10 bg-indigo-600 text-white font-black rounded-xl flex items-center justify-center text-sm shadow-md">
                <?php echo e(strtoupper(substr((string)$userRow['username'], 0, 1))); ?>
            </div>
            <div>
                <div class="flex items-center gap-1.5">
                    <p class="text-[11px] text-slate-400 font-mono">#BL-<?php echo e(str_pad((string)$user_id, 5, '0', STR_PAD_LEFT)); ?></p>
                    <?php if ($isGoogleUser): ?>
                        <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold px-2 py-0.5 rounded-full">
                            Google Verified
                        </span>
                    <?php endif; ?>
                </div>
                <p class="text-sm font-bold text-slate-900"><?php echo e((string)$userRow['username']); ?></p>
            </div>
        </div>
    </div>

    <?php if ($feedback_message): ?>
        <div role="alert" class="p-4 rounded-2xl border text-sm font-bold flex items-center gap-2.5 <?php echo $feedback_type === 'error'
            ? 'bg-rose-50 border-rose-200 text-rose-700'
            : 'bg-emerald-50 border-emerald-200 text-emerald-800'; ?>">
            <span><?php echo $feedback_type === 'error' ? '⚠' : '✓'; ?></span>
            <span><?php echo e($feedback_message); ?></span>
        </div>
    <?php endif; ?>

    <!-- Gamification Summary -->
    <div class="p-6 bg-white border border-[#CEB5EF]/40 rounded-3xl shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-mono font-bold uppercase text-indigo-600 tracking-wider">Learning Summary</h2>
            <a href="/progress" class="text-xs font-bold text-indigo-600 hover:underline">Full Progress Report &rarr;</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 text-center">
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                <p class="text-xs text-slate-500 font-bold">Total XP</p>
                <p class="text-xl font-black text-violet-600 mt-1"><?php echo (int)$user_stats['xp']; ?></p>
            </div>
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                <p class="text-xs text-slate-500 font-bold">Streak</p>
                <p class="text-xl font-black text-orange-500 mt-1"><?php echo (int)$user_stats['streak']; ?>d</p>
            </div>
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                <p class="text-xs text-slate-500 font-bold">Labs Done</p>
                <p class="text-xl font-black text-emerald-600 mt-1"><?php echo (int)$user_stats['completed_labs']; ?></p>
            </div>
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/70">
                <p class="text-xs text-slate-500 font-bold">Chapters Read</p>
                <p class="text-xl font-black text-indigo-600 mt-1"><?php echo (int)$user_stats['completed_chapters']; ?></p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- 1. Lab Simulation & UI Preferences -->
        <section class="bg-white p-6 sm:p-8 rounded-3xl border border-[#CEB5EF]/40 shadow-sm space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Lab Engine &amp; Display Preferences</h2>
                <p class="text-xs text-slate-500 mt-0.5">Customize simulation frame rate, telemetry theme, and visual accents.</p>
            </div>

            <form method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save_preferences">

                <div>
                    <label for="fps_target" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Canvas Frame Target</label>
                    <select id="fps_target" name="fps_target" class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-semibold">
                        <option value="60" <?php echo $prefs['fps_target'] === '60' ? 'selected' : ''; ?>>60 FPS (Smooth / Desktop)</option>
                        <option value="30" <?php echo $prefs['fps_target'] === '30' ? 'selected' : ''; ?>>30 FPS (Battery Saver / Mobile)</option>
                    </select>
                </div>

                <div>
                    <label for="vector_color" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Control &amp; Slider Accent</label>
                    <select id="vector_color" name="vector_color" class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-semibold">
                        <option value="indigo" <?php echo $prefs['vector_color'] === 'indigo' ? 'selected' : ''; ?>>Indigo (Standard)</option>
                        <option value="emerald" <?php echo $prefs['vector_color'] === 'emerald' ? 'selected' : ''; ?>>High-Contrast Emerald</option>
                        <option value="amber" <?php echo $prefs['vector_color'] === 'amber' ? 'selected' : ''; ?>>Warm Amber</option>
                    </select>
                </div>

                <div>
                    <label for="telemetry_theme" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Telemetry Readout Theme</label>
                    <select id="telemetry_theme" name="telemetry_theme" class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-semibold">
                        <option value="dark" <?php echo $prefs['telemetry_theme'] === 'dark' ? 'selected' : ''; ?>>Dark Instrument Console</option>
                        <option value="light" <?php echo $prefs['telemetry_theme'] === 'light' ? 'selected' : ''; ?>>Clean Light Card</option>
                    </select>
                </div>

                <label class="flex items-center justify-between gap-3 py-2 cursor-pointer min-h-[44px]">
                    <span class="text-sm font-semibold text-slate-700">Show Canvas Alignment Guides</span>
                    <input type="checkbox" name="show_grid" class="w-5 h-5 accent-indigo-600 rounded" <?php echo !empty($prefs['show_grid']) ? 'checked' : ''; ?>>
                </label>

                <label class="flex items-center justify-between gap-3 py-2 cursor-pointer min-h-[44px]">
                    <span class="text-sm font-semibold text-slate-700">Reduced UI Motion</span>
                    <input type="checkbox" name="reduced_motion" class="w-5 h-5 accent-indigo-600 rounded" <?php echo !empty($prefs['reduced_motion']) ? 'checked' : ''; ?>>
                </label>

                <button type="submit" class="w-full min-h-[46px] py-3 rounded-2xl bg-indigo-600 text-white text-sm font-extrabold hover:bg-indigo-700 transition shadow-lg shadow-indigo-200 active:scale-[0.99]">
                    Save Preferences
                </button>
            </form>
        </section>

        <!-- 2. Profile Credentials -->
        <section class="bg-white p-6 sm:p-8 rounded-3xl border border-[#CEB5EF]/40 shadow-sm space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Student Profile</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    <?php echo $isGoogleUser
                        ? 'Your email is verified via Google Sign-In. You can update your display name below.'
                        : 'Update your display name or login email address.'; ?>
                </p>
            </div>

            <form method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="update_profile">

                <div>
                    <label for="username" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Username</label>
                    <input type="text" id="username" name="username" required minlength="2" maxlength="80"
                           value="<?php echo e((string)$userRow['username']); ?>"
                           class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-medium">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="email" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500">Email Address</label>
                        <?php if ($isGoogleUser): ?>
                            <span class="text-[11px] font-semibold text-emerald-700">✓ Verified via Google</span>
                        <?php endif; ?>
                    </div>
                    <input type="email" id="email" name="email" required
                           <?php echo $isGoogleUser ? 'readonly' : ''; ?>
                           value="<?php echo e((string)$userRow['email']); ?>"
                           class="w-full min-h-[44px] rounded-2xl px-4 py-2.5 text-sm font-medium border <?php echo $isGoogleUser
                               ? 'bg-slate-100 border-slate-200 text-slate-500 cursor-not-allowed'
                               : 'bg-slate-50 border-slate-200 focus:border-indigo-500 focus:bg-white text-slate-800'; ?>">
                </div>

                <button type="submit" class="w-full min-h-[46px] py-3 rounded-2xl bg-slate-900 text-white text-sm font-extrabold hover:bg-indigo-600 transition active:scale-[0.99]">
                    Update Profile
                </button>
            </form>
        </section>

        <!-- 3. Security & Password -->
        <section class="bg-white p-6 sm:p-8 rounded-3xl border border-[#CEB5EF]/40 shadow-sm space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Password &amp; Security</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    <?php echo $hasPassword
                        ? 'Change your password to keep your student account secure.'
                        : 'Your account signs in with Google. Optionally set a local backup password below.'; ?>
                </p>
            </div>

            <?php if ($isGoogleUser): ?>
                <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/70 flex items-center gap-3 text-xs text-indigo-900 font-medium">
                    <span class="text-base">🔐</span>
                    <span>Connected to Google Sign-In (<strong><?php echo e((string)$userRow['email']); ?></strong>)</span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="change_password">

                <?php if ($hasPassword): ?>
                    <div>
                        <label for="current_password" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                               class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm">
                    </div>
                <?php endif; ?>

                <div>
                    <label for="new_password" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        <?php echo $hasPassword ? 'New Password (min. 8 characters)' : 'Backup Password (min. 8 characters)'; ?>
                    </label>
                    <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password"
                           class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm">
                </div>

                <div>
                    <label for="confirm_password" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password"
                           class="w-full min-h-[44px] bg-slate-50 border border-slate-200 focus:border-indigo-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm">
                </div>

                <button type="submit" class="w-full min-h-[46px] py-3 rounded-2xl bg-slate-800 text-white text-sm font-extrabold hover:bg-slate-900 transition">
                    <?php echo $hasPassword ? 'Change Password' : 'Set Backup Password'; ?>
                </button>
            </form>
        </section>

        <!-- 4. Reset Progress Data -->
        <section class="bg-white p-6 sm:p-8 rounded-3xl border border-rose-200/70 shadow-sm space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-rose-700">Reset Course Progress</h2>
                <p class="text-xs text-slate-500 mt-0.5">Clear all completed labs, read chapters, and earned XP to start fresh.</p>
            </div>

            <form method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="reset_progress">

                <div>
                    <label for="confirm_reset" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-500 mb-1.5">Type RESET to confirm</label>
                    <input type="text" id="confirm_reset" name="confirm_reset" required pattern="RESET" placeholder="RESET"
                           class="w-full min-h-[44px] bg-rose-50/40 border border-rose-200 focus:border-rose-500 focus:bg-white rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-mono">
                </div>

                <button type="submit" class="w-full min-h-[46px] py-3 rounded-2xl bg-rose-600 text-white text-sm font-extrabold hover:bg-rose-700 transition">
                    Reset All Progress
                </button>
            </form>
        </section>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>