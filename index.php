<?php
declare(strict_types=1);

$games = require __DIR__ . '/games.php';

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Generated SVG thumbnail so cards never show broken images (no downloads needed). */
function placeholderThumb(string $title): string
{
    $hue  = crc32($title) % 360;
    $hue2 = ($hue + 60) % 360;
    $svg  = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 320 200'>"
          . "<defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'>"
          . "<stop offset='0' stop-color='hsl({$hue},90%,55%)'/>"
          . "<stop offset='1' stop-color='hsl({$hue2},90%,28%)'/></linearGradient></defs>"
          . "<rect width='320' height='200' fill='url(#g)'/>"
          . "<text x='160' y='108' text-anchor='middle' font-family='Arial,sans-serif' font-size='24' font-weight='800' fill='#fff'>"
          . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</text></svg>";
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

$games = array_map(static function (array $g): array {
    $title    = (string)($g['title'] ?? 'Untitled');
    $thumb    = trim((string)($g['thumbnailUrl'] ?? ''));
    $fallback = placeholderThumb($title);
    return [
        'title'    => $title,
        'category' => (string)($g['category'] ?? 'Arcade'),
        'thumb'    => $thumb !== '' ? $thumb : $fallback,
        'fallback' => $fallback,
        'gameUrl'  => trim((string)($g['gameUrl'] ?? '')),
    ];
}, $games);

// Category chips: preferred order first, then any custom categories.
$preferred  = ['Puzzle', 'Action', 'Arcade', 'Match 3', 'Strategy', 'Racing'];
$found      = array_values(array_unique(array_column($games, 'category')));
$categories = array_merge(
    array_values(array_intersect($preferred, $found)),
    array_values(array_diff($found, $preferred))
);
$year = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>United Zone Games | Free Browser Games by United Zone Enterprises</title>
    <meta name="description" content="Play free browser games at United Zone Games: puzzle, action, arcade, match 3, strategy and racing.">
    <meta name="theme-color" content="#0a0816">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <div class="brand">
            <div class="logo" aria-hidden="true">UZ</div>
            <div>
                <h1>United Zone Games</h1>
                <span class="badge">by United Zone Enterprises</span>
            </div>
        </div>

        <div class="controls">
            <label class="search">
                <span class="sr-only">Search games by title</span>
                <input id="search" type="search" placeholder="Search games..." autocomplete="off">
            </label>

            <nav class="chips" aria-label="Filter by category">
                <button class="chip is-active" type="button" data-cat="All" aria-pressed="true">All</button>
                <?php foreach ($categories as $cat): ?>
                    <button class="chip" type="button" data-cat="<?= e($cat) ?>" aria-pressed="false"><?= e($cat) ?></button>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</header>

<main>
    <div class="toolbar">
        <span id="count" aria-live="polite"><?= count($games) ?> games</span>
    </div>

    <section class="grid" aria-label="Games">
        <?php foreach ($games as $g): ?>
            <article class="card"
                     data-category="<?= e($g['category']) ?>"
                     data-title="<?= e(mb_strtolower($g['title'])) ?>">
                <div class="thumb">
                    <img src="<?= e($g['thumb']) ?>"
                         data-fallback="<?= e($g['fallback']) ?>"
                         onerror="this.onerror=null;this.src=this.dataset.fallback"
                         alt="<?= e($g['title']) ?> thumbnail"
                         loading="lazy" decoding="async">
                </div>
                <div class="card-body">
                    <h3><?= e($g['title']) ?></h3>
                    <span class="tag"><?= e($g['category']) ?></span>
                    <button class="btn btn-play" type="button"
                            data-game-url="<?= e($g['gameUrl']) ?>"
                            data-title="<?= e($g['title']) ?>"
                            <?= $g['gameUrl'] === '' ? 'disabled' : '' ?>>▶ Play</button>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <div id="empty" class="empty" hidden>
        <p>No games match your search.</p>
        <button id="reset" class="btn btn-ghost" type="button">Clear filters</button>
    </div>
</main>

<!-- Game player: full-screen overlay -->
<div id="player" class="player" hidden role="dialog" aria-modal="true" aria-labelledby="player-title">
    <div class="player-bar">
        <button id="btn-back" class="btn btn-ghost" type="button">
            <span class="txt-lg">← Back to Catalog</span><span class="txt-sm">← Back</span>
        </button>
        <h2 id="player-title"></h2>
        <div class="player-actions">
            <button id="btn-reload" class="btn btn-ghost" type="button">
                <span aria-hidden="true">⟳</span> Reload
            </button>
            <button id="btn-fs" class="btn btn-ghost" type="button" aria-pressed="false">
                <span aria-hidden="true">⛶</span> <span class="txt-lg">Fullscreen</span>
            </button>
        </div>
    </div>

    <div class="player-stage">
        <div id="loader" class="loader" role="status">
            <div class="spinner" aria-hidden="true"></div>
            <p>Loading game...</p>
        </div>

        <div id="fallback" class="fallback" hidden>
            <h3>Oops, this game couldn't load</h3>
            <p>The game may be unavailable or blocked by your browser. Try again, or open it in a new tab.</p>
            <div class="row">
                <button id="retry" class="btn" type="button">Try again</button>
                <a id="open-tab" class="btn btn-ghost" href="#" target="_blank" rel="noopener">Open in new tab</a>
            </div>
        </div>

        <iframe id="game-frame" title="Game player" allow="autoplay; fullscreen; gamepad; pointer-lock" referrerpolicy="strict-origin-when-cross-origin" hidden></iframe>
    </div>
</div>

<footer class="site-footer">
    <div class="footer-inner">
        <div>
            <h4>United Zone Games</h4>
            <p>Free browser games from United Zone Enterprises. Play instantly on desktop, tablet, or mobile.</p>
        </div>
        <div>
            <h4>Browse</h4>
            <ul>
                <li><a href="#">All Games</a></li>
                <li><a href="#">New Releases</a></li>
                <li><a href="#">Contact</a></li>
            </ul>
        </div>
        <div>
            <h4>Legal</h4>
            <ul>
                <li><a href="#">Terms of Use</a></li>
                <li><a href="#">Privacy Policy</a></li>
            </ul>
        </div>
    </div>
    <p class="legal">
        © <?= e($year) ?> United Zone Enterprises. All rights reserved.
        <!-- PLACEHOLDER disclaimer: replace with approved legal text. Games are provided by third parties via GamePix. -->
        Games are provided by third-party publishers and remain their property. Placeholder terms: replace before launch.
    </p>
</footer>

</body>
</html>
