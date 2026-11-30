<?php
require_once __DIR__ . '/functions.php';

/** Inline SVG icon set (stroke icons). */
function icon(string $name, string $cls = 'w-5 h-5'): string
{
    static $paths = [
        'home'      => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10',
        'calendar'  => 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z',
        'list'      => 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01',
        'inbox'     => 'M4 13l2-8h12l2 8M4 13v6h16v-6M4 13h5l1 2h4l1-2h5',
        'doctor'    => 'M12 3a4 4 0 100 8 4 4 0 000-8zM4 21v-1a6 6 0 016-6h4a6 6 0 016 6v1M12 14v4M10 16h4',
        'clock'     => 'M12 6v6l4 2M12 21a9 9 0 100-18 9 9 0 000 18z',
        'users'     => 'M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 10a4 4 0 100-8 4 4 0 000 8zM21 20v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8',
        'check'     => 'M5 13l4 4L19 7',
        'x'         => 'M6 6l12 12M18 6L6 18',
        'hourglass' => 'M6 3h12M6 21h12M7 3v4l5 5-5 5v4M17 3v4l-5 5 5 5v4',
        'logout'    => 'M15 17l5-5-5-5M20 12H9M12 21H5a1 1 0 01-1-1V4a1 1 0 011-1h7',
        'menu'      => 'M4 6h16M4 12h16M4 18h16',
        'plus'      => 'M12 5v14M5 12h14',
        'shield'    => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z',
        'heart'     => 'M12 21s-7-4.6-9.3-9A5.2 5.2 0 0112 6.6 5.2 5.2 0 0121.3 12C19 16.4 12 21 12 21z',
    ];
    return '<svg class="' . $cls . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="' . ($paths[$name] ?? $paths['plus']) . '"/></svg>';
}

function brand_mark(string $textCls = 'text-white'): string
{
    return '<span class="inline-flex items-center gap-2.5"><span class="brand-mark">' . icon('plus', 'w-5 h-5') . '</span>'
         . '<span class="font-head font-extrabold tracking-tight ' . $textCls . '">Moses <span class="font-semibold opacity-80">Healthcare</span></span></span>';
}

function initials(string $name): string
{
    $parts = array_values(array_filter(preg_split('/\s+/', $name), fn($p) => $p !== '' && strcasecmp($p, 'Dr.') !== 0));
    $i = '';
    foreach (array_slice($parts, 0, 2) as $p) { $i .= mb_strtoupper(mb_substr($p, 0, 1)); }
    return $i ?: 'U';
}

function html_head(string $title): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0c4a6e">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> | Moses Healthcare</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Questrial&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: { fontFamily: {
  sans: ['"Century Gothic"','CenturyGothic','AppleGothic','Questrial','sans-serif'],
  head: ['Montserrat','"Century Gothic"','sans-serif']
} } } };
</script>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<?php }

/** Shared dashboard shell used by every role: sidebar + header + footer. */
function layout_start(string $title, array $nav, string $roleLabel): void
{
    $u = current_user();
    html_head($title); ?>
<body class="bg-slate-50 min-h-screen text-slate-700 antialiased">
<div class="flex min-h-screen">
  <div id="overlay" class="fixed inset-0 bg-slate-900/50 z-30 hidden lg:hidden"></div>

  <aside id="sidebar" class="sidebar fixed lg:sticky top-0 h-screen z-40 w-72 lg:w-64 shrink-0 flex flex-col -translate-x-full lg:translate-x-0 transition-transform duration-200">
    <div class="px-6 py-6"><?= brand_mark() ?></div>
    <div class="px-6 pb-2 text-[11px] uppercase tracking-widest text-sky-300/80 font-head font-semibold"><?= e($roleLabel) ?> Portal</div>
    <nav class="flex-1 px-3 py-2 space-y-1 overflow-y-auto">
      <?php foreach ($nav as [$id, $label, $ic]): ?>
        <a href="#<?= e($id) ?>" data-nav="<?= e($id) ?>" class="nav-link"><?= icon($ic) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="p-3 border-t border-white/10">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <button class="nav-link w-full text-left"><?= icon('logout') ?><span>Logout</span></button>
    </form>
  </aside>

  <div class="flex-1 min-w-0 flex flex-col">
    <header class="topbar sticky top-0 z-20 px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between">
      <div class="flex items-center gap-3 min-w-0">
        <button id="menuBtn" class="lg:hidden p-2 -ml-2 rounded-lg text-sky-900 hover:bg-sky-50" aria-label="Open menu"><?= icon('menu', 'w-6 h-6') ?></button>
        <h1 id="pageTitle" class="font-head font-bold text-lg sm:text-xl text-sky-950 truncate"><?= e($title) ?></h1>
      </div>
      <div class="flex items-center gap-4">
        <span class="hidden md:block text-sm text-slate-500"><?= date('l, d M Y') ?></span>
        <div class="flex items-center gap-3">
          <div class="text-right hidden sm:block leading-tight">
            <div class="text-sm font-semibold text-sky-950"><?= e($u['name'] ?? '') ?></div>
            <div class="text-xs text-slate-500"><?= e($roleLabel) ?></div>
          </div>
          <div class="avatar"><?= e(initials($u['name'] ?? '')) ?></div>
        </div>
      </div>
    </header>
    <main class="flex-1 p-4 sm:p-6 lg:p-8">
<?php }

function layout_end(): void { ?>
    </main>
    <footer class="border-t border-slate-200 bg-white px-4 sm:px-8 py-4 flex flex-col sm:flex-row gap-1 sm:justify-between text-xs text-slate-500">
      <span>&copy; <?= date('Y') ?> Moses Healthcare. All rights reserved.</span>
      <span>Caring for you, every step of the way.</span>
    </footer>
  </div>
</div>
<div id="toast" class="fixed bottom-5 right-5 left-5 sm:left-auto z-50 hidden sm:max-w-xs rounded-xl px-4 py-3 text-sm text-white shadow-lg"></div>
<script src="<?= e(url('assets/css/js/app.js')) ?>"></script>
</body>
</html>
<?php }

function stat_card(string $label, $value, string $ic): void { ?>
  <div class="stat-card">
    <div class="stat-icon"><?= icon($ic, 'w-6 h-6') ?></div>
    <div><div class="font-head text-2xl font-bold text-sky-950"><?= e($value) ?></div><div class="text-xs text-slate-500 mt-0.5"><?= e($label) ?></div></div>
  </div>
<?php }

/** Split-screen layout for login / registration. */
function auth_start(string $title, string $subtitle, string $maxw = 'max-w-md'): void
{
    html_head($title); $f = flash_get(); ?>
<body class="min-h-screen bg-white antialiased text-slate-700">
<div class="min-h-screen lg:grid lg:grid-cols-5">
  <aside class="hidden lg:flex lg:col-span-2 auth-panel flex-col justify-between p-12 text-white">
    <a href="<?= e(url('index.php')) ?>"><?= brand_mark() ?></a>
    <div>
      <h2 class="font-head text-4xl font-extrabold leading-tight">Healthcare that fits your schedule.</h2>
      <p class="mt-4 text-sky-100/90 leading-relaxed">Find the right specialist, choose a time that suits you and manage every appointment from one secure place.</p>
      <ul class="mt-8 space-y-4 text-sm">
        <li class="flex items-center gap-3"><span class="panel-ic"><?= icon('shield') ?></span> Secure, private patient accounts</li>
        <li class="flex items-center gap-3"><span class="panel-ic"><?= icon('doctor') ?></span> Qualified doctors across specialties</li>
        <li class="flex items-center gap-3"><span class="panel-ic"><?= icon('calendar') ?></span> Real-time appointment booking</li>
      </ul>
    </div>
    <p class="text-xs text-sky-200/70">&copy; <?= date('Y') ?> Moses Healthcare</p>
  </aside>

  <main class="lg:col-span-3 flex flex-col min-h-screen bg-slate-50">
    <div class="lg:hidden auth-panel px-6 py-5"><a href="<?= e(url('index.php')) ?>"><?= brand_mark() ?></a></div>
    <div class="flex-1 flex items-center justify-center p-5 sm:p-10">
      <div class="w-full <?= e($maxw) ?>">
        <div class="mb-6">
          <h1 class="font-head text-2xl sm:text-3xl font-bold text-sky-950"><?= e($title) ?></h1>
          <p class="text-sm text-slate-500 mt-1"><?= e($subtitle) ?></p>
        </div>
        <div class="card !p-6 sm:!p-8">
          <?php if ($f): ?>
            <div class="mb-4 rounded-lg px-4 py-3 text-sm <?= $f['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-red-800 border border-red-200' ?>"><?= e($f['msg']) ?></div>
          <?php endif;
}

function auth_end(): void { ?>
        </div>
      </div>
    </div>
    <p class="text-center text-xs text-slate-400 pb-5">&copy; <?= date('Y') ?> Moses Healthcare</p>
  </main>
</div>
</body>
</html>
<?php }