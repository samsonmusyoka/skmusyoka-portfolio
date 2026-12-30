<?php
/**
 * React portfolio content store (MySQL) and the shared content rules.
 *
 * The whole document lives in one row of `site_content` (id = 1) as JSON and
 * mirrors SiteContent in frontend/src/data/content.ts. Every save bumps
 * `version` using optimistic locking and appends a row to
 * `site_content_revisions` so previous versions can be restored from the admin.
 */
declare(strict_types=1);

class SiteContentConflictException extends RuntimeException
{
    public function __construct(public readonly int $currentVersion)
    {
        parent::__construct('The content was changed by someone else.');
    }
}

/** Icon names accepted by the admin and the frontend (see frontend/src/data/icons.ts). */
function site_content_icons(): array
{
    return [
        'cloud', 'workflow', 'systems', 'container', 'terminal', 'code', 'database', 'api',
        'layers', 'activity', 'branch', 'arrowRight', 'arrowUpRight', 'calendar', 'mail', 'pin',
        'sun', 'moon', 'menu', 'close', 'check', 'spark', 'clock', 'linkedin', 'github', 'x',
    ];
}

/** In-page anchors that exist in the React app shell. */
function site_content_anchors(): array
{
    return ['#home', '#about', '#services', '#case-studies', '#insights', '#contact'];
}

function site_content_default_path(): string
{
    return APP_ROOT . '/frontend/src/data/content.json';
}

/**
 * Bundled default content — used for the first seed and as documentation of the shape.
 */
function site_content_default(): array
{
    static $default = null;
    if (is_array($default)) {
        return $default;
    }

    $path = site_content_default_path();
    $raw = is_readable($path) ? file_get_contents($path) : false;
    if ($raw === false) {
        throw new RuntimeException('Default content file is missing: ' . $path);
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Default content file is not valid JSON: ' . $path);
    }

    return $default = $decoded;
}

/* -------------------------------------------------------------------------
 * Validation — mirrors frontend/src/data/validate.ts message for message
 * ---------------------------------------------------------------------- */

/**
 * Validate a content document. Returns human-readable issues; an empty list
 * means the document is safe to store and render.
 *
 * @return array<int, string>
 */
function site_content_validate(mixed $value): array
{
    $issues = [];
    $add = static function (string $message) use (&$issues): void {
        $issues[] = $message;
    };

    $isObj = static fn (mixed $v): bool => is_array($v) && ($v === [] || !array_is_list($v));
    $isText = static fn (mixed $v): bool => is_string($v);
    $isFilled = static fn (mixed $v): bool => is_string($v) && trim($v) !== '';
    $isFilledList = static function (mixed $v) use ($isFilled): bool {
        if (!is_array($v) || $v === [] || !array_is_list($v)) {
            return false;
        }
        foreach ($v as $item) {
            if (!$isFilled($item)) {
                return false;
            }
        }
        return true;
    };

    if (!$isObj($value)) {
        return ['Content must be a JSON object.'];
    }

    // SEO
    $seo = $value['seo'] ?? null;
    if (!$isObj($seo)) {
        $add('SEO settings are missing.');
    } else {
        if (!$isFilled($seo['title'] ?? null)) {
            $add('SEO title is required.');
        } elseif (mb_strlen((string) $seo['title']) > 90) {
            $add('SEO title should be 90 characters or fewer.');
        }
        if (!$isFilled($seo['description'] ?? null)) {
            $add('SEO description is required.');
        } elseif (mb_strlen((string) $seo['description']) > 320) {
            $add('SEO description should be 320 characters or fewer.');
        }
    }

    // Brand
    $brand = $value['brand'] ?? null;
    if (!$isObj($brand)) {
        $add('Brand details are missing.');
    } else {
        $requiredBrand = [
            'name' => 'Brand name',
            'shortName' => 'Short name',
            'subBrand' => 'Sub-brand line',
            'role' => 'Role headline',
            'base' => 'Location line',
            'status' => 'Availability status',
            'promise' => 'Hero introduction',
            'email' => 'Contact email',
            'location' => 'Location',
            'responseTime' => 'Response time',
        ];
        foreach ($requiredBrand as $key => $label) {
            if (!$isFilled($brand[$key] ?? null)) {
                $add($label . ' is required.');
            }
        }
        $email = $brand['email'] ?? null;
        if ($isFilled($email) && preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', trim((string) $email)) !== 1) {
            $add('Contact email must look like name@example.com.');
        }
        $bookingUrl = $brand['bookingUrl'] ?? null;
        if (!$isText($bookingUrl)) {
            $add('Booking URL must be text (leave it blank to use the email fallback).');
        } elseif (trim((string) $bookingUrl) !== '' && preg_match('#^(https?://|mailto:)#i', trim((string) $bookingUrl)) !== 1) {
            $add('Booking URL must start with https:// or mailto:.');
        }
        $socials = $brand['socials'] ?? null;
        if (!$isObj($socials)) {
            $add('Social links are missing.');
        } else {
            foreach (['linkedin' => 'LinkedIn URL', 'github' => 'GitHub URL', 'x' => 'X (Twitter) URL'] as $key => $label) {
                $url = $socials[$key] ?? null;
                if (!$isText($url)) {
                    $add($label . ' must be text (leave it blank to hide it).');
                } elseif (trim((string) $url) !== '' && preg_match('#^(https?://|mailto:)#i', trim((string) $url)) !== 1) {
                    $add($label . ' must start with https://.');
                }
            }
        }
    }

    // Navigation
    $navItems = $value['navItems'] ?? null;
    if (!is_array($navItems) || $navItems === [] || !array_is_list($navItems)) {
        $add('Add at least one navigation link.');
    } else {
        if (count($navItems) > 6) {
            $add('Keep the navigation to 6 links or fewer so it fits the header.');
        }
        $seen = [];
        foreach ($navItems as $index => $item) {
            $where = 'Navigation link ' . ($index + 1);
            if (!$isObj($item)) {
                $add($where . ' is malformed.');
                continue;
            }
            if (!$isFilled($item['label'] ?? null)) {
                $add($where . ': label is required.');
            }
            $href = $item['href'] ?? null;
            if (!is_string($href) || !in_array($href, site_content_anchors(), true)) {
                $add($where . ': link must be one of ' . implode(', ', site_content_anchors()) . '.');
            } elseif (isset($seen[$href])) {
                $add($where . ': ' . $href . ' is already used by another link.');
            } else {
                $seen[$href] = true;
            }
        }
    }

    // Hero tech pills
    $techPills = $value['techPills'] ?? null;
    if (!is_array($techPills) || !array_is_list($techPills)) {
        $add('Hero tech pills are missing.');
    } else {
        if (count($techPills) !== 6) {
            $add('Hero tech pills must be exactly 6 — the 3D scene orbits six nodes.');
        }
        $seen = [];
        foreach ($techPills as $index => $pill) {
            if (!$isFilled($pill)) {
                $add('Hero tech pill ' . ($index + 1) . ' is empty.');
            } elseif (mb_strlen((string) $pill) > 18) {
                $add('Hero tech pill “' . $pill . '” is too long (18 characters max).');
            } elseif (isset($seen[(string) $pill])) {
                $add('Hero tech pill “' . $pill . '” is duplicated.');
            } else {
                $seen[(string) $pill] = true;
            }
        }
    }

    $checkSlugId = static function (array $item, string $where, array &$seen) use ($add, $isFilled): void {
        $id = $item['id'] ?? null;
        if (!$isFilled($id) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $id) !== 1) {
            $add($where . ': id must be lowercase words joined by hyphens (e.g. my-item).');
        } elseif (isset($seen[(string) $id])) {
            $add($where . ': id “' . $id . '” is used twice.');
        } else {
            $seen[(string) $id] = true;
        }
    };

    // Services
    $services = $value['services'] ?? null;
    if (!is_array($services) || $services === [] || !array_is_list($services)) {
        $add('Add at least one service card.');
    } else {
        if (count($services) > 6) {
            $add('Keep services to 6 cards or fewer.');
        }
        $ids = [];
        foreach ($services as $index => $service) {
            $where = 'Service ' . ($index + 1);
            if (!$isObj($service)) {
                $add($where . ' is malformed.');
                continue;
            }
            $checkSlugId($service, $where, $ids);
            if (!$isFilled($service['title'] ?? null)) {
                $add($where . ': title is required.');
            }
            $icon = $service['icon'] ?? null;
            if (!is_string($icon) || !in_array($icon, site_content_icons(), true)) {
                $add($where . ': choose an icon from the list.');
            }
            if (!$isFilled($service['description'] ?? null)) {
                $add($where . ': description is required.');
            }
            $outcomes = $service['outcomes'] ?? null;
            if (!$isFilledList($outcomes)) {
                $add($where . ': add at least one outcome and remove any empty ones.');
            } elseif (count($outcomes) > 6) {
                $add($where . ': keep outcomes to 6 or fewer.');
            }
        }
    }

    // Process steps
    $steps = $value['processSteps'] ?? null;
    if (!is_array($steps) || $steps === [] || !array_is_list($steps)) {
        $add('Add at least one process step.');
    } else {
        if (count($steps) > 6) {
            $add('Keep the process to 6 steps or fewer.');
        }
        $numbers = [];
        foreach ($steps as $index => $step) {
            $where = 'Process step ' . ($index + 1);
            if (!$isObj($step)) {
                $add($where . ' is malformed.');
                continue;
            }
            $number = $step['number'] ?? null;
            if (!$isFilled($number)) {
                $add($where . ': step number is required (e.g. 01).');
            } elseif (mb_strlen((string) $number) > 4) {
                $add($where . ': keep the step number short (4 characters max).');
            } elseif (isset($numbers[(string) $number])) {
                $add($where . ': step number “' . $number . '” is used twice.');
            } else {
                $numbers[(string) $number] = true;
            }
            if (!$isFilled($step['title'] ?? null)) {
                $add($where . ': title is required.');
            }
            if (!$isFilled($step['description'] ?? null)) {
                $add($where . ': description is required.');
            }
        }
    }

    // Case studies
    $caseStudies = $value['caseStudies'] ?? null;
    if (!is_array($caseStudies) || $caseStudies === [] || !array_is_list($caseStudies)) {
        $add('Add at least one case study.');
    } else {
        if (count($caseStudies) > 6) {
            $add('Keep case studies to 6 cards or fewer.');
        }
        $ids = [];
        foreach ($caseStudies as $index => $study) {
            $where = 'Case study ' . ($index + 1);
            if (!$isObj($study)) {
                $add($where . ' is malformed.');
                continue;
            }
            $checkSlugId($study, $where, $ids);
            $metric = $study['metricValue'] ?? null;
            if (!(is_int($metric) || is_float($metric)) || !is_finite((float) $metric) || $metric < 0) {
                $add($where . ': metric number must be 0 or more.');
            }
            if (!is_string($study['metricSuffix'] ?? null)) {
                $add($where . ': metric suffix must be text (it may be blank).');
            }
            if (!$isFilled($study['metricLabel'] ?? null)) {
                $add($where . ': metric label is required.');
            }
            if (!$isFilled($study['headline'] ?? null)) {
                $add($where . ': headline is required.');
            }
            if (!$isFilled($study['client'] ?? null)) {
                $add($where . ': client line is required.');
            }
            if (!$isFilled($study['summary'] ?? null)) {
                $add($where . ': summary is required.');
            }
            if (!$isFilled($study['problem'] ?? null)) {
                $add($where . ': the problem is required.');
            }
            if (!$isFilledList($study['stack'] ?? null)) {
                $add($where . ': add at least one stack tag and remove any empty ones.');
            }
            if (!$isFilledList($study['architecture'] ?? null)) {
                $add($where . ': add at least one architecture point and remove any empty ones.');
            }
            if (!$isFilledList($study['result'] ?? null)) {
                $add($where . ': add at least one result point and remove any empty ones.');
            }
        }
    }

    // Tech stack marquee
    $techStack = $value['techStack'] ?? null;
    if (!is_array($techStack) || $techStack === [] || !array_is_list($techStack)) {
        $add('Add at least one tech stack item to the marquee.');
    } else {
        if (count($techStack) > 24) {
            $add('Keep the marquee to 24 items or fewer.');
        }
        $names = [];
        foreach ($techStack as $index => $tech) {
            $where = 'Tech stack item ' . ($index + 1);
            if (!$isObj($tech)) {
                $add($where . ' is malformed.');
                continue;
            }
            $name = $tech['name'] ?? null;
            if (!$isFilled($name)) {
                $add($where . ': name is required.');
            } else {
                $key = mb_strtolower(trim((string) $name));
                if (isset($names[$key])) {
                    $add($where . ': name “' . $name . '” is used twice.');
                } else {
                    $names[$key] = true;
                }
            }
            $icon = $tech['icon'] ?? null;
            if (!is_string($icon) || !in_array($icon, site_content_icons(), true)) {
                $add($where . ': choose an icon from the list.');
            }
        }
    }

    // Insights
    $insights = $value['insights'] ?? null;
    if (!is_array($insights) || $insights === [] || !array_is_list($insights)) {
        $add('Add at least one insight article.');
    } else {
        if (count($insights) > 6) {
            $add('Keep insights to 6 cards or fewer.');
        }
        $ids = [];
        foreach ($insights as $index => $article) {
            $where = 'Insight ' . ($index + 1);
            if (!$isObj($article)) {
                $add($where . ' is malformed.');
                continue;
            }
            $checkSlugId($article, $where, $ids);
            if (!$isFilled($article['title'] ?? null)) {
                $add($where . ': title is required.');
            }
            if (!$isFilled($article['category'] ?? null)) {
                $add($where . ': category is required.');
            }
            if (!$isFilled($article['date'] ?? null)) {
                $add($where . ': display date is required (e.g. Nov 18, 2026).');
            }
            $dateTime = $article['dateTime'] ?? null;
            if (!is_string($dateTime) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTime) !== 1) {
                $add($where . ': machine date must be in YYYY-MM-DD format.');
            }
            if (!$isFilled($article['readTime'] ?? null)) {
                $add($where . ': read time is required.');
            }
            if (!$isFilled($article['excerpt'] ?? null)) {
                $add($where . ': excerpt is required.');
            }
            if (!$isFilledList($article['body'] ?? null)) {
                $add($where . ': add at least one paragraph and remove any empty ones.');
            }
        }
    }

    // Contact project types
    $projectTypes = $value['projectTypes'] ?? null;
    if (!is_array($projectTypes) || $projectTypes === [] || !array_is_list($projectTypes)) {
        $add('Add at least one project type to the contact form.');
    } else {
        if (count($projectTypes) > 10) {
            $add('Keep project types to 10 options or fewer.');
        }
        $seen = [];
        foreach ($projectTypes as $index => $type) {
            if (!$isFilled($type)) {
                $add('Project type ' . ($index + 1) . ' is empty.');
            } else {
                $key = mb_strtolower(trim((string) $type));
                if (isset($seen[$key])) {
                    $add('Project type “' . $type . '” is listed twice.');
                } else {
                    $seen[$key] = true;
                }
            }
        }
    }

    // Page copy
    $copyFields = [
        'header' => ['cta' => 'text'],
        'hero' => [
            'ctaPrimary' => 'text', 'ctaSecondary' => 'text', 'scrollCue' => 'text',
            'sceneHint' => 'text', 'stackLabel' => 'text', 'stackStatus' => 'text',
        ],
        'services' => ['eyebrow' => 'text', 'title' => 'text', 'lead' => 'paragraph', 'aside' => 'paragraph'],
        'about' => [
            'eyebrow' => 'text', 'title' => 'text', 'lead' => 'paragraph',
            'noteStrong' => 'text', 'noteParagraphs' => 'list',
        ],
        'process' => [
            'eyebrow' => 'text', 'title' => 'text', 'lead' => 'paragraph',
            'aside' => 'paragraph', 'stepPrefix' => 'text',
        ],
        'caseStudies' => [
            'eyebrow' => 'text', 'title' => 'text', 'lead' => 'paragraph', 'aside' => 'paragraph',
            'cardLink' => 'text', 'dialogTag' => 'text', 'problemHeading' => 'text',
            'architectureHeading' => 'text', 'resultHeading' => 'text', 'stackHeading' => 'text',
            'dialogCta' => 'text',
        ],
        'marquee' => ['title' => 'text', 'hint' => 'text'],
        'insights' => [
            'eyebrow' => 'text', 'title' => 'text', 'lead' => 'paragraph', 'aside' => 'paragraph',
            'cardLink' => 'text', 'practiceHeading' => 'text', 'practiceBody' => 'paragraph',
            'practiceCta' => 'text',
        ],
        'contact' => [
            'eyebrow' => 'text', 'title' => 'text', 'lead' => 'paragraph', 'aside' => 'paragraph',
            'formTitle' => 'text', 'formIntro' => 'paragraph', 'nameLabel' => 'text',
            'emailLabel' => 'text', 'companyLabel' => 'text', 'companyOptional' => 'text',
            'projectTypeLabel' => 'text', 'projectTypePlaceholder' => 'text', 'messageLabel' => 'text',
            'namePlaceholder' => 'text', 'emailPlaceholder' => 'text', 'companyPlaceholder' => 'text',
            'messagePlaceholder' => 'text', 'submitLabel' => 'text', 'formNote' => 'paragraph',
            'panelTitle' => 'text', 'panelIntro' => 'paragraph', 'consultationLabel' => 'text',
            'consultationValue' => 'text', 'emailItemLabel' => 'text', 'emailItemHint' => 'text',
            'locationItemLabel' => 'text', 'locationItemHint' => 'text', 'panelFoot' => 'text',
        ],
        'footer' => ['blurb' => 'paragraph', 'exploreHeading' => 'text', 'elsewhereHeading' => 'text', 'rights' => 'text'],
    ];
    $optionalCopy = ['hero.scrollCue' => true, 'hero.sceneHint' => true, 'hero.stackStatus' => true, 'marquee.hint' => true];

    $copy = $value['copy'] ?? null;
    if (!$isObj($copy)) {
        $add('The page copy section is missing.');
    } else {
        foreach ($copyFields as $section => $fields) {
            $sectionValue = $copy[$section] ?? null;
            if (!$isObj($sectionValue)) {
                $add('Page copy › ' . $section . ': section is missing.');
                continue;
            }
            foreach ($fields as $field => $kind) {
                $fieldValue = $sectionValue[$field] ?? null;
                $label = 'Page copy › ' . $section . ' › ' . strtolower((string) preg_replace('/([A-Z])/', ' $1', $field));
                if ($kind === 'list') {
                    if (!$isFilledList($fieldValue)) {
                        $add($label . ': add at least one entry and remove any empty ones.');
                    }
                    continue;
                }
                $optional = isset($optionalCopy[$section . '.' . $field]);
                if (!is_string($fieldValue)) {
                    $add($label . ' must be text.');
                } elseif (!$optional && trim($fieldValue) === '') {
                    $add($label . ' is required.');
                }
            }
        }
    }

    return $issues;
}

/* -------------------------------------------------------------------------
 * Storage
 * ---------------------------------------------------------------------- */

function site_content_install(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS site_content (
            id TINYINT UNSIGNED NOT NULL,
            version INT UNSIGNED NOT NULL DEFAULT 1,
            content LONGTEXT NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            updated_by VARCHAR(190) NOT NULL DEFAULT \'\',
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS site_content_revisions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            version INT UNSIGNED NOT NULL,
            content LONGTEXT NOT NULL,
            note VARCHAR(255) NOT NULL DEFAULT \'\',
            saved_by VARCHAR(190) NOT NULL DEFAULT \'\',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_revisions_version (version)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

function site_content_encode(array $content): string
{
    $json = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('The content could not be encoded as JSON.');
    }
    return $json;
}

/**
 * Read the single content row, creating the tables and seeding from the bundled
 * default on the very first request.
 *
 * @return array{version: int, content: array, updatedAt: string, updatedBy: string}
 */
function site_content_load(PDO $pdo): array
{
    $row = site_content_fetch_row($pdo);

    if ($row === null) {
        $default = site_content_default();
        $json = site_content_encode($default);
        $insert = $pdo->prepare('INSERT IGNORE INTO site_content (id, version, content, updated_by) VALUES (1, 1, ?, ?)');
        $insert->execute([$json, 'seed']);
        if ($insert->rowCount() > 0) {
            $revision = $pdo->prepare('INSERT INTO site_content_revisions (version, content, note, saved_by) VALUES (1, ?, ?, ?)');
            $revision->execute([$json, 'Initial content', 'seed']);
        }
        $row = site_content_fetch_row($pdo);
        if ($row === null) {
            throw new RuntimeException('The site content row could not be created.');
        }
    }

    $content = json_decode((string) $row['content'], true);
    if (!is_array($content)) {
        throw new RuntimeException('The stored site content is not valid JSON.');
    }

    return [
        'version' => (int) $row['version'],
        'content' => $content,
        'updatedAt' => (string) $row['updated_at'],
        'updatedBy' => (string) $row['updated_by'],
    ];
}

/**
 * @return array{version: int, content: string, updated_at: string, updated_by: string}|null
 */
function site_content_fetch_row(PDO $pdo): ?array
{
    try {
        $stmt = $pdo->query('SELECT version, content, updated_at, updated_by FROM site_content WHERE id = 1');
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    } catch (PDOException $e) {
        // 42S02 = base table not found: first run before database.sql was imported.
        if ((string) $e->getCode() === '42S02') {
            site_content_install($pdo);
            return null;
        }
        throw $e;
    }
}

/**
 * Save a validated document. Throws SiteContentConflictException when the
 * stored version is newer than the one the editor started from.
 *
 * @return array{version: int, content: array, updatedAt: string, updatedBy: string}
 */
function site_content_save(PDO $pdo, array $content, int $expectedVersion, string $savedBy, string $note): array
{
    $json = site_content_encode($content);
    $savedBy = mb_substr(trim($savedBy), 0, 190);
    $note = mb_substr(trim($note), 0, 255);

    $pdo->beginTransaction();
    try {
        $lock = $pdo->query('SELECT version FROM site_content WHERE id = 1 FOR UPDATE');
        $current = $lock->fetchColumn();
        $currentVersion = $current === false ? 0 : (int) $current;

        if ($currentVersion !== $expectedVersion) {
            $pdo->rollBack();
            throw new SiteContentConflictException($currentVersion);
        }

        $newVersion = $expectedVersion + 1;

        if ($currentVersion === 0) {
            $insert = $pdo->prepare('INSERT INTO site_content (id, version, content, updated_by) VALUES (1, ?, ?, ?)');
            $insert->execute([$newVersion, $json, $savedBy]);
        } else {
            $update = $pdo->prepare('UPDATE site_content SET content = ?, version = ?, updated_at = NOW(), updated_by = ? WHERE id = 1 AND version = ?');
            $update->execute([$json, $newVersion, $savedBy, $expectedVersion]);
            if ($update->rowCount() !== 1) {
                $pdo->rollBack();
                throw new SiteContentConflictException($currentVersion);
            }
        }

        $revision = $pdo->prepare('INSERT INTO site_content_revisions (version, content, note, saved_by) VALUES (?, ?, ?, ?)');
        $revision->execute([$newVersion, $json, $note !== '' ? $note : 'Update site content', $savedBy]);

        $pdo->commit();
    } catch (SiteContentConflictException $e) {
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $row = site_content_fetch_row($pdo);
    return [
        'version' => $newVersion,
        'content' => $content,
        'updatedAt' => (string) ($row['updated_at'] ?? gmdate('Y-m-d H:i:s')),
        'updatedBy' => $savedBy,
    ];
}

/**
 * Most recent saved versions, newest first.
 *
 * @return array<int, array{version: int, note: string, savedBy: string, createdAt: string}>
 */
function site_content_revisions(PDO $pdo, int $limit = 20): array
{
    $limit = max(1, min(50, $limit));
    try {
        $stmt = $pdo->query('SELECT version, note, saved_by, created_at FROM site_content_revisions ORDER BY id DESC LIMIT ' . $limit);
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '42S02') {
            site_content_install($pdo);
            return [];
        }
        throw $e;
    }

    $revisions = [];
    foreach ($stmt->fetchAll() as $row) {
        $revisions[] = [
            'version' => (int) $row['version'],
            'note' => (string) $row['note'],
            'savedBy' => (string) $row['saved_by'],
            'createdAt' => (string) $row['created_at'],
        ];
    }
    return $revisions;
}

/**
 * One stored revision with its decoded content, or null when it does not exist.
 *
 * @return array{version: int, content: array, note: string, savedBy: string, createdAt: string}|null
 */
function site_content_find_revision(PDO $pdo, int $version): ?array
{
    try {
        $stmt = $pdo->prepare('SELECT version, content, note, saved_by, created_at FROM site_content_revisions WHERE version = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$version]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '42S02') {
            return null;
        }
        throw $e;
    }

    if ($row === false) {
        return null;
    }
    $content = json_decode((string) $row['content'], true);
    if (!is_array($content)) {
        return null;
    }

    return [
        'version' => (int) $row['version'],
        'content' => $content,
        'note' => (string) $row['note'],
        'savedBy' => (string) $row['saved_by'],
        'createdAt' => (string) $row['created_at'],
    ];
}
