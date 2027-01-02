<?php

use Trawis\Base\Setup\AppInstall;
use Trawis\Base\Setup\SetupCode;
use Trawis\Base\Setup\SetupMode;
use Trawis\Base\Setup\SetupState;
use Trawis\Base\Setup\SetupTexts;

/**
 * @var SetupState $state
 * @var SetupTexts $texts
 * @var AppInstall $app
 * @var ?string $error
 * @var string $token
 * @var string $nonce
 * @var list<string> $missing
 * @var list<array{label: string, ok: bool}> $checks
 * @var bool $rootWorks
 * @var bool $local
 * @var bool $askCode
 * @var array<string, string> $values
 */
$h = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn (string $key, array $more = []): string => $h($texts->get($key, $more));
$field = static fn (string $label, string $name, string $type = 'text', string $more = 'required'): string => '<label>'.$t($label).'<input name="'.$name.'" type="'.$type.'" value="'.$h($type === 'password' ? '' : $values[$name] ?? '').'" '.$more.'></label>';
$tick = static fn (string $label, string $name): string => '<label class="tick"><input type="checkbox" name="'.$name.'" value="1"'.(($values[$name] ?? '') === '1' ? ' checked' : '').'> '.$t($label).'</label>';
$mode = $state->mode;
$done = $mode === SetupMode::Ready;
// Installed before installation.json existed: for people that is an ordinary upgrade.
$title = $mode->blocked() ? $mode->value.'_title' : ($mode === SetupMode::Adopt && ! $state->unfinished ? 'update' : $mode->value);
$fresh = ! $state->configured;
$first = $state->installed === null;
$features = $app->features();
?>
<!doctype html>
<html lang="<?= $h($texts->language) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= $t($title) ?> – <?= $h($values['app_name']) ?></title>
<style nonce="<?= $h($nonce) ?>"><?php require __DIR__.'/page.css'; ?></style>
</head>
<body>
<main id="installer" data-mode="<?= $h($mode->value) ?>">
<p><strong><?= $h($values['app_name']) ?></strong> · <?= $t('title') ?></p>
<h1><?= $t($title) ?></h1>
<p><?= $t('package_version') ?>: <strong><?= $h($state->package['version']) ?></strong><?php if ($state->installed !== null && ! $done) { ?> · <?= $t('installed_version') ?>: <?= $h($state->installed['version']) ?><?php } ?></p>
<?php if ($error !== null) { ?>
<p class="notice" role="alert"><?= $h($error) ?></p>
<?php } ?>
<?php if (! $done && $checks !== []) { ?>
<ul><?php foreach (array_filter($checks, static fn (array $check): bool => ! $check['ok']) as $check) { ?><li data-failed-check><?= $h($check['label']) ?> – <?= $t('failed_check') ?></li><?php } ?></ul>
<?php } ?>
<?php if ($done) { ?>
<p id="install-complete" role="status"><?= $t('done') ?></p>
<?php if ($app->reminders() !== []) { ?>
<p><?= $t('reminders') ?></p>
<ul><?php foreach ($app->reminders() as $reminder) { ?><li><?= $h($texts->has($reminder) ? $texts->get($reminder) : $reminder) ?></li><?php } ?></ul>
<?php } ?>
<p><a class="button" href="/"><?= $t('open', ['app' => $values['app_name']]) ?></a></p>
<?php } elseif ($mode->blocked()) { ?>
<?php if ($error === null) { ?><p class="notice"><?= $t($mode->value) ?></p><?php } ?>
<?php } elseif (! $rootWorks) { ?>
<?php if ($error === null) { ?><p class="notice"><?= $t('web_root') ?></p><?php } ?>
<?php } else { ?>
<?php foreach ($missing as $problem) { ?><p class="notice"><?= $h($problem) ?></p><?php } ?>
<form method="post" action="/install" autocomplete="off">
<input type="hidden" name="_csrf" value="<?= $h($token) ?>">
<?php if ($askCode) { ?>
<fieldset><legend><?= $t('setup_code_legend') ?></legend>
<p><?= $t('setup_code_help', ['file' => SetupCode::FILE]) ?></p>
<?= $field('setup_code_label', 'setup_code', more: 'required maxlength="40" autocapitalize="characters" spellcheck="false"') ?>
</fieldset>
<?php } ?>
<?php if ($fresh) { ?>
<?= $field('app_name_label', 'app_name', more: 'required maxlength="100"') ?>
<?= $field('url_label', 'url', 'url') ?>
<?php if ($local && count($app->databases()) > 1) { ?>
<label><?= $t('database_type') ?><select name="driver" data-driver><option value="mysql">MySQL / MariaDB</option><option value="sqlite"<?= $values['driver'] === 'sqlite' ? ' selected' : '' ?>>SQLite</option></select></label>
<?php } ?>
<fieldset data-only="mysql"><legend><?= $t('database_legend') ?></legend>
<?= $field('host', 'host') ?>
<?= $field('port', 'port', more: 'required inputmode="numeric"') ?>
<?= $field('database_name', 'database') ?>
<?= $field('username', 'username') ?>
<?= $field('password_label', 'password', 'password', 'autocomplete="new-password"') ?>
</fieldset>
<?php } elseif ($state->needsBackup()) { ?>
<label class="tick"><input type="checkbox" name="backup" value="yes" required> <?= $t('backup_label') ?></label>
<?php } ?>
<fieldset><legend><?= $t($first && ($fresh || $state->unfinished) ? 'first_administrator' : 'administrator') ?></legend>
<?php if ($first && ($fresh || $state->unfinished)) { ?><?= $field('person_label', 'display_name', more: 'maxlength="120" autocomplete="name"') ?><?php } ?>
<?= $field('email_label', 'admin_email', 'email', 'required maxlength="254" autocomplete="username"') ?>
<?php if ($first && ($fresh || $state->unfinished)) { ?>
<?= $field('new_password', 'admin_password', 'password', 'required minlength="8" maxlength="72" autocomplete="new-password"') ?>
<?= $field('confirm_password', 'admin_confirmation', 'password', 'required minlength="8" maxlength="72" autocomplete="new-password"') ?>
<?php } else { ?>
<?= $field('password_label', 'admin_password', 'password', 'required maxlength="72" autocomplete="current-password"') ?>
<?php } ?>
</fieldset>
<?php if ($fresh && $features !== []) { ?>
<fieldset><legend><?= $t('features') ?></legend>
<?php if (in_array('smtp', $features, true)) { ?>
<?= $tick('smtp_label', 'smtp_enabled') ?>
<div data-when="smtp_enabled">
<?= $field('host', 'smtp_host', more: 'data-required') ?>
<?= $field('port', 'smtp_port', 'number', 'min="1" max="65535" data-required') ?>
<label><?= $t('encryption') ?><select name="smtp_encryption"><option value="tls">STARTTLS</option><option value="ssl"<?= $values['smtp_encryption'] === 'ssl' ? ' selected' : '' ?>>TLS</option></select></label>
<?= $field('username', 'smtp_username', more: 'data-required') ?>
<?= $field('password_label', 'smtp_password', 'password', 'autocomplete="new-password" data-required') ?>
<?= $field('sender', 'mail_from', 'email', 'data-required') ?>
</div>
<?php } ?>
<?php if (in_array('pwa', $features, true)) { ?><?= $tick('pwa_label', 'pwa_enabled') ?><?php } ?>
<?php if (in_array('push', $features, true)) { ?><?= $tick('push_label', 'push_enabled') ?><?php } ?>
<?php if (in_array('captcha', $features, true)) { ?>
<?= $tick('captcha_label', 'captcha_enabled') ?>
<div data-when="captcha_enabled">
<?= $field('captcha_site_key', 'captcha_site_key', more: 'data-required') ?>
<?= $field('captcha_secret_key', 'captcha_secret_key', 'password', 'autocomplete="new-password" data-required') ?>
</div>
<?php } ?>
<?php if (in_array('indexing', $features, true)) { ?><?= $tick('indexing_label', 'indexing_enabled') ?><?php } ?>
</fieldset>
<?php } ?>
<button type="submit" data-wait="<?= $t('wait') ?>"><?= $t($fresh ? 'button_install' : ($state->unfinished ? 'button_adopt' : 'button_update')) ?></button>
</form>
<?php } ?>
</main>
<script nonce="<?= $h($nonce) ?>"><?php require __DIR__.'/page.js'; ?></script>
</body>
</html>
