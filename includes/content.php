<?php
/**
 * Content repository.
 *
 * All reads go through these functions. When the database is reachable they
 * query MySQL with prepared statements; otherwise they serve data/fallback.php
 * so the public site remains fully browsable.
 */
declare(strict_types=1);

function fallback_data(): array
{
    static $data = null;
    if ($data === null) {
        $loaded = require APP_ROOT . '/data/fallback.php';
        $data = is_array($loaded) ? $loaded : [];
    }
    return $data;
}

/* -------------------------------------------------------------------------
 * Normalisers
 * ---------------------------------------------------------------------- */

function normalize_service(array $row): array
{
    $row['id'] = (int) ($row['id'] ?? 0);
    $row['deliverables'] = decode_list($row['deliverables'] ?? '');
    $row['icon'] = (string) ($row['icon'] ?? 'sparkles');
    $row['accent'] = (string) ($row['accent'] ?? 'blue');
    $row['sort_order'] = (int) ($row['sort_order'] ?? 0);
    $row['is_active'] = (bool) ($row['is_active'] ?? true);
    return $row;
}

function normalize_project(array $row): array
{
    $row['id'] = (int) ($row['id'] ?? 0);
    $row['tech_stack'] = decode_list($row['tech_stack'] ?? '');
    $row['metrics'] = decode_metrics($row['metrics'] ?? '');
    $row['featured'] = (bool) ($row['featured'] ?? false);
    $row['published'] = (bool) ($row['published'] ?? true);
    $row['sort_order'] = (int) ($row['sort_order'] ?? 0);
    $row['accent'] = in_array($row['accent'] ?? '', ['blue', 'emerald', 'violet', 'amber'], true) ? $row['accent'] : 'blue';
    $row['cover_image'] = (string) ($row['cover_image'] ?? '');
    $row['url'] = url('projects/' . $row['slug']);
    return $row;
}

function normalize_post(array $row): array
{
    $row['id'] = (int) ($row['id'] ?? 0);
    $row['tags'] = decode_list($row['tags'] ?? '');
    $row['read_time'] = max(1, (int) ($row['read_time'] ?? 0) ?: reading_time((string) ($row['content'] ?? '')));
    $row['featured'] = (bool) ($row['featured'] ?? false);
    $row['published'] = (bool) ($row['published'] ?? true);
    $row['accent'] = in_array($row['accent'] ?? '', ['blue', 'emerald', 'violet', 'amber'], true) ? $row['accent'] : 'blue';
    $row['cover_image'] = (string) ($row['cover_image'] ?? '');
    $row['url'] = url('insights/' . $row['slug']);
    return $row;
}

function normalize_testimonial(array $row): array
{
    $row['id'] = (int) ($row['id'] ?? 0);
    $row['rating'] = max(1, min(5, (int) ($row['rating'] ?? 5)));
    $row['is_featured'] = (bool) ($row['is_featured'] ?? true);
    $row['is_active'] = (bool) ($row['is_active'] ?? true);
    return $row;
}

/* -------------------------------------------------------------------------
 * Services
 * ---------------------------------------------------------------------- */

function get_services(bool $activeOnly = true): array
{
    if (db_available()) {
        try {
            $sql = 'SELECT * FROM services' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order ASC, id ASC';
            $rows = db_or_fail()->query($sql)->fetchAll();
            return array_map('normalize_service', $rows);
        } catch (Throwable $e) {
            error_log('[content] get_services: ' . $e->getMessage());
        }
    }

    $rows = fallback_data()['services'] ?? [];
    if ($activeOnly) {
        $rows = array_filter($rows, static fn (array $r): bool => (bool) ($r['is_active'] ?? true));
    }
    return array_map('normalize_service', array_values($rows));
}

/* -------------------------------------------------------------------------
 * Projects
 * ---------------------------------------------------------------------- */

/**
 * @return array<int, array<string, mixed>>
 */
function get_projects(?string $category = null, ?int $limit = null, bool $featuredOnly = false, int $offset = 0): array
{
    $category = $category !== null && array_key_exists($category, project_categories()) ? $category : null;

    if (db_available()) {
        try {
            $pdo = db_or_fail();
            $sql = 'SELECT * FROM projects WHERE published = 1';
            $params = [];
            if ($category !== null) {
                $sql .= ' AND category = ?';
                $params[] = $category;
            }
            if ($featuredOnly) {
                $sql .= ' AND featured = 1';
            }
            $sql .= ' ORDER BY sort_order ASC, published_at DESC, id DESC';
            if ($limit !== null) {
                $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return array_map('normalize_project', $stmt->fetchAll());
        } catch (Throwable $e) {
            error_log('[content] get_projects: ' . $e->getMessage());
        }
    }

    $rows = fallback_data()['projects'] ?? [];
    $rows = array_values(array_filter($rows, static function (array $r) use ($category, $featuredOnly): bool {
        if (!($r['published'] ?? true)) {
            return false;
        }
        if ($category !== null && ($r['category'] ?? '') !== $category) {
            return false;
        }
        if ($featuredOnly && !($r['featured'] ?? false)) {
            return false;
        }
        return true;
    }));
    usort($rows, static fn (array $a, array $b): int => [$a['sort_order'] ?? 0, $b['published_at'] ?? ''] <=> [$b['sort_order'] ?? 0, $a['published_at'] ?? '']);
    if ($limit !== null) {
        $rows = array_slice($rows, max(0, $offset), max(1, $limit));
    }
    return array_map('normalize_project', $rows);
}

function count_projects(?string $category = null, bool $featuredOnly = false): int
{
    $category = $category !== null && array_key_exists($category, project_categories()) ? $category : null;

    if (db_available()) {
        try {
            $pdo = db_or_fail();
            $sql = 'SELECT COUNT(*) FROM projects WHERE published = 1';
            $params = [];
            if ($category !== null) {
                $sql .= ' AND category = ?';
                $params[] = $category;
            }
            if ($featuredOnly) {
                $sql .= ' AND featured = 1';
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('[content] count_projects: ' . $e->getMessage());
        }
    }

    return count(get_projects($category, null, $featuredOnly));
}

function get_project(string $slug): ?array
{
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    if (db_available()) {
        try {
            $stmt = db_or_fail()->prepare('SELECT * FROM projects WHERE slug = ? AND published = 1 LIMIT 1');
            $stmt->execute([$slug]);
            $row = $stmt->fetch();
            return $row ? normalize_project($row) : null;
        } catch (Throwable $e) {
            error_log('[content] get_project: ' . $e->getMessage());
        }
    }

    foreach (fallback_data()['projects'] ?? [] as $row) {
        if (($row['slug'] ?? '') === $slug && ($row['published'] ?? true)) {
            return normalize_project($row);
        }
    }
    return null;
}

/* -------------------------------------------------------------------------
 * Insights / posts
 * ---------------------------------------------------------------------- */

/**
 * @return array<int, array<string, mixed>>
 */
function get_posts(?string $category = null, ?int $limit = null, int $offset = 0, bool $featuredOnly = false, string $search = ''): array
{
    $category = $category !== null && array_key_exists($category, insight_categories()) ? $category : null;
    $search = trim($search);

    if (db_available()) {
        try {
            $pdo = db_or_fail();
            $sql = 'SELECT * FROM blog_posts WHERE published = 1';
            $params = [];
            if ($category !== null) {
                $sql .= ' AND category = ?';
                $params[] = $category;
            }
            if ($featuredOnly) {
                $sql .= ' AND featured = 1';
            }
            if ($search !== '') {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $sql .= ' AND (title LIKE ? OR excerpt LIKE ? OR content LIKE ? OR tags LIKE ?)';
                array_push($params, $like, $like, $like, $like);
            }
            $sql .= ' ORDER BY published_at DESC, id DESC';
            if ($limit !== null) {
                $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return array_map('normalize_post', $stmt->fetchAll());
        } catch (Throwable $e) {
            error_log('[content] get_posts: ' . $e->getMessage());
        }
    }

    $rows = fallback_data()['posts'] ?? [];
    $rows = array_values(array_filter($rows, static function (array $r) use ($category, $featuredOnly, $search): bool {
        if (!($r['published'] ?? true)) {
            return false;
        }
        if ($category !== null && ($r['category'] ?? '') !== $category) {
            return false;
        }
        if ($featuredOnly && !($r['featured'] ?? false)) {
            return false;
        }
        if ($search !== '') {
            $haystack = implode(' ', [$r['title'] ?? '', $r['excerpt'] ?? '', $r['tags'] ?? '', $r['content'] ?? '']);
            if (mb_stripos($haystack, $search) === false) {
                return false;
            }
        }
        return true;
    }));
    usort($rows, static fn (array $a, array $b): int => strcmp((string) ($b['published_at'] ?? ''), (string) ($a['published_at'] ?? '')));
    if ($limit !== null) {
        $rows = array_slice($rows, max(0, $offset), max(1, $limit));
    }
    return array_map('normalize_post', $rows);
}

function count_posts(?string $category = null, string $search = ''): int
{
    $category = $category !== null && array_key_exists($category, insight_categories()) ? $category : null;
    $search = trim($search);

    if (db_available()) {
        try {
            $pdo = db_or_fail();
            $sql = 'SELECT COUNT(*) FROM blog_posts WHERE published = 1';
            $params = [];
            if ($category !== null) {
                $sql .= ' AND category = ?';
                $params[] = $category;
            }
            if ($search !== '') {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $sql .= ' AND (title LIKE ? OR excerpt LIKE ? OR content LIKE ? OR tags LIKE ?)';
                array_push($params, $like, $like, $like, $like);
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('[content] count_posts: ' . $e->getMessage());
        }
    }

    // Fallback: reuse the filter logic with no limit.
    $all = get_posts($category, null, 0, false, $search);
    return count($all);
}

function get_post(string $slug): ?array
{
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    if (db_available()) {
        try {
            $stmt = db_or_fail()->prepare('SELECT * FROM blog_posts WHERE slug = ? AND published = 1 LIMIT 1');
            $stmt->execute([$slug]);
            $row = $stmt->fetch();
            return $row ? normalize_post($row) : null;
        } catch (Throwable $e) {
            error_log('[content] get_post: ' . $e->getMessage());
        }
    }

    foreach (fallback_data()['posts'] ?? [] as $row) {
        if (($row['slug'] ?? '') === $slug && ($row['published'] ?? true)) {
            return normalize_post($row);
        }
    }
    return null;
}

/**
 * Related articles: same category first, then most recent.
 *
 * @return array<int, array<string, mixed>>
 */
function get_related_posts(array $post, int $limit = 3): array
{
    $limit = max(1, $limit);
    $id = (int) ($post['id'] ?? 0);
    $category = (string) ($post['category'] ?? '');

    if (db_available()) {
        try {
            $stmt = db_or_fail()->prepare(
                'SELECT * FROM blog_posts WHERE published = 1 AND id <> ? ORDER BY (category = ?) DESC, published_at DESC, id DESC LIMIT ' . $limit
            );
            $stmt->execute([$id, $category]);
            return array_map('normalize_post', $stmt->fetchAll());
        } catch (Throwable $e) {
            error_log('[content] get_related_posts: ' . $e->getMessage());
        }
    }

    $rows = array_values(array_filter(fallback_data()['posts'] ?? [], static fn (array $r): bool => (bool) ($r['published'] ?? true) && (int) ($r['id'] ?? 0) !== $id));
    usort($rows, static function (array $a, array $b) use ($category): int {
        $aMatch = ($a['category'] ?? '') === $category ? 1 : 0;
        $bMatch = ($b['category'] ?? '') === $category ? 1 : 0;
        return [$bMatch, $b['published_at'] ?? ''] <=> [$aMatch, $a['published_at'] ?? ''];
    });
    return array_map('normalize_post', array_slice($rows, 0, $limit));
}

/* -------------------------------------------------------------------------
 * Testimonials
 * ---------------------------------------------------------------------- */

function get_testimonials(int $limit = 3): array
{
    $limit = max(1, $limit);

    if (db_available()) {
        try {
            $rows = db_or_fail()->query('SELECT * FROM testimonials WHERE is_active = 1 AND is_featured = 1 ORDER BY sort_order ASC, id ASC LIMIT ' . $limit)->fetchAll();
            return array_map('normalize_testimonial', $rows);
        } catch (Throwable $e) {
            error_log('[content] get_testimonials: ' . $e->getMessage());
        }
    }

    $rows = array_values(array_filter(fallback_data()['testimonials'] ?? [], static fn (array $r): bool => (bool) ($r['is_active'] ?? true) && (bool) ($r['is_featured'] ?? true)));
    return array_map('normalize_testimonial', array_slice($rows, 0, $limit));
}

/* -------------------------------------------------------------------------
 * FAQ (shared by the visible accordion and FAQPage structured data)
 * ---------------------------------------------------------------------- */

function get_faqs(): array
{
    return [
        [
            'question' => 'What does a cloud engineer do for an SME?',
            'answer' => 'A cloud engineer designs, migrates, and runs your infrastructure so that business applications stay secure, available, and affordable. For an SME that usually means planning an AWS migration, setting up backups and monitoring, controlling cloud spend, and automating repetitive operational work.',
        ],
        [
            'question' => 'How much does an AWS migration cost in Kenya?',
            'answer' => 'It depends on the number and size of workloads, your data, and how much needs to be re-architected. Most SMEs start with a fixed-scope discovery so they can see a written plan, a monthly AWS estimate, and a migration quote before committing. You get the estimate in writing — no surprise invoices.',
        ],
        [
            'question' => 'Can you automate workflows between tools that do not have native integrations?',
            'answer' => 'Yes. With n8n I connect apps through APIs, webhooks, databases, and file triggers, and add validation, retries, and alerts so the workflow is dependable. If a tool has an API or can send an email, we can usually automate it.',
        ],
        [
            'question' => 'Do you work with clients outside Kenya?',
            'answer' => 'Yes. I am based in Nairobi, Kenya (East Africa Time, UTC+3), and work remotely with SMEs and startups across Africa, Europe, the Middle East, and North America. Calls are scheduled to overlap with your working day.',
        ],
        [
            'question' => 'Is Samson Musyoka the cloud engineer the same person as the gospel musician or footballer?',
            'answer' => 'No. This is Samson Musyoka (SK Musyoka), a Nairobi-based cloud engineer, AWS Solutions Architect, n8n automation expert, and ICT consultant. He is a different person from the Kenyan gospel musician and footballer who share the name Samson Musyoka.',
        ],
        [
            'question' => 'How do we start working together?',
            'answer' => 'Send a message through the contact form or book a free 30-minute consultation. I reply within one business day with next steps and a short scoping questionnaire. After a discovery call you receive a written proposal with scope, timeline, and fixed or milestone-based pricing.',
        ],
    ];
}
