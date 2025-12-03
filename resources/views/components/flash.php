<?php
/**
 * Partial hiển thị thông báo flash.
 * Biến khả dụng:
 * - $success: string|array|null
 * - $errors: array|string|null
 * - $warnings: array|string|null
 * - $infos: array|string|null
 */

$success = $success ?? null;
$errors = $errors ?? null;
$warnings = $warnings ?? null;
$infos = $infos ?? null;

$successMessages = is_array($success) ? $success : array_filter([$success]);
$errorMessages = is_array($errors) ? $errors : array_filter([$errors]);
$warningMessages = is_array($warnings) ? $warnings : array_filter([$warnings]);
$infoMessages = is_array($infos) ? $infos : array_filter([$infos]);

if (!empty($successMessages)) : ?>
    <div class="alert alert--success">
        <?php foreach ($successMessages as $message): ?>
            <p class="alert__message"><?= htmlspecialchars($message) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($errorMessages)) : ?>
    <div class="alert alert--danger">
        <?php foreach ($errorMessages as $message): ?>
            <p class="alert__message"><?= htmlspecialchars($message) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($warningMessages)) : ?>
    <div class="alert alert--warning">
        <?php foreach ($warningMessages as $message): ?>
            <p class="alert__message"><?= htmlspecialchars($message) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($infoMessages)) : ?>
    <div class="alert alert--info">
        <?php foreach ($infoMessages as $message): ?>
            <p class="alert__message"><?= htmlspecialchars($message) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
