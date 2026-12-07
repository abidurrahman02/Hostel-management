<?php
/** Small helpers used by the pages. */

/** Escape text for HTML output (prevents XSS). */
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** URL relative to the application root, so the app works in any XAMPP folder. */
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
        $file = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $relative = ($file !== '' && str_starts_with($file, $root)) ? substr($file, strlen($root)) : '';
        $base = ($relative !== '' && str_ends_with($script, $relative))
            ? substr($script, 0, strlen($script) - strlen($relative))
            : '';
    }
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Read an integer from input, or null if it is missing or out of range. */
function int_input($value, ?int $min = null, ?int $max = null): ?int
{
    if ($value === null || $value === '' || !preg_match('/^-?\d+$/', (string) $value)) {
        return null;
    }
    $number = (int) $value;
    if (($min !== null && $number < $min) || ($max !== null && $number > $max)) {
        return null;
    }
    return $number;
}

function fmt_date(?string $value): string
{
    return $value ? date('d M Y, h:i A', strtotime($value)) : '—';
}

function taka(int $amount): string
{
    return '৳' . number_format($amount);
}

function pill(string $status): string
{
    return '<span class="pill pill-' . h($status) . '">' . h(str_replace('_', ' ', $status)) . '</span>';
}

function room_tags(array $room): string
{
    $tags = '<span class="tag">' . h($room['room_type']) . '</span>'
        . '<span class="tag">Floor ' . (int) $room['floor'] . '</span>';
    if ($room['has_ac']) {
        $tags .= '<span class="tag">AC</span>';
    }
    if ($room['attached_bath']) {
        $tags .= '<span class="tag">Attached bath</span>';
    }
    return $tags . '<span class="tag">' . taka((int) $room['monthly_fee']) . '/mo</span>';
}

function percent(int $part, int $whole): int
{
    return $whole > 0 ? (int) round(100 * $part / $whole) : 0;
}
