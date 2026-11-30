<footer class="site-footer">
  <div class="container site-footer__inner">
    <?php partial('logo', ['logoId' => 'footer']); ?>

    <nav aria-label="Footer">
      <ul class="site-footer__links">
        <?php foreach (NAV_LINKS as $link): ?>
          <li><a href="#<?= h($link['id']) ?>"><?= h($link['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <ul class="socials">
      <?php foreach (SOCIAL_LINKS as $social): ?>
        <li>
          <a href="<?= h($social['href']) ?>" class="socials__link" aria-label="<?= h($social['label']) ?>">
            <?= icon($social['icon']) ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <p class="container site-footer__copy">&copy; <?= date('Y') ?> E-KINAMBA &middot; Kigali, Rwanda</p>
</footer>
