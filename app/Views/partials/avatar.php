<?php
/**
 * User picture: the uploaded photo, or a circle with the initials.
 * Variable: $user. (JavaScript builds the same in js/components/avatar.js.)
 */
?>
<?php if ($user['photo'] !== ''): ?>
<img class="avatar" src="<?= e($user['photo']) ?>" alt="">
<?php else: ?>
<span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['firstName'], 0, 1) . mb_substr($user['lastName'], 0, 1))) ?></span>
<?php endif; ?>
