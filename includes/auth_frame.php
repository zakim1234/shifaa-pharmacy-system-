<?php
declare(strict_types=1);

/** One pharmacy drawing from the symbols in auth_open(); $style places it. */
function rx(string $symbol, int $width, int $turn, string $style, string $class = 'on-page'): string
{
    return "<svg class=\"rx $class\" viewBox=\"0 0 100 100\" style=\"width:{$width}px;rotate:{$turn}deg;$style\"><use href=\"#rx-$symbol\"/></svg>";
}

/** The sign-in card, shared by login.php and setup.php. The page's form goes between open and close. */
function auth_open(): void
{
    ?>
<svg class="auth-blobs" viewBox="0 0 1066 712" preserveAspectRatio="none" aria-hidden="true">
  <defs><linearGradient id="blob" x1="0" y1="0" x2=".6" y2="1"><stop stop-color="#E4495A"/><stop offset="1" stop-color="#B3172A"/></linearGradient></defs>
  <g fill="url(#blob)">
    <path d="M0 0H249C243 70 302 100 292 165 280 235 190 215 140 238 95 258 60 268 25 240 6 225 0 203 0 180Z"/>
    <path d="M1066 163C1000 170 938 225 935 300 931 380 985 400 993 470 1000 540 992 640 1012 712H1066Z"/>
    <path d="M0 545C50 535 100 545 130 562 188 594 240 640 243 712H0Z"/>
  </g>
</svg>
<svg width="0" height="0" class="position-absolute" aria-hidden="true">
  <symbol id="rx-capsule" viewBox="0 0 100 100"><path d="M50 31h27a19 19 0 0 1 0 38H50z" opacity=".5"/><path d="M50 31H23a19 19 0 0 0 0 38h27z"/></symbol>
  <symbol id="rx-tablet" viewBox="0 0 100 100"><path fill-rule="evenodd" d="M50 10a40 40 0 1 0 0 80 40 40 0 0 0 0-80zM25 46h50a4 4 0 0 1 0 8H25a4 4 0 0 1 0-8z"/></symbol>
  <symbol id="rx-cross" viewBox="0 0 100 100"><path d="M38 12h24a5 5 0 0 1 5 5v16h16a5 5 0 0 1 5 5v24a5 5 0 0 1-5 5H67v16a5 5 0 0 1-5 5H38a5 5 0 0 1-5-5V67H17a5 5 0 0 1-5-5V38a5 5 0 0 1 5-5h16V17a5 5 0 0 1 5-5z"/></symbol>
  <symbol id="rx-bottle" viewBox="0 0 100 100"><rect x="26" y="4" width="48" height="17" rx="4"/><path opacity=".5" d="M32 24h36v5c8 3 12 8 12 16v41a10 10 0 0 1-10 10H30a10 10 0 0 1-10-10V45c0-8 4-13 12-16z"/><path d="M45 47h10v10h10v10H55v10H45V67H35V57h10z"/></symbol>
  <symbol id="rx-blister" viewBox="0 0 100 100"><rect x="18" y="4" width="64" height="92" rx="9" opacity=".42"/><circle cx="37" cy="25" r="11"/><circle cx="63" cy="25" r="11"/><circle cx="37" cy="50" r="11"/><circle cx="63" cy="50" r="11"/><circle cx="37" cy="75" r="11"/><circle cx="63" cy="75" r="11"/></symbol>
  <symbol id="rx-mortar" viewBox="0 0 100 100"><path opacity=".55" d="M55 37 74 6a6 6 0 0 1 11 6L69 37z"/><rect x="8" y="40" width="84" height="11" rx="5.5"/><path d="M15 54h70c0 17-8 27-20 32v2h5a4 4 0 0 1 0 8H30a4 4 0 0 1 0-8h5v-2C23 81 15 71 15 54z"/></symbol>
</svg>
<div class="auth-decor" aria-hidden="true">
  <?= rx('capsule', 128, -38, 'left:3%;top:5%', 'on-red'), rx('tablet', 52, 25, 'left:15.5%;top:4%', 'on-red'), rx('cross', 40, 0, 'left:2.5%;top:25%', 'on-red') ?>
  <?= rx('mortar', 116, 0, 'left:3%;bottom:4%', 'on-red'), rx('blister', 96, 14, 'right:1.5%;top:33%', 'on-red'), rx('capsule', 92, 60, 'right:.5%;bottom:14%', 'on-red') ?>
  <?= rx('bottle', 92, -10, 'left:3.5%;top:49%'), rx('capsule', 78, 24, 'left:34%;top:-4px'), rx('tablet', 38, -20, 'left:52%;top:22px'), rx('cross', 34, 0, 'left:70%;top:20px'), rx('capsule', 84, -28, 'right:9%;top:2%', 'on-page wide-only') ?>
  <?= rx('tablet', 44, 30, 'left:30%;bottom:20px'), rx('capsule', 80, 18, 'left:46%;bottom:-2px'), rx('cross', 34, 0, 'left:62%;bottom:24px'), rx('tablet', 40, -35, 'left:79%;bottom:22px') ?>
</div>
<div class="auth-card">
  <svg class="auth-clouds" viewBox="0 0 820 515" preserveAspectRatio="none" aria-hidden="true">
    <defs>
      <linearGradient id="sky" x1="0" y1="0" x2="1" y2="1"><stop offset=".2" stop-color="#DB3B4B"/><stop offset=".55" stop-color="#C8202D"/><stop offset="1" stop-color="#9E1425"/></linearGradient>
      <filter id="lift" x="-10%" y="-10%" width="120%" height="120%"><feDropShadow dx="0" dy="0" stdDeviation="7" flood-color="#5A0713" flood-opacity=".6"/></filter>
    </defs>
    <rect width="820" height="515" fill="url(#sky)"/>
    <path class="auth-cloud" filter="url(#lift)" d="M-20-20H290L300 0C330 14 395 10 413 47 445 28 498 38 503 72 522 68 536 78 539 90 575 95 605 108 627 117 660 100 705 108 727 129 750 108 778 112 790 108 802 100 812 92 840 80V371C815 372 802 373 790 368 760 420 680 424 651 398 645 415 625 428 603 424 580 448 520 440 504 409 497 412 486 410 482 401 475 424 440 434 417 424 410 440 385 452 361 449 345 478 290 506 228 498 222 499 212 505 204 515L190 535H-20Z"/>
  </svg>
  <div class="auth-card-decor" aria-hidden="true">
    <?= rx('capsule', 104, -32, 'right:178px;top:-4px', 'on-red'), rx('cross', 44, 0, 'right:112px;top:30px', 'on-red'), rx('tablet', 40, 20, 'right:42px;top:22px', 'on-red') ?>
    <?= rx('bottle', 78, 14, 'right:34px;bottom:16px', 'on-red'), rx('capsule', 92, 28, 'right:140px;bottom:-6px', 'on-red'), rx('tablet', 40, -25, 'right:266px;bottom:18px', 'on-red'), rx('cross', 32, 0, 'right:350px;bottom:20px', 'on-red'), rx('tablet', 34, 40, 'right:440px;bottom:12px', 'on-red') ?>
  </div>
  <main class="auth-form">
<?php
}

function auth_close(string $heading, string $text): void
{
    ?>
  </main>
  <section class="auth-welcome">
    <div class="auth-logo" role="img" aria-label="Shifaa Pharmacy. A Promise for Quality"></div>
    <h2><?= htmlspecialchars($heading) ?></h2>
    <p><?= htmlspecialchars($text) ?></p>
  </section>
</div>
<?php
}
