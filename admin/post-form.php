<?php
/**
 * Admin: create or edit an insight (blog article).
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$adminUser = require_admin();
$adminPage = 'posts';

$pdo = null;
$dbError = '';
try {
    $pdo = db_or_fail();
} catch (Throwable $e) {
    error_log('[admin post form] ' . $e->getMessage());
    $dbError = 'The database is unavailable. Check your .env settings and try again.';
}

$id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
$isEdit = $id > 0;
$adminTitle = $isEdit ? 'Edit Insight' : 'New Insight';
$errors = [];

$form = [
    'title' => '',
    'slug' => '',
    'category' => 'cloud',
    'tags_input' => '',
    'excerpt' => '',
    'content' => '',
    'cover_image' => '',
    'accent' => 'blue',
    'featured' => 0,
    'published' => 1,
    'published_at_input' => '',
];

if ($pdo instanceof PDO && $isEdit) {
    $row = false;
    try {
        $stmt = $pdo->prepare('SELECT * FROM blog_posts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('[admin post form load] ' . $e->getMessage());
        $dbError = 'The article could not be loaded. Make sure database.sql has been imported.';
    }

    if ($dbError === '' && !$row) {
        flash('error', 'That article could not be found.');
        redirect(admin_url('posts.php'));
    }

    if (is_array($row)) {
        $form = [
            'title' => (string) $row['title'],
            'slug' => (string) $row['slug'],
            'category' => (string) $row['category'],
            'tags_input' => (string) $row['tags'],
            'excerpt' => (string) $row['excerpt'],
            'content' => (string) $row['content'],
            'cover_image' => (string) $row['cover_image'],
            'accent' => (string) $row['accent'],
            'featured' => (int) $row['featured'],
            'published' => (int) $row['published'],
            'published_at_input' => admin_datetime_to_local($row['published_at'] ?? null),
        ];
    }
}

if ($pdo instanceof PDO && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_require_post(admin_url('post-form.php' . ($isEdit ? '?id=' . $id : '')));

    $form = [
        'title' => admin_post_string('title', 220),
        'slug' => admin_post_string('slug', 180),
        'category' => admin_post_string('category', 40),
        'tags_input' => admin_post_string('tags_input', 255),
        'excerpt' => admin_post_string('excerpt', 500),
        'content' => admin_post_string('content', 60000),
        'cover_image' => admin_post_string('cover_image', 255),
        'accent' => admin_post_string('accent', 20),
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'published' => isset($_POST['published']) ? 1 : 0,
        'published_at_input' => admin_post_string('published_at', 30),
    ];

    if (mb_strlen($form['title']) < 5) {
        $errors['title'] = 'Please enter a descriptive title (at least 5 characters).';
    }
    if (!array_key_exists($form['category'], insight_categories())) {
        $errors['category'] = 'Please choose a valid category.';
    }
    $tags = decode_list(preg_replace('/[\r\n]+/', ',', $form['tags_input']) ?? '');
    if (count($tags) > 10) {
        $errors['tags_input'] = 'Please use at most 10 tags.';
    }
    if (mb_strlen($form['excerpt']) < 20 || mb_strlen($form['excerpt']) > 500) {
        $errors['excerpt'] = 'Please write an excerpt of 20 to 500 characters.';
    }
    if (mb_strlen($form['content']) < 50) {
        $errors['content'] = 'Please write at least 50 characters of Markdown content.';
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
        $slug = admin_unique_slug($pdo, 'blog_posts', mb_substr($slugBase, 0, 160), $isEdit ? $id : null);
        if ($publishedAt === null && $form['published'] === 1) {
            $publishedAt = date('Y-m-d H:i:s');
        }
        $tagsString = implode(', ', $tags);
        $readTime = reading_time($form['content']);

        $params = [
            $slug, $form['title'], $form['category'], $tagsString, $form['excerpt'], $form['content'],
            $form['cover_image'], $form['accent'], $form['featured'], $form['published'], $readTime, $publishedAt,
        ];

        try {
            if ($isEdit) {
                $params[] = $id;
                $stmt = $pdo->prepare(
                    'UPDATE blog_posts SET slug = ?, title = ?, category = ?, tags = ?, excerpt = ?, content = ?, cover_image = ?, accent = ?, featured = ?, published = ?, read_time = ?, published_at = ? WHERE id = ?'
                );
                $stmt->execute($params);
                flash('success', 'Insight updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO blog_posts (slug, title, category, tags, excerpt, content, cover_image, accent, featured, published, read_time, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute($params);
                flash('success', 'Insight created.');
            }
            redirect(admin_url('posts.php'));
        } catch (Throwable $e) {
            error_log('[admin post save] ' . $e->getMessage());
            $errors['form'] = 'The article could not be saved. Please check the database and try again.';
        }
    }
}

$err = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<p class="admin-error" id="err-' . e($key) . '">' . e($errors[$key]) . '</p>' : '';
};
$invalid = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . e($key) . '"' : '';
};
$contentValue = (string) $form['content'];

require __DIR__ . '/includes/header.php';
?>

<?php if ($dbError !== ''): ?>
<div class="admin-empty admin-empty--error">
    <span class="admin-empty__icon"><?= icon('database') ?></span>
    <h2>Database unavailable</h2>
    <p><?= e($dbError) ?></p>
    <a class="admin-btn admin-btn--outline" href="<?= e(admin_url('posts.php')) ?>"><span>Back to insights</span></a>
</div>
<?php else: ?>

<div class="admin-toolbar">
    <a class="admin-text-link" href="<?= e(admin_url('posts.php')) ?>"><?= icon('arrow-right', 'icon--flip') ?><span>Back to insights</span></a>
    <div class="admin-toolbar__actions">
        <?php if ($isEdit && ($form['published'] ?? 0) === 1 && ($form['slug'] ?? '') !== ''): ?>
        <a class="admin-btn admin-btn--outline" href="<?= e(url('insights/' . $form['slug'])) ?>" target="_blank" rel="noopener noreferrer"><?= icon('arrow-up-right') ?><span>View on site</span></a>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($errors['form'])): ?>
<div class="admin-flash admin-flash--error" role="alert"><span><?= e($errors['form']) ?></span></div>
<?php endif; ?>

<form class="admin-form" action="<?= e(admin_url('post-form.php' . ($isEdit ? '?id=' . $id : ''))) ?>" method="post" novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>

    <section class="admin-panel" aria-labelledby="post-overview-heading">
        <div class="admin-panel__head admin-panel__head--stack">
            <div>
                <p class="admin-step">Section 1</p>
                <h2 id="post-overview-heading">Article overview</h2>
            </div>
        </div>
        <div class="admin-field">
            <label for="title">Title <span class="admin-required">*</span></label>
            <input type="text" id="title" name="title" value="<?= e($form['title']) ?>" required maxlength="220" data-slug-source<?= $invalid('title') ?>>
            <?= $err('title') ?>
        </div>
        <div class="admin-field-row">
            <div class="admin-field">
                <label for="slug">URL slug</label>
                <input type="text" id="slug" name="slug" value="<?= e($form['slug']) ?>" maxlength="180" placeholder="auto-generated from title" data-slug-target<?= $invalid('slug') ?>>
                <p class="admin-hint">Public URL: <?= e(url('insights')) ?>/<span data-slug-preview><?= e($form['slug'] !== '' ? $form['slug'] : 'your-slug') ?></span></p>
                <?= $err('slug') ?>
            </div>
            <div class="admin-field">
                <label for="category">Category <span class="admin-required">*</span></label>
                <select id="category" name="category" required<?= $invalid('category') ?>>
                    <?php foreach (insight_categories() as $slugValue => $label): ?>
                    <option value="<?= e($slugValue) ?>"<?= admin_selected($slugValue, (string) $form['category']) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('category') ?>
            </div>
        </div>
        <div class="admin-field">
            <label for="tags_input">Tags</label>
            <input type="text" id="tags_input" name="tags_input" value="<?= e($form['tags_input']) ?>" maxlength="255" placeholder="AWS, Cloud Migration, Kenya, SMEs"<?= $invalid('tags_input') ?>>
            <p class="admin-hint">Comma-separated, up to 10 tags. Used for article meta keywords and topic chips.</p>
            <?= $err('tags_input') ?>
        </div>
        <div class="admin-field">
            <label for="excerpt">Excerpt <span class="admin-required">*</span></label>
            <textarea id="excerpt" name="excerpt" rows="3" required maxlength="500" data-maxlength="excerpt-count"<?= $invalid('excerpt') ?>><?= e($form['excerpt']) ?></textarea>
            <p class="admin-hint"><span data-count-for="excerpt-count">0</span>/500 characters. Shown on cards, in search results, and as the meta description.</p>
            <?= $err('excerpt') ?>
        </div>
    </section>

    <section class="admin-panel" aria-labelledby="post-content-heading">
        <div class="admin-panel__head admin-panel__head--stack">
            <div>
                <p class="admin-step">Section 2</p>
                <h2 id="post-content-heading">Article content</h2>
            </div>
            <p class="admin-muted">Markdown is rendered safely: raw HTML is escaped and links are restricted to http(s), mailto, tel, and site-relative URLs.</p>
        </div>
        <div class="admin-field">
            <label for="content">Markdown content <span class="admin-required">*</span></label>
            <textarea id="content" name="content" rows="24" class="admin-code" required data-readtime-source<?= $invalid('content') ?>><?= e($contentValue) ?></textarea>
            <div class="admin-editor-meta">
                <p class="admin-hint">Supports <code>## headings</code>, <code>**bold**</code>, <code>*italic*</code>, lists, blockquotes, links, pipe tables, and fenced code blocks (```php, ```bash, ```sql, ```json…).</p>
                <p class="admin-hint"><strong>Estimated read time:</strong> <span data-readtime-preview>—</span></p>
            </div>
            <?= $err('content') ?>
        </div>
    </section>

    <section class="admin-panel" aria-labelledby="post-display-heading">
        <div class="admin-panel__head admin-panel__head--stack">
            <div>
                <p class="admin-step">Section 3</p>
                <h2 id="post-display-heading">Display &amp; publishing</h2>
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
                <label for="published_at">Publish date &amp; time</label>
                <input type="datetime-local" id="published_at" name="published_at" value="<?= e($form['published_at_input']) ?>"<?= $invalid('published_at') ?>>
                <p class="admin-hint">Leave blank to use the current date and time when published.</p>
                <?= $err('published_at') ?>
            </div>
        </div>
        <div class="admin-field">
            <label for="cover_image">Cover image URL or path</label>
            <input type="text" id="cover_image" name="cover_image" value="<?= e($form['cover_image']) ?>" maxlength="255" placeholder="Leave blank to use the built-in SVG illustration"<?= $invalid('cover_image') ?>>
            <p class="admin-hint">Optional. Use <code>https://…</code> or a path such as <code>assets/img/my-cover.webp</code> (recommended 1200×750).</p>
            <?= $err('cover_image') ?>
        </div>
        <div class="admin-checks">
            <label class="admin-check">
                <input type="checkbox" name="published" value="1"<?= admin_checked((int) $form['published'] === 1) ?>>
                <span><strong>Published</strong><small>Visible on the public insights page and included in the sitemap.</small></span>
            </label>
            <label class="admin-check">
                <input type="checkbox" name="featured" value="1"<?= admin_checked((int) $form['featured'] === 1) ?>>
                <span><strong>Featured</strong><small>Highlights the article as a featured insight.</small></span>
            </label>
        </div>
    </section>

    <div class="admin-form__actions">
        <button class="admin-btn admin-btn--primary admin-btn--lg" type="submit"><?= icon('check') ?><span><?= $isEdit ? 'Save changes' : 'Publish insight' ?></span></button>
        <a class="admin-btn admin-btn--outline" href="<?= e(admin_url('posts.php')) ?>"><span>Cancel</span></a>
    </div>
</form>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
