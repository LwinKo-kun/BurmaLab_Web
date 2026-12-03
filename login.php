<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (is_authenticated()) {
    header('Location: /home');
    exit();
}

$oauthErrors = [
    'state'      => 'Your sign-in session expired. Please try again.',
    'token'      => 'Could not verify your Google login. Please try again.',
    'unverified' => 'A verified Google email address is required.',
    'config'     => 'Google Sign-In is not configured yet.',
];

$error = '';
if (!empty($_GET['oauth_error']) && isset($oauthErrors[$_GET['oauth_error']])) {$error = $oauthErrors[$_GET['oauth_error']];
}

$pageTitle = 'Sign In - Physics Simulations Lab';$bodyClass = 'bg-[#F6F6FF] text-slate-800 flex items-center justify-center min-h-screen p-4 sm:p-6 selection:bg-indigo-600 selection:text-white';
include __DIR__ . '/includes/head.php';
?>

<div class="w-full max-w-4xl bg-white border border-indigo-100 shadow-2xl shadow-indigo-200/50 rounded-[32px] overflow-hidden grid grid-cols-1 md:grid-cols-12 my-auto">

    <!-- Left Panel: Interactive Physics Visual -->
    <div class="md:col-span-6 bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-800 text-white p-7 sm:p-10 flex flex-col justify-between relative overflow-hidden min-h-[280px] md:min-h-[520px]">
        <canvas id="authPhysicsCanvas" class="absolute inset-0 w-full h-full opacity-45 pointer-events-auto"></canvas>
        <div class="absolute -bottom-16 -left-16 w-56 h-56 bg-violet-400/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex items-center justify-between gap-2">
            <a href="/" class="inline-flex items-center gap-2.5 group">
                <span class="w-10 h-10 rounded-2xl bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-lg shadow-inner group-hover:scale-105 transition-transform">⚛</span>
                <span class="font-black tracking-tight text-lg">BurmaLab</span>
            </a>
            <span class="text-[11px] font-mono uppercase tracking-widest bg-white/15 backdrop-blur-md border border-white/20 px-3 py-1 rounded-full text-indigo-100">
                Grade 10–12 Physics
            </span>
        </div>

        <div class="relative z-10 my-8 md:my-0 pointer-events-none">
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight leading-tight">
                Visualize mechanics.<br>Master every formula.
            </h1>
            <p class="text-indigo-100/90 text-xs sm:text-sm mt-3 leading-relaxed max-w-sm">
                Experiment with real-time projectile, pulley, and fluid simulations built for Myanmar physics students.
            </p>
        </div>

        <div class="relative z-10 space-y-2.5 text-xs text-indigo-100/95 pointer-events-none">
            <div class="flex items-center gap-2.5">
                <span class="w-5 h-5 rounded-full bg-emerald-400/20 text-emerald-300 flex items-center justify-center text-[11px] font-bold">✓</span>
                <span>16 interactive 2D mechanics simulations</span>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="w-5 h-5 rounded-full bg-emerald-400/20 text-emerald-300 flex items-center justify-center text-[11px] font-bold">✓</span>
                <span>Automatic lab progress, XP &amp; daily streaks</span>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="w-5 h-5 rounded-full bg-emerald-400/20 text-emerald-300 flex items-center justify-center text-[11px] font-bold">✓</span>
                <span>100% free access with your Google account</span>
            </div>
        </div>
    </div>

    <!-- Right Panel: One-Click Google OAuth -->
    <div class="md:col-span-6 p-7 sm:p-10 md:p-12 flex flex-col justify-center bg-white relative">
        <div class="max-w-sm w-full mx-auto">
            <div class="mb-7">
                <span class="inline-block text-[11px] font-mono font-bold uppercase tracking-widest text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full mb-3">
                    Student Portal
                </span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    Welcome back
                </h2>
                <p class="text-slate-500 text-xs sm:text-sm mt-1.5 leading-relaxed">
                    Sign in or create your student lab account in one click—no password required.
                </p>
            </div>

            <?php if ($error): ?>
                <div class="bg-rose-50 text-rose-600 p-3.5 rounded-2xl mb-6 text-xs sm:text-sm border border-rose-200 font-medium flex items-start gap-2.5">
                    <span class="shrink-0 mt-0.5">⚠</span>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <a id="googleSignInBtn"
               href="/oauth-login.php"
               class="group w-full py-4 px-5 bg-slate-900 hover:bg-indigo-600 active:bg-indigo-700 text-white font-bold rounded-2xl shadow-lg shadow-slate-900/15 hover:shadow-indigo-600/25 transition-all duration-200 flex items-center justify-center gap-3.5 text-sm sm:text-base active:scale-[0.98]">
                <span class="w-7 h-7 rounded-xl bg-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.49 12.275c0-.85-.075-1.675-.215-2.475H12v4.685h6.445c-.28 1.495-1.125 2.765-2.395 3.615v3.005h3.875c2.265-2.085 3.565-5.155 3.565-8.83z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.955-1.075 7.94-2.91l-3.875-3.005c-1.075.72-2.45 1.15-4.065 1.15-3.125 0-5.77-2.11-6.715-4.945H1.28v3.1C3.255 21.31 7.31 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.285 14.29c-.24-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29v-3.1H1.28C.465 8.235 0 10.065 0 12s.465 3.765 1.28 5.39l4.005-3.1z"/>
                        <path fill="#EA4335" d="M12 4.765c1.76 0 3.34.605 4.585 1.795l3.435-3.435C17.95 1.19 15.235 0 12 0 7.31 0 3.255 2.69 1.28 6.61l4.005 3.1C6.23 6.875 8.875 4.765 12 4.765z"/>
                    </svg>
                </span>
                <span id="googleBtnLabel">Continue with Google</span>
                <svg id="googleBtnArrow" class="w-4 h-4 text-slate-400 group-hover:text-white group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <div class="mt-6 p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs text-slate-500 leading-relaxed">
                <p class="font-semibold text-slate-700 mb-1">First time here?</p>
                Clicking <span class="font-semibold text-slate-700">Continue with Google</span> automatically creates your BurmaLab profile and awards 10 starting XP.
            </div>

            <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                <a href="/" class="hover:text-indigo-600 font-semibold transition-colors inline-flex items-center gap-1.5">
                    <span>←</span>
                    <span>Back to Lab Home</span>
                </a>
                <span class="font-mono text-[11px]">OAuth 2.0 Secured</span>
            </div>
        </div>
    </div>

</div>

<script>
const googleBtn = document.getElementById('googleSignInBtn');
if (googleBtn) {
    googleBtn.addEventListener('click', function () {
        this.classList.add('pointer-events-none', 'opacity-80');
        document.getElementById('googleBtnLabel').textContent = 'Connecting to Google...';
        document.getElementById('googleBtnArrow').classList.add('hidden');
    });
}

(function () {
    const canvas = document.getElementById('authPhysicsCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let width = 0, height = 0, t = 0;
    let pointer = { x: -999, y: -999 };

    function resize() {
        const rect = canvas.getBoundingClientRect();
        width = canvas.width = rect.width;
        height = canvas.height = rect.height;
    }
    window.addEventListener('resize', resize);
    resize();

    canvas.addEventListener('mousemove', (e) => {
        const rect = canvas.getBoundingClientRect();
        pointer.x = e.clientX - rect.left;
        pointer.y = e.clientY - rect.top;
    });
    canvas.addEventListener('mouseleave', () => {
        pointer.x = -999;
        pointer.y = -999;
    });

    function draw() {
        ctx.clearRect(0, 0, width, height);
        t += 0.025;

        for (let w = 0; w < 3; w++) {
            ctx.beginPath();
            ctx.strokeStyle = `rgba(255, 255, 255, ${0.14 - w * 0.03})`;
            ctx.lineWidth = 1.5;

            for (let x = 0; x <= width; x += 6) {
                const dist = Math.hypot(x - pointer.x, height * 0.5 - pointer.y);
                const boost = dist < 140 ? (1 - dist / 140) * 18 : 0;
                const y = height * 0.52
                    + Math.sin(x * 0.015 + t + w * 1.1) * (22 + w * 8 + boost)
                    + Math.cos(x * 0.008 - t * 0.7) * 10;
                if (x === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.stroke();
        }

        for (let i = 1; i <= 5; i++) {
            const x = (width / 6) * i;
            const y = height * 0.52 + Math.sin(x * 0.015 + t) * 22 + Math.cos(x * 0.008 - t * 0.7) * 10;
            ctx.beginPath();
            ctx.fillStyle = 'rgba(255, 255, 255, 0.55)';
            ctx.arc(x, y, 3.2, 0, Math.PI * 2);
            ctx.fill();
        }

        requestAnimationFrame(draw);
    }
    draw();
})();
</script>

</body>
</html>