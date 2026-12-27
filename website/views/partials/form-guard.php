<?php

declare(strict_types=1);

/** @var \App\Core\Lang $lang */
/** @var \App\Core\Csrf $csrf */
/** @var string $honeypot */
?>
<?= $csrf->field() ?>
<div class="form-trap" aria-hidden="true">
    <label for="f-<?= e($honeypot) ?>"><?= e($lang->get('booking_honeypot')) ?></label>
    <input id="f-<?= e($honeypot) ?>" type="text" name="<?= e($honeypot) ?>" tabindex="-1" autocomplete="off">
</div>
