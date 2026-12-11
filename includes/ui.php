<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/** Google Fonts with system fallbacks (pages still work offline). */
function font_links(): string {
    return '<link rel="preconnect" href="https://fonts.googleapis.com">'
        . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600'
        . '&family=Big+Shoulders:opsz,wght@10..72,800&display=swap" rel="stylesheet">';
}

function asset(string $path): string {
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    $v = is_file($file) ? (string)filemtime($file) : '1';
    return url($path) . '?v=' . $v;
}

function flame_mark(): string {
    static $n = 0;
    $id = 'flameGrad' . (++$n);
    return '<svg class="flame-mark" viewBox="0 0 34 42" aria-hidden="true" focusable="false">'
        . '<defs><linearGradient id="' . $id . '" x1="0" y1="1" x2="0" y2="0">'
        . '<stop offset="0" stop-color="#C9520D"/><stop offset=".45" stop-color="#F26A1B"/>'
        . '<stop offset="1" stop-color="#FFB15C"/></linearGradient></defs>'
        . '<path d="M17 1C19 9 30 15 30 27a13 13 0 0 1-26 0C4 19 10 14 12 7c2 4 3 6 5 7 1-5 0-9 0-13Z" fill="url(#' . $id . ')"/>'
        . '<path d="M17 22c3 3 6 5 6 9a6 6 0 0 1-12 0c0-3 3-5 6-9Z" fill="#FFE3CF"/>'
        . '</svg>';
}

/** Real-world proportions: small tanks are short and squat, 50 kg is tall. */
function cylinder_dimensions(float $kg): array {
    $kg = max(1.0, $kg);
    return [
        'h' => round(30 * $kg ** 0.42, 1),
        'w' => round(22 * $kg ** 0.2, 1),
    ];
}

/** An LPG cylinder drawn in SVG, with the size stencilled on the body. */
function cylinder_svg(float $kg): string {
    $d = cylinder_dimensions($kg);
    $w = $d['w'];
    $h = $d['h'];
    $collarW = $w * 0.62;
    $collarX = ($w - $collarW) / 2;
    $collarH = max(9, $h * 0.16);
    $bodyY = $collarH * 0.78;
    $bodyH = $h - $bodyY - 3;
    $footW = $w * 0.8;
    $sizeText = rtrim(rtrim(number_format($kg, 1), '0'), '.');
    $fontSize = min($w * 0.5, $bodyH * 0.3);
    $seamY = $bodyY + $bodyH * 0.52;
    $holeW = $collarW * 0.26;
    $holeH = $collarH * 0.34;
    $f = fn(float $v): string => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');

    return '<svg class="cyl-svg" viewBox="-1 -1 ' . $f($w + 2) . ' ' . $f($h + 2) . '" width="' . $f($w * 1.6) . '" height="' . $f($h * 1.6) . '" style="--w:' . $f($w) . '" aria-hidden="true" focusable="false">'
        // foot ring
        . '<rect x="' . $f(($w - $footW) / 2) . '" y="' . $f($h - 6) . '" width="' . $f($footW) . '" height="6" rx="1.5" fill="#2B1709"/>'
        // body
        . '<rect x="0" y="' . $f($bodyY) . '" width="' . $f($w) . '" height="' . $f($bodyH) . '" rx="' . $f($w * 0.42) . '" ry="' . $f(min($w * 0.32, $bodyH * 0.22)) . '" fill="#F26A1B"/>'
        // light side, for roundness
        . '<rect x="' . $f($w * 0.12) . '" y="' . $f($bodyY + $bodyH * 0.14) . '" width="' . $f($w * 0.09) . '" height="' . $f($bodyH * 0.7) . '" rx="' . $f($w * 0.045) . '" fill="#FFFFFF" opacity=".28"/>'
        // weld seam
        . '<line x1="1" x2="' . $f($w - 1) . '" y1="' . $f($seamY) . '" y2="' . $f($seamY) . '" stroke="#C9520D" stroke-width=".8"/>'
        // collar (shroud) with handle holes
        . '<rect x="' . $f($collarX) . '" y="0" width="' . $f($collarW) . '" height="' . $f($collarH) . '" rx="2.5" fill="#2B1709"/>'
        . '<rect x="' . $f($collarX + $collarW * 0.14) . '" y="' . $f($collarH * 0.22) . '" width="' . $f($holeW) . '" height="' . $f($holeH) . '" rx="' . $f($holeH / 2) . '" fill="#FFF6EF"/>'
        . '<rect x="' . $f($collarX + $collarW * 0.86 - $holeW) . '" y="' . $f($collarH * 0.22) . '" width="' . $f($holeW) . '" height="' . $f($holeH) . '" rx="' . $f($holeH / 2) . '" fill="#FFF6EF"/>'
        // stencilled size
        . '<text x="' . $f($w / 2) . '" y="' . $f($bodyY + $bodyH * 0.44) . '" text-anchor="middle" font-family="Big Shoulders, Arial Narrow, sans-serif" font-weight="800" font-size="' . $f($fontSize) . '" fill="#FFFFFF">' . escape($sizeText) . '</text>'
        . '<text x="' . $f($w / 2) . '" y="' . $f($bodyY + $bodyH * 0.44 + $fontSize * 0.62) . '" text-anchor="middle" font-family="Big Shoulders, Arial Narrow, sans-serif" font-weight="600" font-size="' . $f($fontSize * 0.42) . '" fill="#FFFFFF">kg</text>'
        . '</svg>';
}

/** "Open now" / "Closed now", from config open_hour / close_hour (24h, depot timezone). */
function open_status(): array {
    $config = app_config();
    date_default_timezone_set($config['timezone'] ?? 'Asia/Manila');
    $open = (int)($config['open_hour'] ?? 7);
    $close = (int)($config['close_hour'] ?? 19);
    $hour = (int)date('G');
    $isOpen = $hour >= $open && $hour < $close;
    $fmt = fn(int $h): string => date('g a', mktime($h, 0));
    $week = [];
    $today = (int)date('N');
    foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $i => $day) {
        $week[] = ['day' => $day, 'hours' => $fmt($open) . ' to ' . $fmt($close), 'today' => $today === $i + 1];
    }
    $opensWhen = $fmt($open) . ($hour >= $close ? ' tomorrow' : '');
    return [
        'open' => $isOpen,
        'open_hour' => $open,
        'close_hour' => $close,
        'label' => $isOpen ? 'Open until ' . $fmt($close) : 'Closed, opens ' . $opensWhen,
        'sub' => $isOpen ? 'Until ' . $fmt($close) . ' today' : 'Opens ' . $opensWhen,
        'week' => $week,
    ];
}

/** A product photo URL, or null when the product only has the generic placeholder. */
function product_photo(?string $path): ?string {
    $url = img_or_placeholder($path);
    return str_ends_with($url, 'assets/img/placeholder.png') ? null : $url;
}

function size_label(float $kg): string {
    return rtrim(rtrim(number_format($kg, 1), '0'), '.') . ' kg';
}

function stock_phrase(int $qty, int $reorder): array {
    if ($qty <= 0) {
        return ['out', 'Out of stock'];
    }
    if ($qty <= $reorder) {
        return ['low', 'Only ' . $qty . ' left'];
    }
    return ['ok', 'In stock'];
}
