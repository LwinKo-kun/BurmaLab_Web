<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$rawUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$current_page = trim((string)($_GET['url'] ?? ltrim($rawUri, '/')), '/');
$current_page = preg_replace('/\.php$/', '', $current_page);
$is_logged_in = !empty($_SESSION['user_id']);

if (($current_page === '' || $current_page === 'index') && !$is_logged_in):
?>
<nav class="w-full bg-white/90 backdrop-blur-md border-b border-[#CEB5EF]/40 sticky top-0 z-50">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-16 sm:h-20 flex items-center justify-between gap-2">
        <a href="/" class="flex items-center gap-2 min-w-0">
            <span class="bg-indigo-600 text-white p-2 rounded-xl text-sm font-black shadow-md shadow-indigo-200 flex-shrink-0">⚛</span>
            <span class="text-lg sm:text-2xl font-black bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent truncate">Physics Simulations Lab</span>
        </a>

        <div class="flex items-center gap-2 sm:gap-4 flex-shrink-0">
            <a href="/login" class="text-xs sm:text-sm font-bold text-slate-700 hover:text-indigo-600 px-3 py-2.5 transition rounded-xl">Login</a>
            <a href="/signup" class="px-3.5 sm:px-4 py-2.5 text-xs sm:text-sm font-extrabold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-lg shadow-indigo-200 active:scale-95">Get Started</a>
        </div>
    </div>
</nav>
<?php
else:
    $is_lab_active = ($current_page === 'lab') || str_starts_with($current_page, 'lab/');
?>
<nav class="w-full bg-white/90 backdrop-blur-md border-b border-[#CEB5EF]/40 sticky top-0 z-50">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-16 sm:h-20 flex items-center justify-between gap-3">
        <a href="/home" class="flex items-center gap-2.5 group min-w-0">
            <span class="bg-indigo-600 text-white p-2 rounded-xl text-sm font-black shadow-md shadow-indigo-200 group-hover:scale-105 transition-transform flex-shrink-0">⚛</span>
            <span class="text-lg sm:text-2xl font-black bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent truncate">Physics Simulations Lab</span>
        </a>

        <!-- Desktop Navigation Links -->
        <div class="hidden md:flex items-center gap-6 lg:gap-8 font-semibold text-sm text-slate-600">
            <a href="/home" class="transition hover:text-indigo-600 <?php echo ($current_page === 'home') ? 'text-indigo-600 font-extrabold' : ''; ?>">Home</a>
            <?php if ($is_logged_in): ?>
                <a href="/lab" class="transition hover:text-indigo-600 <?php echo $is_lab_active ? 'text-indigo-600 font-extrabold' : ''; ?>">Labs</a>
                <a href="/theory" class="transition hover:text-indigo-600 <?php echo ($current_page === 'theory') ? 'text-indigo-600 font-extrabold' : ''; ?>">Theory</a>
                <a href="/progress" class="transition hover:text-indigo-600 <?php echo ($current_page === 'progress') ? 'text-indigo-600 font-extrabold' : ''; ?>">Progress</a>
            <?php endif; ?>
            <a href="/about" class="transition hover:text-indigo-600 <?php echo ($current_page === 'about') ? 'text-indigo-600 font-extrabold' : ''; ?>">About</a>
        </div>

        <!-- Desktop User Controls -->
        <div class="hidden md:flex items-center gap-3 lg:gap-4">
            <?php if ($is_logged_in): ?>
                <div class="flex items-center gap-2 bg-indigo-50 border border-indigo-100 px-3 py-1.5 rounded-full">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs font-mono font-bold text-indigo-950 max-w-[120px] truncate"><?php echo e($_SESSION['username'] ?? ''); ?></span>
                </div>
                <a href="/settings" class="text-sm font-bold text-slate-700 hover:text-indigo-600 transition <?php echo ($current_page === 'settings') ? 'text-indigo-600 font-extrabold' : ''; ?>">Settings</a>
                <a href="/logout" class="px-4 py-2 text-sm font-extrabold text-white bg-rose-500 rounded-xl hover:bg-rose-600 transition shadow-md shadow-rose-100 active:scale-95">Logout</a>
            <?php else: ?>
                <a href="/login" class="text-sm font-bold text-slate-700 hover:text-indigo-600 px-3 py-2 transition">Login</a>
                <a href="/signup" class="px-4 py-2.5 text-sm font-extrabold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-lg shadow-indigo-200 active:scale-95">Get Started</a>
            <?php endif; ?>
        </div>

        <!-- Mobile Hamburger Button (44px+ touch target) -->
        <button type="button" id="mobileMenuBtn" aria-expanded="false" aria-controls="mobileMenu" aria-label="Toggle Menu"
                class="md:hidden min-w-[44px] min-h-[44px] flex items-center justify-center p-2 text-slate-700 hover:text-indigo-600 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 rounded-xl transition">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>
    </div>
</nav>

<!-- Mobile Slide-out Drawer -->
<div id="mobileMenu" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200 md:hidden">
    <div id="mobileDrawer" class="absolute right-0 top-0 bottom-0 w-4/5 max-w-xs bg-white shadow-2xl p-6 flex flex-col justify-between transform translate-x-full transition-transform duration-200 overflow-y-auto">
        <div>
            <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
                <span class="text-xl font-black bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent">Navigation</span>
                <button type="button" id="mobileMenuClose" aria-label="Close menu" class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900 rounded-xl hover:bg-slate-100">✕</button>
            </div>

            <?php if ($is_logged_in): ?>
                <div class="mb-6 p-3.5 bg-indigo-50 border border-indigo-100 rounded-2xl flex items-center gap-3">
                    <div class="w-9 h-9 bg-indigo-600 text-white font-bold rounded-xl flex items-center justify-center text-sm flex-shrink-0">
                        <?php echo e(strtoupper(substr((string)($_SESSION['username'] ?? 'U'), 0, 1))); ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] text-slate-400 font-mono">Signed in as</p>
                        <p class="text-sm font-bold text-slate-900 truncate"><?php echo e($_SESSION['username'] ?? ''); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="flex flex-col gap-2 font-bold text-slate-700">
                <a href="/home" class="px-3.5 py-3 rounded-xl transition hover:bg-indigo-50 hover:text-indigo-600 <?php echo ($current_page === 'home') ? 'bg-indigo-50 text-indigo-600' : ''; ?>">Home</a>
                <?php if ($is_logged_in): ?>
                    <a href="/lab" class="px-3.5 py-3 rounded-xl transition hover:bg-indigo-50 hover:text-indigo-600 <?php echo $is_lab_active ? 'bg-indigo-50 text-indigo-600' : ''; ?>">Labs</a>
                    <a href="/theory" class="px-3.5 py-3 rounded-xl transition hover:bg-indigo-50 hover:text-indigo-600 <?php echo ($current_page === 'theory') ? 'bg-indigo-50 text-indigo-600' : ''; ?>">Theory</a>
                    <a href="/progress" class="px-3.5 py-3 rounded-xl transition hover:bg-indigo-50 hover:text-indigo-600 <?php echo ($current_page === 'progress') ? 'bg-indigo-50 text-indigo-600' : ''; ?>">Progress</a>
                    <a href="/settings" class="px-3.5 py-3 rounded-xl transition hover:bg-indigo-50 hover:text-indigo-600 <?php echo ($current_page === 'settings') ? 'bg-indigo-50 text-indigo-600' : ''; ?>">Settings</a>
                <?php endif; ?>
                <a href="/about" class="px-3.5 py-3 rounded-xl transition hover:bg-indigo-50 hover:text-indigo-600 <?php echo ($current_page === 'about') ? 'bg-indigo-50 text-indigo-600' : ''; ?>">About</a>
            </div>
        </div>

        <div class="pt-6 border-t border-slate-100 flex flex-col gap-3">
            <?php if ($is_logged_in): ?>
                <a href="/logout" class="w-full py-3.5 text-center text-sm font-extrabold text-white bg-rose-500 rounded-xl shadow-md hover:bg-rose-600 transition">Logout</a>
            <?php else: ?>
                <a href="/login" class="w-full py-3.5 text-center text-sm font-extrabold text-indigo-600 border border-indigo-200 rounded-xl hover:bg-indigo-50 transition">Login</a>
                <a href="/signup" class="w-full py-3.5 text-center text-sm font-extrabold text-white bg-indigo-600 rounded-xl shadow-md hover:bg-indigo-700 transition">Get Started</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(() => {
    const btn = document.getElementById('mobileMenuBtn');
    const closeBtn = document.getElementById('mobileMenuClose');
    const menu = document.getElementById('mobileMenu');
    const drawer = document.getElementById('mobileDrawer');
    if (!btn || !menu || !drawer) return;

    const openMenu = () => {
        menu.classList.remove('hidden');
        btn.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(() => {
            menu.classList.remove('opacity-0');
            drawer.classList.remove('translate-x-full');
        });
    };

    const closeMenu = () => {
        menu.classList.add('opacity-0');
        drawer.classList.add('translate-x-full');
        btn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        setTimeout(() => menu.classList.add('hidden'), 200);
    };

    btn.addEventListener('click', () => {
        if (menu.classList.contains('hidden')) openMenu(); else closeMenu();
    });
    if (closeBtn) closeBtn.addEventListener('click', closeMenu);
    menu.addEventListener('click', (e) => { if (e.target === menu) closeMenu(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !menu.classList.contains('hidden')) closeMenu();
    });
})();
</script>
<?php endif; ?>
