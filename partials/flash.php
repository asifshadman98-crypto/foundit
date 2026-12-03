<?php

declare(strict_types=1);
/**
 * Flash messages — Bootstrap alerts, auto-dismissed a few seconds
 * after appearing (see main.js).
 */
$flashes = take_flashes();
if ($flashes !== []):
    $map = [
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        'info'    => 'alert-info',
    ];
?>
<div class="flash-stack">
  <?php foreach ($flashes as $f): $cls = $map[$f['type']] ?? 'alert-secondary'; ?>
  <div class="alert <?= $cls ?> alert-dismissible fade show" role="alert">
    <?= e($f['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
