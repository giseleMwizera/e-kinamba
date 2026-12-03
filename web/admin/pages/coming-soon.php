<?php /* Fallback for an unknown ?page= value. */ ?>
<section class="panel adm-soon">
  <span class="adm-soon__icon"><?= icon($nav[$page]['icon']) ?></span>
  <h2><?= h($nav[$page]['label']) ?></h2>
  <p>This page does not exist. Pick a section from the menu.</p>
  <a class="btn-sm btn-sm--accent" href="<?= admin_url('overview') ?>">Back to overview</a>
</section>
