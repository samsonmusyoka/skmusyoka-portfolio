<?php
/**
 * Shared helpers: escaping, URLs, CSRF, flash messages, formatting, icons,
 * Markdown rendering, cover art and inquiry email notifications.
 */
declare(strict_types=1);

/* -------------------------------------------------------------------------
 * Output & site identity
 * ---------------------------------------------------------------------- */

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function site_name(): string
{
    return (string) env('APP_NAME', 'Samson Musyoka');
}

function contact_email(): string
{
    return (string) env('CONTACT_EMAIL', 'hello@skmusyoka.in');
}

function booking_url(): string
{
    $url = trim((string) env('BOOKING_URL', ''));
    return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
}

/**
 * Primary CTA destination: external booking link when configured, otherwise
 * the on-site consultation form.
 */
function consultation_url(): string
{
    $booking = booking_url();
    return $booking !== '' ? $booking : url('contact') . '#contact-form';
}

function social_links(): array
{
    return [
        'linkedin' => (string) env('LINKEDIN_URL', 'https://www.linkedin.com/in/skmusyoka/'),
        'github'   => (string) env('GITHUB_URL', 'https://github.com/skmusyoka'),
        'x'        => (string) env('X_URL', 'https://x.com/skmusyoka_'),
    ];
}

function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $configured = trim((string) env('APP_URL', ''));
    if ($configured !== '') {
        return $base = rtrim($configured, '/');
    }

    if (PHP_SAPI === 'cli') {
        return $base = 'http://localhost:8000';
    }

    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

    return $base = ($https ? 'https' : 'http') . '://' . $host;
}

/**
 * Build an absolute site URL. External, mailto and tel URLs pass through.
 */
function url(string $path = ''): string
{
    $path = trim($path);
    if ($path === '') {
        return base_url() . '/';
    }
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'mailto:') || str_starts_with($path, 'tel:')) {
        return $path;
    }
    return base_url() . '/' . ltrim($path, '/');
}

/**
 * Versioned asset URL for safe long-lived caching.
 */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = APP_ROOT . '/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : APP_VERSION;
    return url($path) . '?v=' . rawurlencode($version);
}

function canonical_url(string $path = ''): string
{
    return url($path);
}

/* -------------------------------------------------------------------------
 * CSRF, flash messages & contact form state
 * ---------------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

/**
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

function set_contact_form_state(array $errors, array $old): void
{
    $_SESSION['contact_form_state'] = ['errors' => $errors, 'old' => $old];
}

/**
 * @return array{errors: array<string, string>, old: array<string, string>}
 */
function pull_contact_form_state(): array
{
    $state = $_SESSION['contact_form_state'] ?? null;
    unset($_SESSION['contact_form_state']);
    if (!is_array($state)) {
        return ['errors' => [], 'old' => []];
    }
    return [
        'errors' => is_array($state['errors'] ?? null) ? $state['errors'] : [],
        'old'    => is_array($state['old'] ?? null) ? $state['old'] : [],
    ];
}

/* -------------------------------------------------------------------------
 * Routing helpers
 * ---------------------------------------------------------------------- */

function redirect(string $destination, int $status = 303): void
{
    if (!preg_match('#^https?://#i', $destination)) {
        $destination = url($destination);
    }
    if (!headers_sent()) {
        header('Location: ' . $destination, true, $status);
    }
    exit;
}

function is_active_page(string $page, string $current): string
{
    return $page === $current ? ' aria-current="page"' : '';
}

function category_label(string $slug, string $type = 'project'): string
{
    $map = $type === 'post' ? insight_categories() : project_categories();
    return $map[$slug] ?? ucfirst(str_replace('-', ' ', $slug));
}

function project_categories(): array
{
    return [
        'cloud'      => 'Cloud & DevOps',
        'automation' => 'Workflow Automation',
        'consulting' => 'ICT Consulting',
        'software'   => 'Custom Software',
    ];
}

function insight_categories(): array
{
    return [
        'cloud'      => 'Cloud Architecture',
        'automation' => 'Automation',
        'security'   => 'Cloud Security',
        'strategy'   => 'Digital Strategy',
        'engineering' => 'Engineering',
    ];
}

function category_mark(string $category): string
{
    return [
        'cloud'      => 'AWS',
        'automation' => 'n8n',
        'consulting' => 'ICT',
        'software'   => 'APP',
    ][$category] ?? 'SK';
}

function category_icon(string $icon): string
{
    return in_array($icon, ['cloud', 'workflow', 'compass', 'code', 'database', 'server', 'shield', 'zap', 'sparkles'], true) ? $icon : 'sparkles';
}

/* -------------------------------------------------------------------------
 * Formatting & normalisation
 * ---------------------------------------------------------------------- */

function slugify(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? $text;
    return trim($text, '-');
}

function format_date(?string $date, string $format = 'M j, Y'): string
{
    if ($date === null || trim($date) === '') {
        return '';
    }
    try {
        return (new DateTimeImmutable($date))->format($format);
    } catch (Throwable) {
        return $date;
    }
}

function reading_time(string $content): int
{
    $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($content)) ?? '');
    $words = preg_match_all('/[\p{L}\p{N}]+/u', $plain);
    return max(1, (int) ceil(((int) $words) / 200));
}

function excerpt_text(string $text, int $length = 160): string
{
    $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? '');
    if (mb_strlen($plain) <= $length) {
        return $plain;
    }
    $cut = mb_substr($plain, 0, $length);
    $lastSpace = mb_strrpos($cut, ' ');
    if ($lastSpace !== false && $lastSpace > $length * 0.6) {
        $cut = mb_substr($cut, 0, $lastSpace);
    }
    return rtrim($cut, " \t\n\r\0\x0B.,;:") . '…';
}

/**
 * Decode a JSON array or comma-separated string into a clean list.
 *
 * @return array<int, string>
 */
function decode_list(mixed $value): array
{
    if (is_array($value)) {
        $items = $value;
    } elseif (is_string($value) && trim($value) !== '') {
        $trimmed = trim($value);
        $decoded = null;
        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
        }
        $items = is_array($decoded) ? $decoded : explode(',', $trimmed);
    } else {
        return [];
    }

    $clean = [];
    foreach ($items as $item) {
        $item = trim((string) $item);
        if ($item !== '') {
            $clean[] = $item;
        }
    }
    return array_values(array_unique($clean));
}

/**
 * Decode project metrics stored as JSON ([{value,label}]) or text lines
 * ("value | label").
 *
 * @return array<int, array{value: string, label: string}>
 */
function decode_metrics(mixed $value): array
{
    if (is_array($value)) {
        $items = $value;
    } elseif (is_string($value) && trim($value) !== '') {
        $trimmed = trim($value);
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            $items = $decoded;
        } else {
            $items = [];
            foreach (preg_split('/\r\n|\r|\n/', $trimmed) ?: [] as $line) {
                if (str_contains($line, '|')) {
                    [$v, $l] = array_map('trim', explode('|', $line, 2));
                    $items[] = ['value' => $v, 'label' => $l];
                }
            }
        }
    } else {
        return [];
    }

    $metrics = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $v = trim((string) ($item['value'] ?? ''));
        $l = trim((string) ($item['label'] ?? ''));
        if ($v !== '' && $l !== '') {
            $metrics[] = ['value' => $v, 'label' => $l];
        }
    }
    return $metrics;
}

function safe_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '#';
    }
    if (str_starts_with($url, '#') || str_starts_with($url, '/')) {
        return $url;
    }
    if (preg_match('#^(https?://|mailto:|tel:)#i', $url)) {
        return $url;
    }
    return '#';
}

/* -------------------------------------------------------------------------
 * Inline SVG icons
 * ---------------------------------------------------------------------- */

function icon(string $name, string $class = ''): string
{
    $classes = trim('icon ' . $class);
    $stroke = [
        'cloud'       => '<path d="M17.5 19a4.5 4.5 0 0 0 .4-9A6 6 0 0 0 6.3 9.4 5 5 0 0 0 6 19h11.5Z"/>',
        'workflow'    => '<rect x="3" y="4" width="6" height="6" rx="1.5"/><rect x="15" y="14" width="6" height="6" rx="1.5"/><path d="M9 7h3a3 3 0 0 1 3 3v4"/><path d="M15 17h-2.5"/>',
        'compass'     => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/>',
        'code'        => '<path d="m8 9-3 3 3 3"/><path d="m16 9 3 3-3 3"/><path d="m13.5 5-3 14"/>',
        'check'       => '<path d="m5 12 4.5 4.5L19 7"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'arrow-up-right' => '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
        'arrow-down'  => '<path d="M12 5v14"/><path d="m6 13 6 6 6-6"/>',
        'mail'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/>',
        'pin'         => '<path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield'      => '<path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'sparkles'    => '<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/><path d="m19 15 .8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15Z"/>',
        'quote'       => '<path d="M9 11H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v3c0 3-1.5 5-4 6"/><path d="M19 11h-4a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v3c0 3-1.5 5-4 6"/>',
        'sun'         => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42"/>',
        'moon'        => '<path d="M20 15.5A8.5 8.5 0 0 1 8.5 4 8.5 8.5 0 1 0 20 15.5Z"/>',
        'menu'        => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'       => '<path d="m6 6 12 12M18 6 6 18"/>',
        'calendar'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'database'    => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.66 3.58 3 8 3s8-1.34 8-3V6"/><path d="M4 12v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6"/>',
        'server'      => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
        'lock'        => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'zap'         => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
    ];
    $filled = [
        'linkedin' => '<path d="M4.98 3.5A2.5 2.5 0 1 0 5 8.5a2.5 2.5 0 0 0-.02-5ZM3 9.75h4V21H3V9.75Zm6.5 0h3.83v1.54h.05c.53-1 1.84-2.06 3.79-2.06 4.05 0 4.8 2.67 4.8 6.13V21h-4v-5.05c0-1.2-.02-2.75-1.68-2.75-1.68 0-1.94 1.31-1.94 2.66V21h-3.85V9.75Z"/>',
        'github'   => '<path d="M12 2a10 10 0 0 0-3.16 19.49c.5.09.68-.22.68-.48v-1.7c-2.78.6-3.37-1.34-3.37-1.34-.45-1.16-1.11-1.47-1.11-1.47-.91-.62.07-.61.07-.61 1 .07 1.53 1.03 1.53 1.03.9 1.53 2.35 1.09 2.92.83.09-.65.35-1.09.63-1.34-2.22-.25-4.55-1.11-4.55-4.94 0-1.09.39-1.98 1.03-2.68-.1-.25-.45-1.27.1-2.64 0 0 .84-.27 2.75 1.02a9.5 9.5 0 0 1 5 0c1.91-1.29 2.75-1.02 2.75-1.02.55 1.37.2 2.39.1 2.64.64.7 1.03 1.59 1.03 2.68 0 3.84-2.34 4.68-4.57 4.93.36.31.68.92.68 1.85v2.74c0 .27.18.58.69.48A10 10 0 0 0 12 2Z"/>',
        'x'        => '<path d="M17.53 3H21l-7.55 8.63L22.2 21h-6.63l-5.2-6.8L4.43 21H1l8.06-9.2L1.5 3h6.8l4.7 6.22L17.53 3Zm-1.2 16.2h1.8L7.73 4.7H5.8l10.53 14.5Z"/>',
    ];

    if (isset($filled[$name])) {
        return '<svg class="' . e($classes) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">' . $filled[$name] . '</svg>';
    }

    $path = $stroke[$name] ?? $stroke['sparkles'];
    return '<svg class="' . e($classes) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
}

/* -------------------------------------------------------------------------
 * Cover art (lightweight, image-free SVG covers)
 * ---------------------------------------------------------------------- */

function cover_art(string $accent = 'blue', string $eyebrow = '', string $mark = 'SK', string $variant = 'orbit'): string
{
    static $sequence = 0;
    $sequence++;
    $accent = in_array($accent, ['blue', 'emerald', 'violet', 'amber'], true) ? $accent : 'blue';
    $variant = in_array($variant, ['orbit', 'grid', 'wave'], true) ? $variant : 'orbit';
    $id = 'cover-grid-' . $sequence;
    $label = trim($eyebrow . ' ' . $mark);

    $shape = match ($variant) {
        'grid' => '<rect x="196" y="38" width="86" height="86" rx="18" transform="rotate(12 239 81)"/>'
            . '<rect x="212" y="54" width="54" height="54" rx="12" transform="rotate(-8 239 81)"/>'
            . '<path d="M188 140h120M188 124h86M188 108h58"/>',
        'wave' => '<path d="M150 108c26-32 48-32 74 0s48 32 74 0 48-32 74 0"/><path d="M150 128c26-32 48-32 74 0s48 32 74 0 48-32 74 0" opacity=".55"/>'
            . '<circle cx="292" cy="108" r="7"/><circle cx="218" cy="108" r="5"/><circle cx="364" cy="128" r="5"/>',
        default => '<circle cx="250" cy="88" r="56"/><circle cx="250" cy="88" r="80" opacity=".4"/>'
            . '<ellipse cx="250" cy="88" rx="106" ry="34" transform="rotate(-24 250 88)"/>'
            . '<ellipse cx="250" cy="88" rx="106" ry="34" transform="rotate(36 250 88)" opacity=".55"/>'
            . '<circle cx="250" cy="88" r="8" fill="currentColor" stroke="none"/>'
            . '<circle cx="343" cy="47" r="5" fill="currentColor" stroke="none"/>'
            . '<circle cx="166" cy="124" r="4" fill="currentColor" stroke="none"/>',
    };

    $eyebrowHtml = $eyebrow !== '' ? '<span class="cover-art__eyebrow">' . e($eyebrow) . '</span>' : '';

    return '<div class="cover-art cover-art--' . e($accent) . '" role="img" aria-label="' . e($label !== '' ? $label . ' illustration' : 'Decorative illustration') . '">'
        . '<svg class="cover-art__grid" viewBox="0 0 640 400" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
        . '<defs><pattern id="' . e($id) . '" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" fill="none" stroke="currentColor" stroke-width="1"/></pattern></defs>'
        . '<rect width="640" height="400" fill="url(#' . e($id) . ')"/>'
        . '</svg>'
        . '<svg class="cover-art__shape" viewBox="0 0 440 180" aria-hidden="true" focusable="false">' . $shape . '</svg>'
        . $eyebrowHtml
        . '<span class="cover-art__mark">' . e($mark) . '</span>'
        . '</div>';
}

/**
 * Render an uploaded/remote cover image when available, otherwise SVG art.
 */
function item_cover(array $item, string $eyebrow, string $mark, string $variant = 'orbit', string $alt = ''): string
{
    $image = trim((string) ($item['cover_image'] ?? ''));
    if ($image !== '') {
        return '<img class="cover-image" src="' . e($image) . '" alt="' . e($alt !== '' ? $alt : $item['title'] ?? '') . '" loading="lazy" decoding="async" width="640" height="400">';
    }
    return cover_art((string) ($item['accent'] ?? 'blue'), $eyebrow, $mark, $variant);
}

/* -------------------------------------------------------------------------
 * Markdown renderer (safe: raw HTML is escaped, URLs are allow-listed)
 * ---------------------------------------------------------------------- */

function render_markdown(string $markdown): string
{
    $markdown = str_replace(["\r\n", "\r"], "\n", $markdown);
    $markdown = preg_replace('/^\xEF\xBB\xBF/', '', $markdown) ?? $markdown;

    $codeBlocks = [];
    $markdown = preg_replace_callback(
        '/^```([A-Za-z0-9_+\-]*)[ \t]*\n(.*?)^```[ \t]*$/ms',
        static function (array $m) use (&$codeBlocks): string {
            $lang = strtolower($m[1]);
            $allowed = ['php', 'js', 'javascript', 'json', 'bash', 'shell', 'sql', 'html', 'css', 'yaml', 'yml', 'text', 'nginx', 'apache', 'ini', 'env'];
            $class = in_array($lang, $allowed, true) ? ' class="language-' . $lang . '"' : '';
            $token = "\x1BCODE" . count($codeBlocks) . "\x1B";
            $codeBlocks[] = '<pre class="code-block"><code' . $class . '>'
                . htmlspecialchars(rtrim($m[2]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</code></pre>';
            return "\n\n" . $token . "\n\n";
        },
        $markdown
    ) ?? $markdown;

    $escaped = htmlspecialchars($markdown, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $lines = explode("\n", $escaped);
    $count = count($lines);
    $html = [];
    $i = 0;

    while ($i < $count) {
        $trim = trim($lines[$i]);

        if ($trim === '') {
            $i++;
            continue;
        }

        if (preg_match('/^\x1BCODE(\d+)\x1B$/', $trim, $m)) {
            $html[] = $codeBlocks[(int) $m[1]] ?? '';
            $i++;
            continue;
        }

        if (preg_match('/^(#{1,6})\s+(.+?)\s*#*\s*$/', $trim, $m)) {
            $level = min(6, max(2, strlen($m[1])));
            $html[] = '<h' . $level . '>' . md_inline($m[2]) . '</h' . $level . '>';
            $i++;
            continue;
        }

        if (preg_match('/^([-*_])(?:\s*\1){2,}\s*$/', $trim)) {
            $html[] = '<hr>';
            $i++;
            continue;
        }

        // Pipe tables
        if (str_contains($trim, '|') && isset($lines[$i + 1]) && preg_match('/^\s*\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)+\|?\s*$/', $lines[$i + 1])) {
            [$tableHtml, $consumed] = md_table(array_slice($lines, $i));
            $html[] = $tableHtml;
            $i += $consumed;
            continue;
        }

        // Blockquote
        if (preg_match('/^&gt;\s?/', $trim)) {
            $buffer = [];
            while ($i < $count && preg_match('/^&gt;\s?/', trim($lines[$i]))) {
                $buffer[] = preg_replace('/^&gt;\s?/', '', trim($lines[$i])) ?? '';
                $i++;
            }
            $html[] = '<blockquote><p>' . implode('<br>', array_map('md_inline', $buffer)) . '</p></blockquote>';
            continue;
        }

        // Unordered list
        if (preg_match('/^[-*+]\s+/', $trim)) {
            $items = [];
            while ($i < $count && preg_match('/^[-*+]\s+(.+)$/', trim($lines[$i]), $m)) {
                $items[] = '<li>' . md_inline($m[1]) . '</li>';
                $i++;
            }
            $html[] = '<ul>' . implode('', $items) . '</ul>';
            continue;
        }

        // Ordered list
        if (preg_match('/^\d+[.)]\s+/', $trim)) {
            $items = [];
            while ($i < $count && preg_match('/^\d+[.)]\s+(.+)$/', trim($lines[$i]), $m)) {
                $items[] = '<li>' . md_inline($m[1]) . '</li>';
                $i++;
            }
            $html[] = '<ol>' . implode('', $items) . '</ol>';
            continue;
        }

        // Paragraph: gather until blank line or a new block opener
        $buffer = [];
        while ($i < $count) {
            $t = trim($lines[$i]);
            if ($t === ''
                || preg_match('/^(#{1,6})\s+/', $t)
                || preg_match('/^[-*+]\s+/', $t)
                || preg_match('/^\d+[.)]\s+/', $t)
                || preg_match('/^&gt;\s?/', $t)
                || preg_match('/^([-*_])(?:\s*\1){2,}\s*$/', $t)
                || preg_match('/^\x1BCODE\d+\x1B$/', $t)
                || str_starts_with($t, '|')) {
                break;
            }
            $buffer[] = $t;
            $i++;
        }

        if ($buffer !== []) {
            $html[] = '<p>' . md_inline(implode(' ', $buffer)) . '</p>';
        } else {
            $html[] = '<p>' . md_inline($trim) . '</p>';
            $i++;
        }
    }

    return implode("\n", $html);
}

function md_inline(string $text): string
{
    $tokens = [];
    $text = preg_replace_callback('/`([^`]+)`/', static function (array $m) use (&$tokens): string {
        $tokens[] = '<code>' . $m[1] . '</code>';
        return "\x1BINL" . (count($tokens) - 1) . "\x1B";
    }, $text) ?? $text;

    $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', static function (array $m): string {
        $src = safe_url(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($src === '#') {
            return $m[1];
        }
        return '<img src="' . e($src) . '" alt="' . $m[1] . '" loading="lazy" decoding="async">';
    }, $text) ?? $text;

    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', static function (array $m): string {
        $href = safe_url(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $external = preg_match('#^https?://#i', $href) === 1 && !str_starts_with($href, base_url() . '/');
        $attrs = $external ? ' target="_blank" rel="noopener noreferrer"' : '';
        return '<a href="' . e($href) . '"' . $attrs . '>' . $m[1] . '</a>';
    }, $text) ?? $text;

    $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
    $text = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $text) ?? $text;
    $text = preg_replace('/~~([^~]+)~~/', '<del>$1</del>', $text) ?? $text;

    return preg_replace_callback('/\x1BINL(\d+)\x1B/', static function (array $m) use ($tokens): string {
        return $tokens[(int) $m[1]] ?? '';
    }, $text) ?? $text;
}

/**
 * @return array{0: string, 1: int} HTML and number of lines consumed
 */
function md_table(array $lines): array
{
    $split = static function (string $line): array {
        $line = trim($line);
        $line = trim($line, '|');
        return array_map('trim', explode('|', $line));
    };

    $headers = $split($lines[0]);
    $rows = [];
    $i = 2;
    while (isset($lines[$i]) && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
        $rows[] = $split($lines[$i]);
        $i++;
    }

    $html = '<div class="table-wrap"><table><thead><tr>';
    foreach ($headers as $cell) {
        $html .= '<th scope="col">' . md_inline($cell) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($headers as $index => $unused) {
            $html .= '<td>' . md_inline($row[$index] ?? '') . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table></div>';

    return [$html, $i];
}

/**
 * Add stable IDs to H2 headings and return a table of contents.
 *
 * @return array{html: string, toc: array<int, array{id: string, title: string}>}
 */
function build_toc(string $html): array
{
    $toc = [];
    $used = [];
    $html = preg_replace_callback('/<h2>(.*?)<\/h2>/s', static function (array $m) use (&$toc, &$used): string {
        $title = html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $slug = slugify($title) ?: 'section';
        $base = $slug;
        $n = 2;
        while (isset($used[$slug])) {
            $slug = $base . '-' . $n;
            $n++;
        }
        $used[$slug] = true;
        $toc[] = ['id' => $slug, 'title' => $title];
        return '<h2 id="' . e($slug) . '">' . $m[1] . '</h2>';
    }, $html) ?? $html;

    return ['html' => $html, 'toc' => $toc];
}

/* -------------------------------------------------------------------------
 * Request helpers & inquiry notifications
 * ---------------------------------------------------------------------- */

function client_ip_hash(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return hash_hmac('sha256', $ip, (string) env('APP_KEY', 'skmusyoka-dev-key'));
}

function user_agent(): string
{
    return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

/**
 * Send a plain-text notification to the site owner. Returns true on handoff to
 * the local mail transport; the inquiry is always stored in the database even
 * if mail delivery is unavailable.
 */
function send_inquiry_notification(array $inquiry): bool
{
    $to = trim((string) env('MAIL_TO', contact_email()));
    $from = trim((string) env('MAIL_FROM', 'no-reply@' . (parse_url(base_url(), PHP_URL_HOST) ?: 'localhost')));
    $fromName = str_replace(["\r", "\n"], '', (string) env('MAIL_FROM_NAME', 'SK Musyoka Website'));

    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $safeName = str_replace(["\r", "\n"], ' ', (string) ($inquiry['name'] ?? 'Website visitor'));
    $subject = 'New consultation inquiry from ' . $safeName;

    $lines = [
        'New consultation inquiry via ' . base_url(),
        '',
        'Name:    ' . ($inquiry['name'] ?? ''),
        'Email:   ' . ($inquiry['email'] ?? ''),
        'Phone:   ' . (($inquiry['phone'] ?? '') !== '' ? $inquiry['phone'] : '—'),
        'Company: ' . (($inquiry['company'] ?? '') !== '' ? $inquiry['company'] : '—'),
        'Service: ' . ($inquiry['service_interest'] ?? ''),
        'Budget:  ' . ($inquiry['budget_range'] ?? ''),
        'Source:  ' . ($inquiry['source_page'] ?? ''),
        '',
        'Message:',
        (string) ($inquiry['message'] ?? ''),
        '',
        'Reply directly to this email to respond to ' . ($inquiry['email'] ?? '') . '.',
    ];

    $headers = [
        'From: ' . $fromName . ' <' . $from . '>',
        'Reply-To: ' . ($inquiry['email'] ?? $to),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: PHP/' . PHP_VERSION,
    ];

    $sent = @mail($to, $subject, implode("\r\n", $lines), implode("\r\n", $headers));
    if (!$sent) {
        error_log('[skmusyoka] Inquiry notification email could not be sent for inquiry: ' . ($inquiry['email'] ?? 'unknown'));
    }
    return $sent;
}

function service_interest_options(): array
{
    return [
        'aws-cloud-migration'   => 'AWS Cloud Migration',
        'n8n-workflow-automation' => 'n8n Workflow Automation',
        'ict-consulting'        => 'ICT Consulting',
        'custom-software'       => 'Custom Software Development',
        'not-sure'              => 'Not sure yet — help me scope it',
    ];
}

function budget_options(): array
{
    return [
        'under-1000'   => 'Under $1,000',
        '1000-5000'    => '$1,000 – $5,000',
        '5000-15000'   => '$5,000 – $15,000',
        '15000-plus'   => '$15,000+',
        'retainer'     => 'Ongoing retainer / advisory',
        'not-sure'     => 'Not sure yet',
    ];
}

function json_ld_encode(array $data): string
{
    return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRETTY_PRINT);
}
