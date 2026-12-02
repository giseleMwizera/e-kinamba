<?php
/*
 * Static sidebar (never reloads: admin.js swaps only the content). Logo + collapse button,
 * sections grouped under small labels, the signed-in staff member and Log out at the bottom.
 */
$current = $page === 'booking' ? 'bookings' : $page;
$groups = [];
foreach (admin_nav() as $key => $item) {
    $groups[$item['group']][$key] = $item;
}
?>
<aside class="adm-side" id="adm-side" data-side>
  <div class="adm-side__top">
    <?php partial('logo'); ?>
    <button type="button" class="adm-side__collapse" data-side-collapse aria-label="Collapse sidebar"><?= icon('chevron-right') ?></button>
  </div>

  <nav class="adm-side__nav" aria-label="Admin">
    <?php foreach ($groups as $group => $items): ?>
      <p class="adm-side__group"><?= h($group) ?></p>
      <ul>
        <?php foreach ($items as $key => $item): ?>
          <li>
            <a href="<?= admin_url($key) ?>" class="adm-side__link<?= $key === $current ? ' is-active' : '' ?>" data-nav="<?= h($key) ?>"
               data-tip="<?= h($item['label']) ?>" data-tip-pos="right" <?= $key === $current ? 'aria-current="page"' : '' ?>>
              <?= icon($item['icon']) ?><span><?= h($item['label']) ?></span>
              <?php if ($key === 'bookings'): ?><em class="adm-side__count" aria-label="2 need a driver">2</em><?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endforeach; ?>
  </nav>

  <div class="adm-side__foot">
    <div class="adm-side__me">
      <span class="adm-avatar">EA</span>
      <span class="adm-side__who"><b>E-KINAMBA Admin</b><small>Super admin</small></span>
    </div>
    <a href="<?= admin_url('login') ?>" class="adm-side__link adm-side__out" data-no-spa title="Log out"><?= icon('logout') ?><span>Log out</span></a>
  </div>
</aside>
<button type="button" class="adm-menu" data-side-open aria-controls="adm-side" aria-expanded="false" aria-label="Open menu"><?= icon('menu') ?></button>
<div class="adm-side__scrim" data-side-close hidden></div>
