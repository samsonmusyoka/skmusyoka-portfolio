<?php
/**
 * Reusable consultation / contact form.
 *
 * Expected variables:
 *   $contactState      array{errors: array<string,string>, old: array<string,string>}
 *   $formContext       string  'home' or 'contact' (used for post-submit redirect)
 *   $preselectService  string  Optional service slug from ?service=
 */
declare(strict_types=1);

$errors = $contactState['errors'] ?? [];
$old = $contactState['old'] ?? [];
$formContext = $formContext ?? 'contact';
$preselectService = $preselectService ?? '';
$serviceOptions = service_interest_options();
$budgetOptions = budget_options();
$selectedService = (string) ($old['service_interest'] ?? $preselectService);
if (!array_key_exists($selectedService, $serviceOptions)) {
    $selectedService = '';
}
$selectedBudget = (string) ($old['budget_range'] ?? '');

$oldValue = static function (string $key, string $default = '') use ($old): string {
    return (string) ($old[$key] ?? $default);
};
$fieldError = static function (string $key) use ($errors): string {
    if (!isset($errors[$key])) {
        return '';
    }
    return '<p class="field-error" id="field-' . e($key) . '-error">' . icon('sparkles', 'field-error__icon') . '<span>' . e($errors[$key]) . '</span></p>';
};
$invalidAttrs = static function (string $key, string $describedBy = '') use ($errors): string {
    $hasError = isset($errors[$key]);
    $ids = trim($describedBy . ($hasError ? ' field-' . $key . '-error' : ''));
    $attrs = '';
    if ($hasError) {
        $attrs .= ' aria-invalid="true"';
    }
    if ($ids !== '') {
        $attrs .= ' aria-describedby="' . e($ids) . '"';
    }
    return $attrs;
};
?>
<div class="contact-form-card" id="contact-form">
    <div class="contact-form-card__head">
        <p class="eyebrow">Start a conversation</p>
        <h3>Tell me what you are trying to fix or build.</h3>
        <p>Share a few details and I will reply within one business day with next steps, a short scoping questionnaire, and a time for a free 30-minute consultation.</p>
    </div>

    <?php if ($errors !== []): ?>
    <div class="form-alert" role="alert">
        <?= icon('shield') ?>
        <span><?= e((string) ($errors['form'] ?? 'Please review the highlighted fields and try again.')) ?></span>
    </div>
    <?php endif; ?>

    <form class="contact-form" action="<?= e(url('contact')) ?>" method="post" data-contact-form>
        <?= csrf_field() ?>
        <input type="hidden" name="form_started_at" value="<?= e((string) time()) ?>">
        <input type="hidden" name="return_to" value="<?= e($formContext) ?>">

        <div class="hp-field" aria-hidden="true">
            <label for="website-hp">Website</label>
            <input type="text" id="website-hp" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="cf-name">Full name <span class="required" aria-hidden="true">*</span></label>
                <input type="text" id="cf-name" name="name" value="<?= e($oldValue('name')) ?>" required minlength="2" maxlength="100" autocomplete="name" placeholder="e.g. Jane Wanjiku"<?= $invalidAttrs('name') ?>>
                <?= $fieldError('name') ?>
            </div>

            <div class="field">
                <label for="cf-email">Work email <span class="required" aria-hidden="true">*</span></label>
                <input type="email" id="cf-email" name="email" value="<?= e($oldValue('email')) ?>" required maxlength="190" autocomplete="email" inputmode="email" placeholder="you@company.co.ke"<?= $invalidAttrs('email') ?>>
                <?= $fieldError('email') ?>
            </div>

            <div class="field">
                <label for="cf-phone">Phone / WhatsApp <span class="field-optional">(optional)</span></label>
                <input type="tel" id="cf-phone" name="phone" value="<?= e($oldValue('phone')) ?>" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="+254 7XX XXX XXX"<?= $invalidAttrs('phone') ?>>
                <?= $fieldError('phone') ?>
            </div>

            <div class="field">
                <label for="cf-company">Company <span class="field-optional">(optional)</span></label>
                <input type="text" id="cf-company" name="company" value="<?= e($oldValue('company')) ?>" maxlength="120" autocomplete="organization" placeholder="Company or organisation"<?= $invalidAttrs('company') ?>>
                <?= $fieldError('company') ?>
            </div>

            <div class="field">
                <label for="cf-service">What do you need help with? <span class="required" aria-hidden="true">*</span></label>
                <select id="cf-service" name="service_interest" required<?= $invalidAttrs('service_interest') ?>>
                    <option value="" disabled<?= $selectedService === '' ? ' selected' : '' ?>>Select a service</option>
                    <?php foreach ($serviceOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $selectedService === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('service_interest') ?>
            </div>

            <div class="field">
                <label for="cf-budget">Indicative budget <span class="required" aria-hidden="true">*</span></label>
                <select id="cf-budget" name="budget_range" required<?= $invalidAttrs('budget_range') ?>>
                    <option value="" disabled<?= $selectedBudget === '' ? ' selected' : '' ?>>Select a range</option>
                    <?php foreach ($budgetOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $selectedBudget === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('budget_range') ?>
            </div>
        </div>

        <div class="field">
            <label for="cf-message">Project details <span class="required" aria-hidden="true">*</span></label>
            <textarea id="cf-message" name="message" rows="6" required minlength="20" maxlength="5000" placeholder="What is happening today, what would a good outcome look like, and any deadlines or tools we should know about?"<?= $invalidAttrs('message', 'message-hint') ?>><?= e($oldValue('message')) ?></textarea>
            <p class="field-hint" id="message-hint">A short paragraph is enough — 20 to 5,000 characters.</p>
            <?= $fieldError('message') ?>
        </div>

        <div class="field field--check">
            <input type="checkbox" id="cf-consent" name="consent" value="1" required<?= $oldValue('consent') === '1' ? ' checked' : '' ?><?= $invalidAttrs('consent') ?>>
            <label for="cf-consent">I agree that Samson Musyoka may use these details to respond to my inquiry, in line with the <a href="<?= e(url('privacy')) ?>">Privacy Policy</a>. <span class="required" aria-hidden="true">*</span></label>
        </div>
        <?= $fieldError('consent') ?>

        <div class="contact-form__submit">
            <button class="btn btn--primary btn--lg" type="submit">
                <span>Send inquiry</span>
                <?= icon('arrow-right') ?>
            </button>
            <p class="contact-form__note"><?= icon('lock') ?><span>No spam. Your details are stored securely and never sold.</span></p>
        </div>
    </form>
</div>
