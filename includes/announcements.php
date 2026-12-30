<?php
/**
 * Website announcements: public holidays, maintenance windows, service
 * interruptions, special events and important updates.
 *
 * Rows live in `announcements` and are shown on both the React site (/app/)
 * and the PHP site while published and between starts_at and ends_at. The
 * table is created automatically on first use (SQLSTATE 42S02) so an existing
 * database keeps working without re-importing database.sql.
 */
declare(strict_types=1);

/** @return array<int, string> */
function announcement_types(): array
{
    return ['holiday', 'maintenance', 'outage', 'event', 'update'];
}

/** @return array<int, string> */
function announcement_tones(): array
{
    return ['info', 'warning', 'critical'];
}

/** @return array<int, string> */
function announcement_displays(): array
{
    return ['banner', 'bar', 'popup'];
}

/** @return array<string, string> */
function announcement_type_labels(): array
{
    return [
        'holiday' => 'Public holiday',
        'maintenance' => 'Maintenance',
        'outage' => 'Service interruption',
        'event' => 'Special event',
        'update' => 'Important update',
    ];
}

function announcement_type_icon(string $type): string
{
    return [
        'holiday' => 'calendar',
        'maintenance' => 'clock',
        'outage' => 'zap',
        'event' => 'sparkles',
        'update' => 'shield',
    ][$type] ?? 'sparkles';
}

function announcement_now(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
}

/**
 * Format a stored DATETIME as an ISO 8601 string with the app timezone offset
 * (for example 2026-12-31T09:00:00+03:00), or null when empty.
 */
function announcement_iso(?string $sqlDate): ?string
{
    if ($sqlDate === null || trim($sqlDate) === '') {
        return null;
    }
    try {
        return (new DateTimeImmutable($sqlDate))->format('c');
    } catch (Throwable) {
        return null;
    }
}

/**
 * Convert an ISO 8601 string (or datetime-local value) into a DATETIME in the
 * application timezone. Returns null when the value cannot be parsed.
 */
function announcement_to_sql_datetime(?string $value): ?string
{
    if ($value === null) {
        return null;
    }
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    try {
        $dt = new DateTimeImmutable($value);
    } catch (Throwable) {
        return null;
    }
    return $dt->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s');
}

/**
 * Run a database callback, creating the announcements table first if it is
 * missing (existing databases that predate the feature).
 */
function announcements_with_table(PDO $pdo, callable $callback): mixed
{
    try {
        return $callback($pdo);
    } catch (PDOException $e) {
        if ((string) $e->getCode() !== '42S02') {
            throw $e;
        }
        announcements_install($pdo);
        return $callback($pdo);
    }
}

function announcements_install(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS announcements (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(120) NOT NULL,
            message VARCHAR(600) NOT NULL,
            type ENUM(\'holiday\',\'maintenance\',\'outage\',\'event\',\'update\') NOT NULL DEFAULT \'update\',
            tone ENUM(\'info\',\'warning\',\'critical\') NOT NULL DEFAULT \'info\',
            display ENUM(\'banner\',\'bar\',\'popup\') NOT NULL DEFAULT \'banner\',
            starts_at DATETIME NOT NULL,
            ends_at DATETIME NULL,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            created_by VARCHAR(190) NOT NULL DEFAULT \'\',
            updated_by VARCHAR(190) NOT NULL DEFAULT \'\',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_announcements_active (is_published, starts_at, ends_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

/**
 * Validate announcement input from the admin API.
 *
 * @param array<string, mixed> $input
 * @return array{fields: array<string, string>, values: array<string, mixed>}
 */
function announcements_validate(array $input): array
{
    $fields = [];

    $title = is_string($input['title'] ?? null) ? trim($input['title']) : '';
    if ($title === '') {
        $fields['title'] = 'Title is required.';
    } elseif (mb_strlen($title) > 120) {
        $fields['title'] = 'Keep the title to 120 characters or fewer.';
    }

    $message = is_string($input['message'] ?? null) ? trim($input['message']) : '';
    if ($message === '') {
        $fields['message'] = 'Message is required.';
    } elseif (mb_strlen($message) > 600) {
        $fields['message'] = 'Keep the message to 600 characters or fewer.';
    }

    $type = is_string($input['type'] ?? null) ? $input['type'] : '';
    if (!in_array($type, announcement_types(), true)) {
        $fields['type'] = 'Choose a type: public holiday, maintenance, service interruption, special event or update.';
    }

    $tone = is_string($input['tone'] ?? null) ? $input['tone'] : '';
    if (!in_array($tone, announcement_tones(), true)) {
        $fields['tone'] = 'Choose a style: info, warning or critical.';
    }

    $display = is_string($input['display'] ?? null) ? $input['display'] : '';
    if (!in_array($display, announcement_displays(), true)) {
        $fields['display'] = 'Choose how it is shown: banner, notification bar or popup.';
    }

    $startsRaw = is_string($input['startsAt'] ?? null) ? trim($input['startsAt']) : '';
    $startsAt = $startsRaw !== '' ? announcement_to_sql_datetime($startsRaw) : null;
    if ($startsAt === null) {
        $fields['startsAt'] = 'Enter a valid start date and time.';
    }

    $endsRaw = $input['endsAt'] ?? null;
    $endsAt = null;
    if (is_string($endsRaw) && trim($endsRaw) !== '') {
        $endsAt = announcement_to_sql_datetime($endsRaw);
        if ($endsAt === null) {
            $fields['endsAt'] = 'Enter a valid end date and time, or leave it blank.';
        } elseif ($startsAt !== null && $endsAt <= $startsAt) {
            $fields['endsAt'] = 'The end date must be after the start date.';
        }
    } elseif ($endsRaw !== null && !is_string($endsRaw)) {
        $fields['endsAt'] = 'Enter a valid end date and time, or leave it blank.';
    }

    $published = filter_var($input['isPublished'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($published === null) {
        $fields['isPublished'] = 'Published must be true or false.';
        $published = false;
    }

    return [
        'fields' => $fields,
        'values' => [
            'title' => mb_substr($title, 0, 120),
            'message' => mb_substr($message, 0, 600),
            'type' => $type,
            'tone' => $tone,
            'display' => $display,
            'starts_at' => $startsAt ?? '',
            'ends_at' => $endsAt,
            'is_published' => $published ? 1 : 0,
        ],
    ];
}

/* -------------------------------------------------------------------------
 * Queries
 * ---------------------------------------------------------------------- */

/**
 * Every announcement for the admin list, newest first.
 *
 * @return array<int, array<string, mixed>>
 */
function announcements_all(PDO $pdo): array
{
    return announcements_with_table(
        $pdo,
        static fn (PDO $p): array => $p->query('SELECT * FROM announcements ORDER BY starts_at DESC, id DESC LIMIT 200')->fetchAll()
    );
}

/**
 * Announcements that should be visible right now: published, started and not
 * yet ended. Popups come first, then banners, then notification bars.
 *
 * @return array<int, array<string, mixed>>
 */
function announcements_active(PDO $pdo): array
{
    $now = announcement_now();
    return announcements_with_table($pdo, static function (PDO $p) use ($now): array {
        $stmt = $p->prepare(
            "SELECT * FROM announcements
             WHERE is_published = 1
               AND starts_at <= ?
               AND (ends_at IS NULL OR ends_at >= ?)
             ORDER BY FIELD(display, 'popup', 'banner', 'bar'), starts_at DESC, id DESC
             LIMIT 20"
        );
        $stmt->execute([$now, $now]);
        return $stmt->fetchAll();
    });
}

/**
 * Active announcements for public pages; never throws (the public site must
 * keep working when the database is offline).
 *
 * @return array<int, array<string, mixed>>
 */
function announcements_active_safe(): array
{
    try {
        $pdo = db();
        return $pdo instanceof PDO ? announcements_active($pdo) : [];
    } catch (Throwable $e) {
        error_log('[announcements] ' . $e->getMessage());
        return [];
    }
}

/**
 * @return array<string, mixed>|null
 */
function announcement_find(PDO $pdo, int $id): ?array
{
    return announcements_with_table($pdo, static function (PDO $p) use ($id): ?array {
        $stmt = $p->prepare('SELECT * FROM announcements WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    });
}

/**
 * Derived state: draft (unpublished), scheduled (published, starts later),
 * expired (ends_at passed) or live.
 */
function announcement_status(array $row): string
{
    $now = announcement_now();
    if ((int) ($row['is_published'] ?? 0) !== 1) {
        return 'draft';
    }
    if ((string) $row['starts_at'] > $now) {
        return 'scheduled';
    }
    if ($row['ends_at'] !== null && (string) $row['ends_at'] < $now) {
        return 'expired';
    }
    return 'live';
}

/**
 * Payload sent to the public sites.
 *
 * @return array<string, mixed>
 */
function announcement_public_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'title' => (string) $row['title'],
        'message' => (string) $row['message'],
        'type' => (string) $row['type'],
        'tone' => (string) $row['tone'],
        'display' => (string) $row['display'],
        'startsAt' => announcement_iso((string) $row['starts_at']),
        'endsAt' => announcement_iso($row['ends_at'] !== null ? (string) $row['ends_at'] : null),
        'updatedAt' => announcement_iso((string) $row['updated_at']) ?? '',
    ];
}

/**
 * Payload sent to the admin editor.
 *
 * @return array<string, mixed>
 */
function announcement_admin_payload(array $row): array
{
    return announcement_public_payload($row) + [
        'isPublished' => (int) ($row['is_published'] ?? 0) === 1,
        'status' => announcement_status($row),
        'createdAt' => announcement_iso(isset($row['created_at']) ? (string) $row['created_at'] : null),
        'createdBy' => (string) ($row['created_by'] ?? ''),
        'updatedBy' => (string) ($row['updated_by'] ?? ''),
    ];
}

/**
 * localStorage key remembering that a visitor dismissed this exact version of
 * an announcement (a later edit re-shows it). Shared by the React and PHP sites.
 */
function announcement_dismiss_key(array $row): string
{
    return 'skm-ann-dismissed:' . (int) $row['id'] . ':' . (announcement_iso((string) $row['updated_at']) ?? '');
}

/**
 * @param array<string, mixed> $values Validated values from announcements_validate().
 * @return array<string, mixed>
 */
function announcement_create(PDO $pdo, array $values, string $createdBy): array
{
    $createdBy = mb_substr(trim($createdBy), 0, 190);
    $row = announcements_with_table($pdo, static function (PDO $p) use ($values, $createdBy): array {
        $stmt = $p->prepare(
            'INSERT INTO announcements (title, message, type, tone, display, starts_at, ends_at, is_published, created_by, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $values['title'],
            $values['message'],
            $values['type'],
            $values['tone'],
            $values['display'],
            $values['starts_at'],
            $values['ends_at'],
            $values['is_published'],
            $createdBy,
            $createdBy,
        ]);
        $id = (int) $p->lastInsertId();
        $fetch = $p->prepare('SELECT * FROM announcements WHERE id = ?');
        $fetch->execute([$id]);
        $fresh = $fetch->fetch();
        return $fresh === false ? [] : $fresh;
    });
    return is_array($row) ? $row : [];
}

/**
 * @param array<string, mixed> $values Validated values from announcements_validate().
 * @return array<string, mixed>|null Null when the announcement does not exist.
 */
function announcement_update(PDO $pdo, int $id, array $values, string $updatedBy): ?array
{
    $updatedBy = mb_substr(trim($updatedBy), 0, 190);
    return announcements_with_table($pdo, static function (PDO $p) use ($id, $values, $updatedBy): ?array {
        $exists = $p->prepare('SELECT id FROM announcements WHERE id = ?');
        $exists->execute([$id]);
        if ($exists->fetchColumn() === false) {
            return null;
        }
        $stmt = $p->prepare(
            'UPDATE announcements
             SET title = ?, message = ?, type = ?, tone = ?, display = ?, starts_at = ?, ends_at = ?, is_published = ?, updated_by = ?, updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            $values['title'],
            $values['message'],
            $values['type'],
            $values['tone'],
            $values['display'],
            $values['starts_at'],
            $values['ends_at'],
            $values['is_published'],
            $updatedBy,
            $id,
        ]);
        $fetch = $p->prepare('SELECT * FROM announcements WHERE id = ?');
        $fetch->execute([$id]);
        $fresh = $fetch->fetch();
        return $fresh === false ? null : $fresh;
    });
}

function announcement_delete(PDO $pdo, int $id): bool
{
    $deleted = announcements_with_table($pdo, static function (PDO $p) use ($id): bool {
        $stmt = $p->prepare('DELETE FROM announcements WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    });
    return $deleted === true;
}

/* -------------------------------------------------------------------------
 * Markup for the PHP site (React renders the same data itself)
 * ---------------------------------------------------------------------- */

/**
 * Render the banner / notification-bar announcements for the top of a page.
 * Dismissed ones are hidden before first paint by a tiny inline script.
 *
 * @param array<int, array<string, mixed>> $rows
 */
function announcements_render_bars(array $rows): string
{
    $html = '';
    foreach ($rows as $row) {
        $display = (string) $row['display'];
        if ($display !== 'banner' && $display !== 'bar') {
            continue;
        }
        $tone = in_array((string) $row['tone'], announcement_tones(), true) ? (string) $row['tone'] : 'info';
        $html .= '<div class="ann-bar ann-bar--' . e($display) . ' ann-bar--' . e($tone) . '" role="status" data-announcement-bar data-announcement-key="' . e(announcement_dismiss_key($row)) . '">'
            . '<div class="container ann-bar__inner">'
            . '<span class="ann-bar__icon" aria-hidden="true">' . icon(announcement_type_icon((string) $row['type'])) . '</span>'
            . '<p class="ann-bar__text"><strong class="ann-bar__title">' . e((string) $row['title']) . '</strong>'
            . '<span class="ann-bar__message">' . e((string) $row['message']) . '</span></p>'
            . '<button class="ann-bar__close" type="button" data-announcement-dismiss aria-label="Dismiss announcement">' . icon('close') . '</button>'
            . '</div></div>';
    }

    if ($html === '') {
        return '';
    }

    $html .= '<script>(function(){try{var n=document.querySelectorAll("[data-announcement-bar][data-announcement-key]");for(var i=0;i<n.length;i++){if(window.localStorage.getItem(n[i].getAttribute("data-announcement-key"))==="1"){n[i].hidden=true;}}}catch(e){}})();</script>';
    return $html;
}

/**
 * Render the (newest) popup announcement as a native dialog. main.js opens it
 * unless this visitor already dismissed that version.
 *
 * @param array<int, array<string, mixed>> $rows
 */
function announcements_render_popup(array $rows): string
{
    foreach ($rows as $row) {
        if ((string) $row['display'] !== 'popup') {
            continue;
        }
        $tone = in_array((string) $row['tone'], announcement_tones(), true) ? (string) $row['tone'] : 'info';
        $typeLabel = announcement_type_labels()[(string) $row['type']] ?? 'Notice';
        return '<dialog class="ann-popup ann-popup--' . e($tone) . '" id="announcement-popup" data-announcement-popup data-announcement-key="' . e(announcement_dismiss_key($row)) . '" aria-labelledby="announcement-popup-title">'
            . '<div class="ann-popup__inner">'
            . '<p class="ann-popup__eyebrow"><span class="ann-popup__badge">' . icon(announcement_type_icon((string) $row['type'])) . '<span>' . e($typeLabel) . '</span></span></p>'
            . '<h2 id="announcement-popup-title">' . e((string) $row['title']) . '</h2>'
            . '<p class="ann-popup__message">' . e((string) $row['message']) . '</p>'
            . '<div class="ann-popup__actions"><button class="btn btn--primary" type="button" data-announcement-dismiss>Got it</button></div>'
            . '</div></dialog>';
    }
    return '';
}
