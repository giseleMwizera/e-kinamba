<?php
/*
 * Site header (all pages). On pages other than the home page pass ['base' => './'] so the links
 * go back to the home page sections (e.g. ./#about); on the home page they scroll in place.
 * Pass 'hideBook' => true to leave out the Book a pickup button (the Get the app page, where it leads).
 */
$base = $base ?? '';
?>
<header class="site-header">
  <div class="site-header__inner">
    <?php partial('logo', ['logoId' => 'header']); ?>

    <!-- Desktop links, centred; the active link follows the section on screen (main.js) -->
    <nav class="main-nav" aria-label="Main">
      <ul class="main-nav__list">
        <?php foreach (NAV_LINKS as $i => $link):
            $hasMenu = $link['id'] === 'packages'; ?>
          <li class="<?= $hasMenu ? 'nav-item--menu' : '' ?>">
            <a href="<?= $base ?>#<?= h($link['id']) ?>"
               class="nav-link<?= $i === 0 && $base === '' ? ' is-active' : '' ?>"
               data-section="<?= h($link['id']) ?>"
               <?= $hasMenu ? 'aria-haspopup="true"' : '' ?>
               <?= $i === 0 && $base === '' ? 'aria-current="location"' : '' ?>><?= h($link['label']) ?><?php if ($hasMenu): ?><?= icon('chevron-down', 'nav-link__caret') ?><?php endif; ?></a>

            <?php if ($hasMenu): ?>
              <!-- Packages dropdown: picking one scrolls to Packages and selects that card (main.js) -->
              <div class="nav-dropdown">
                <ul class="nav-dropdown__list">
                  <?php foreach (PACKAGES as $package): ?>
                    <li>
                      <a href="<?= $base ?>#package-<?= h(package_slug($package)) ?>" class="nav-dropdown__link" data-package="<?= h(package_slug($package)) ?>">
                        <span class="nav-dropdown__icon"><?= icon($package['icon']) ?></span>
                        <span class="nav-dropdown__name"><?= h($package['name']) ?></span>
                        <span class="nav-dropdown__price"><?= rwf($package['price']) ?> RWF</span>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="site-header__actions">
      <!-- TEMPORARY: Sign in link so the team can reach sign-in / sign-up / forgot password. Remove later. -->
      <a href="sign-in.php" class="site-header__signin">Sign in</a>
      <!-- Book pill with a round arrow (the phone number now lives in the hero) -->
      <?php if (empty($hideBook)): ?>
      <a href="get-the-app.php" class="site-header__book">Book a pickup <span class="site-header__book-icon"><?= icon('arrow-right') ?></span></a>
      <?php endif; ?>
      <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu">
        <?= icon('menu', 'menu-toggle__open') ?>
        <?= icon('close', 'menu-toggle__close') ?>
      </button>
    </div>
  </div>

  <!-- Mobile menu (phones & tablets): a card under the header. Each section is a row with an icon;
       Packages shows the four washes as small tiles; Sign in and Book Now sit side by side at the bottom.
       The page behind is dimmed; tapping it closes the menu (main.js). -->
  <?php $menuIcons = ['home' => 'car', 'about' => 'users', 'packages' => 'diamond', 'how-it-works' => 'route', 'contact' => 'chat']; ?>
  <div class="mobile-menu-backdrop" data-menu-close aria-hidden="true"></div>
  <div id="mobile-menu" class="mobile-menu">
    <nav aria-label="Mobile">
      <ul class="mobile-menu__list">
        <?php foreach (NAV_LINKS as $i => $link): ?>
          <li>
            <a href="<?= $base ?>#<?= h($link['id']) ?>"
               class="mobile-link<?= $i === 0 && $base === '' ? ' is-active' : '' ?>"
               data-section="<?= h($link['id']) ?>"
               tabindex="-1"
               <?= $i === 0 && $base === '' ? 'aria-current="location"' : '' ?>>
              <span class="mobile-link__icon"><?= icon($menuIcons[$link['id']] ?? 'chevron-right') ?></span>
              <span class="mobile-link__label"><?= h($link['label']) ?></span>
              <?= icon('chevron-right', 'mobile-link__go') ?>
            </a>
            <?php if ($link['id'] === 'packages'): ?>
              <ul class="mobile-sublist">
                <?php foreach (PACKAGES as $package): ?>
                  <li>
                    <a href="<?= $base ?>#package-<?= h(package_slug($package)) ?>" class="mobile-sublink" data-package="<?= h(package_slug($package)) ?>" tabindex="-1">
                      <?= icon($package['icon'], 'mobile-sublink__icon') ?>
                      <span class="mobile-sublink__name"><?= h($package['short'] ?? $package['name']) ?></span>
                      <span class="mobile-sublink__price"><?= rwf($package['price']) ?> RWF</span>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="mobile-menu__actions">
        <!-- TEMPORARY: Sign in link (remove later) -->
        <a href="sign-in.php" class="mobile-menu__btn" tabindex="-1"><?= icon('user') ?>Sign in</a>
        <?php if (empty($hideBook)): ?>
          <a href="get-the-app.php" class="mobile-menu__btn mobile-menu__btn--accent" tabindex="-1">Book Now<?= icon('arrow-right') ?></a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>
