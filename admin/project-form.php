<?php
/**
 * Admin: create or edit a case study.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$adminUser = require_admin();
$adminPage = 'projects';

$pdo = null;
$dbError = '';
try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    error_log('[admin project form] ' . $e->getMessage());
    $dbError = 'The database is unavailable. Check your .env settings and try again.';
}

$id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
$isEdit = $id > 0;
$adminTitle = $isEdit ? 'Edit Case Study' : 'New Case Study';
$errors = [];

$form = [
    'title' => '',
    'slug' => '',
    'category' => 'cloud',
    'client_label' => '',
    'summary' => '',
    'problem' => '',
    'architecture' => '',
    'solution' => '',
    'result' => '',
    'metrics_input' => '',
    'tech_stack_input' => '',
    'cover_image' => '',
    'accent' => 'blue',
    'featured' => 0,
    'published' => 1,
    'sort_order' => 0,
    'published_at_input' => '',
];

$parseMetrics = static function (string $text): ?array {
    $metrics = [];
    foreach (preg_split('/\r\n|\r|\n/', trim($text)) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (!str_contains($line, '|')) {
            return null;
        }
        [$value, $label] = array_map('trim', explode('|', $line, 2));
        if ($value === '' || $label === '') {
            return null;
        }
        $metrics[] = ['value' => mb_substr($value, 0, 30), 'label' => mb_substr($label, 0, 90)];
    }
    return $metrics;
};

if ($pdo instanceof PDO && $isEdit) {
    $row = false;
    try {
        $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('[admin project form load] ' . $e->getMessage());
        $row = false;
        $dbError = 'The case study could not be loaded. Make sure database.sql has been imported.';
    }

    if ($dbError === '' && !$row) {
        flash('error', 'That case study could not be found.');
        redirect(admin_url('projects.php'));
    }

    if (is_array($row)) {
        $metricLines = [];
        foreach (decode_metrics($row['metrics'] ?? '') as $metric) {
            $metricLines[] = $metric['value'] . ' | ' . $metric['label'];
        }
        $form = [
            'title' => (string) $row['title'],
            'slug' => (string) $row['slug'],
            'category' => (string) $row['category'],
            'client_label' => (string) $row['client_label'],
            'summary' => (string) $row['summary'],
            'problem' => (string) $row['problem'],
            'architecture' => (string) $row['architecture'],
            'solution' => (string) $row['solution'],
            'result' => (string) $row['result'],
            'metrics_input' => implode("\n", $metricLines),
            'tech_stack_input' => implode(', ', decode_list($row['tech_stack'] ?? '')),
            'cover_image' => (string) $row['cover_image'],
            'accent' => (string) $row['accent'],
            'featured' => (int) $row['featured'],
            'published' => (int) $row['published'],
            'sort_order' => (int) $row['sort_order'],
            'published_at_input' => admin_datetime_to_local($row['published_at'] ?? null),
        ];
    }
}

if ($pdo instanceof PDO && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_require_post(admin_url('project-form.php' . ($isEdit ? '?id=' . $id : '')));

    $form = [
        'title' => admin_post_string('title', 200),
        'slug' => admin_post_string('slug', 180),
        'category' => admin_post_string('category', 40),
        'client_label' => admin_post_string('client_label', 160),
        'summary' => admin_post_string('summary', 500),
        'problem' => admin_post_string('problem', 12000),
        'architecture' => admin_post_string('architecture', 12000),
        'solution' => admin_post_string('solution', 12000),
        'result' => admin_post_string('result', 12000),
        'metrics_input' => admin_post_string('metrics_input', 2000),
        'tech_stack_input' => admin_post_string('tech_stack_input', 600),
        'cover_image' => admin_post_string('cover_image', 255),
        'accent' => admin_post_string('accent', 20),
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'published' => isset($_POST['published']) ? 1 : 0,
        'sort_order' => max(0, min(9999, admin_post_int('sort_order', 0))),
        'published_at_input' => admin_post_string('published_at', 30),
    ];

    if (mb_strlen($form['title']) < 5) {
        $errors['title'] = 'Please enter a descriptive title (at least 5 characters).';
    }
    if (!array_key_exists($form['category'], project_categories())) {
        $errors['category'] = 'Please choose a valid category.';
    }
    if ($form['summary'] === '' || mb_strlen($form['summary']) > 500) {
        $errors['summary'] = 'Please enter a summary of up to 500 characters.';
    }
    foreach (['problem' => 'Problem', 'architecture' => 'Architecture', 'solution' => 'Solution', 'result' => 'Result'] as $field => $label) {
        if (mb_strlen($form[$field]) < 20) {
            $errors[$field] = $label . ' must be at least 20 characters.';
        }
    }

    $metrics = $parseMetrics($form['metrics_input']);
    if ($metrics === null) {
        $errors['metrics_input'] = 'Use one metric per line in the format: value | label. Example: 42% | lower monthly hosting cost.';
    } elseif (count($metrics) > 6) {
        $errors['metrics_input'] = 'Please use at most 6 headline metrics so the results band stays readable.';
    }

    $tech = decode_list(preg_replace('/[\r\n]+/', ',', $form['tech_stack_input']) ?? '');
    if (count($tech) > 15) {
        $errors['tech_stack_input'] = 'Please list at most 15 technologies.';
    }

    if ($form['cover_image'] !== '' && preg_match('#^(https://|/|assets/)#i', $form['cover_image']) !== 1) {
        $errors['cover_image'] = 'Enter an https:// URL or a site-relative path starting with / or assets/. Leave blank to use the built-in illustration.';
    }
    if (!in_array($form['accent'], ['blue', 'emerald', 'violet', 'amber'], true)) {
        $errors['accent'] = 'Please choose a valid accent colour.';
    }

    $publishedAt = null;
    if ($form['published_at_input'] !== '') {
        $publishedAt = admin_datetime_local_to_sql($form['published_at_input']);
        if ($publishedAt === null) {
            $errors['published_at'] = 'Please enter a valid publish date and time, or leave it blank.';
        }
    }

    if ($errors === []) {
        $slugBase = slugify($form['slug'] !== '' ? $form['slug'] : $form['title']);
        $slug = admin_unique_slug($pdo, 'projects', mb_substr($slugBase, 0, 160), $isEdit ? $id : null);
        if ($publishedAt === null && $form['published'] === 1) {
            $publishedAt = date('Y-m-d H:i:s');
        }
        $metricsJson = $metrics === [] ? null : json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $techJson = $tech === [] ? null : json_encode($tech, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $params = [
            $slug, $form['title'], $form['category'], $form['client_label'], $form['summary'],
            $form['problem'], $form['architecture'], $form['solution'], $form['result'],
            $metricsJson, $techJson, $form['cover_image'], $form['accent'],
            $form['featured'], $form['published'], $form['sort_order'], $publishedAt,
        ];

        try {
            if ($isEdit) {
                $params[] = $id;
                $stmt = $pdo->prepare(
                    'UPDATE projects SET slug = ?, title = ?, category = ?, client_label = ?, summary = ?, problem = ?, architecture = ?, solution = ?, result = ?, metrics = ?, tech_stack = ?, cover_image = ?, accent = ?, featured = ?, published = ?, sort_order = ?, published_at = ? WHERE id = ?'
                );
                $stmt->execute($params);
                flash('success', 'Case study updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO projects (slug, title, category, client_label, summary, problem, architecture, solution, result, metrics, tech_stack, cover_image, accent, featured, published, sort_order, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute($params);
                flash('success', 'Case study created.');
            }
            redirect(admin_url('projects.php'));
        } catch (Throwable $e) {
            error_log('[admin project save] ' . $e->getMessage());
            $errors['form'] = 'The case study could not be saved. Please check the database and try again.';
        }
    }
}

$err = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<p class="admin-error" id="err-' . e($key) . '">' . e($errors[$key]) . '</p>' : '';
};
$invalid = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . e($key) . '"' : '';
};

require __DIR__ . '/includes/header.php';
?>

<?php if ($dbError !== ''): ?>
<div class="admin-empty admin-empty--error">
    <span class="admin-empty__icon"><?= icon('database') ?></span>
    <h2>Database unavailable</h2>
    <p><?= e($dbError) ?></p>
    <a class="admin-btn admin-btn--outline" href="<?= e(admin_url('projects.php')) ?>"><span>Back to case studies</span></a>
</div>
<?php else: ?>

<div class="admin-toolbar">
    <a class="admin-text-link" href="<?= e(admin_url('projects.php')) ?>"><?= icon('arrow-right', 'icon--flip') ?><span>Back to case studies</span></a>
    <div class="admin-toolbar__actions">
        <?php if ($isEdit && ($form['published'] ?? 0) === 1 && ($form['slug'] ?? '') !== ''): ?>
        <a class="admin-btn admin-btn--outline" href="<?= e(url('projects/' . $form['slug'])) ?>" target="_blank" rel="noopener noreferrer"><?= icon('arrow-up-right') ?><span>View on site</span></a>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($errors['form'])): ?>
<div class="admin-flash admin-flash--error" role="alert"><span><?= e($errors['form']) ?></span></div>
<?php endif; ?>

<form class="admin-form" action="<?= e(admin_url('project-form.php' . ($isEdit ? '?id=' . $id : ''))) ?>" method="post" novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>

    <section class="admin-panel" aria-labelledby="overview-heading">
        <div class="admin-panel__head admin-panel__head--stack">
            <div>
                <p class="admin-step">Section 1</p>
                <h2 id="overview-heading">Overview</h2>
            </div>
        </div>
        <div class="admin-field">
            <label for="title">Title <span class="admin-required">*</span></label>
            <input type="text" id="title" name="title" value="<?= e($form['title']) ?>" required maxlength="200" data-slug-source<?= $invalid('title') ?>>
            <?= $err('title') ?>
        </div>
        <div class="admin-field-row">
            <div class="admin-field">
                <label for="slug">URL slug</label>
                <input type="text" id="slug" name="slug" value="<?= e($form['slug']) ?>" maxlength="180" placeholder="auto-generated from title" data-slug-target<?= $invalid('slug') ?>>
                <p class="admin-hint">Public URL: <?= e(url('projects')) ?>/<span data-slug-preview><?= e($form['slug'] !== '' ? $form['slug'] : 'your-slug') ?></span></p>
                <?= $err('slug') ?>
            </div>
            <div class="admin-field">
                <label for="category">Category <span class="admin-required">*</span></label>
                <select id="category" name="category" required<?= $invalid('category') ?>>
                    <?php foreach (project_categories() as $slugValue => $label): ?>
                    <option value="<?= e($slugValue) ?>"<?= admin_selected($slugValue, (string) $form['category']) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('category') ?>
            </div>
        </div>
        <div class="admin-field">
            <label for="client_label">Client label</label>
            <input type="text" id="client_label" name="client_label" value="<?= e($form['client_label']) ?>" maxlength="160" placeholder="e.g. Logistics SME · Nairobi, Kenya">
            <p class="admin-hint">Keep client names confidential unless you have written permission to publish them.</p>
        </div>
        <div class="admin-field">
            <label for="summary">Summary <span class="admin-required">*</span></label>
            <textarea id="summary" name="summary" rows="3" required maxlength="500" data-maxlength="summary-count"<?= $invalid('summary') ?>><?= e($form['summary']) ?></textarea>
            <p class="admin-hint"><span data-count-for="summary-count">0</span>/500 characters. Used on cards and as the meta description.</p>
            <?= $err('summary') ?>
        </div>
    </section>

    <section class="admin-panel" aria-labelledby="narrative-heading">
        <div class="admin-panel__head admin-panel__head--stack">
            <div>
                <p class="admin-step">Section 2</p>
                <h2 id="narrative-heading">Case study narrative</h2>
            </div>
            <p class="admin-muted">Separate paragraphs with a blank line. Each section follows the problem → architecture → solution → result structure.</p>
        </div>
        <div class="admin-field">
            <label for="problem">Problem <span class="admin-required">*</span></label>
            <textarea id="problem" name="problem" rows="6" required<?= $invalid('problem') ?>><?= e($form['problem']) ?></textarea>
            <p class="admin-hint">What was not working? Include the business impact, not just the technical symptom.</p>
            <?= $err('problem') ?>
        </div>
        <div class="admin-field">
            <label for="architecture">Architecture <span class="admin-required">*</span></label>
            <textarea id="architecture" name="architecture" rows="6" required<?= $invalid('architecture') ?>><?= e($form['architecture']) ?></textarea>
            <p class="admin-hint">Describe the AWS services, workflow design, data flow, and security or reliability choices.</p>
            <?= $err('architecture') ?>
        </div>
        <div class="admin-field">
            <label for="solution">Solution / delivery <span class="admin-required">*</span></label>
            <textarea id="solution" name="solution" rows="6" required<?= $invalid('solution') ?>><?= e($form['solution']) ?></textarea>
            <p class="admin-hint">How was it delivered? Phases, testing, training, and handover.</p>
            <?= $err('solution') ?>
        </div>
        <div class="admin-field">
            <label for="result">Measurable result <span class="admin-required">*</span></label>
            <textarea id="result" name="result" rows="5" required<?= $invalid('result') ?>><?= e($form['result']) ?></textarea>
            <p class="admin-hint">Only publish figures you can verify. Explain what changed for the business.</p>
            <?= $err('result') ?>
        </div>
    </section>

    <section class="admin-panel" aria-labelledby="results-heading">
        <div class="admin-panel__head admin-panel__head--stack">
            <div>
                <p class="admin-step">Section 3</p>
                <h2 id="results-heading">Results &amp; technical stack</h2>
            </div>
        </div>
        <div class="admin-field">
            <label for="metrics_input">Headline metrics</label>
            <textarea id="metrics_input" name="metrics_input" rows="5" placeholder="42% | lower monthly hosting cost&#10;99.95% | target monthly uptime achieved&#10;15 min | recovery time objective"<?= $invalid('metrics_input') ?>><?= e($form['metrics_input']) ?></textarea>
            <p class="admin-hint">One per line: <code>value | label</code>. Up to 6. Leave blank if you do not have verified numbers.</p>
            <?= $err('metrics_input') ?>
        </div>
        <div class="admin-field">
            <label for="tech_stack_input">Tech stack</label>
            <input type="text" id="tech_stack_input" name="tech_stack_input" value="<?= e($form['tech_stack_input']) ?>" maxlength="600" placeholder="AWS, EC2, RDS, S3, CloudWatch, Linux"<?= $invalid('tech_stack_input') ?>>
            <p class="admin-hint">Comma-separated, up to 15 items.</p>
            <?= $err('tech_stack_input') ?>
        </div>
    </section>

    <section class="admin-panel" aria-labelledby="display-heading">
        <div class="admin-panel__head admin-panel__head--stack">
            <div>
                <p class="admin-step">Section 4</p>
                <h2 id="display-heading">Display &amp; publishing</h2>
            </div>
        </div>
        <div class="admin-field-row">
            <div class="admin-field">
                <label for="accent">Accent colour</label>
                <select id="accent" name="accent"<?= $invalid('accent') ?>>
                    <?php foreach (['blue' => 'Electric blue', 'emerald' => 'Emerald', 'violet' => 'Violet', 'amber' => 'Amber'] as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= admin_selected($value, (string) $form['accent']) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('accent') ?>
            </div>
            <div class="admin-field">
                <label for="sort_order">Sort order</label>
                <input type="number" id="sort_order" name="sort_order" value="<?= e((string) $form['sort_order']) ?>" min="0" max="9999" inputmode="numeric">
                <p class="admin-hint">Lower numbers appear first.</p>
            </div>
        </div>
        <div class="admin-field">
            <label for="cover_image">Cover image URL or path</label>
            <input type="text" id="cover_image" name="cover_image" value="<?= e($form['cover_image']) ?>" maxlength="255" placeholder="Leave blank to use the built-in SVG illustration"<?= $invalid('cover_image') ?>>
            <p class="admin-hint">Optional. Use <code>https://…</code> or a path such as <code>assets/img/my-cover.webp</code> (recommended 1200×750).</p>
            <?= $err('cover_image') ?>
        </div>
        <div class="admin-field">
            <label for="published_at">Publish date &amp; time</label>
            <input type="datetime-local" id="published_at" name="published_at" value="<?= e($form['published_at_input']) ?>"<?= $invalid('published_at') ?>>
            <p class="admin-hint">Leave blank to use the current date and time when published.</p>
            <?= $err('published_at') ?>
        </div>
        <div class="admin-checks">
            <label class="admin-check">
                <input type="checkbox" name="published" value="1"<?= admin_checked((int) $form['published'] === 1) ?>>
                <span><strong>Published</strong><small>Visible on the public website and included in the sitemap.</small></span>
            </label>
            <label class="admin-check">
                <input type="checkbox" name="featured" value="1"<?= admin_checked((int) $form['featured'] === 1) ?>>
                <span><strong>Featured</strong><small>Shown in the home page “Selected work” section.</small></span>
            </label>
        </div>
    </section>

    <div class="admin-form__actions">
        <button class="admin-btn admin-btn--primary admin-btn--lg" type="submit"><?= icon('check') ?><span><?= $isEdit ? 'Save changes' : 'Create case study' ?></span></button>
        <a class="admin-btn admin-btn--outline" href="<?= e(admin_url('projects.php')) ?>"><span>Cancel</span></a>
    </div>
</form>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
