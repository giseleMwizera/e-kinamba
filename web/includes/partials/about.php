<?php
/*
 * About — centred heading; text on the left; on the right the car photo with a cyan
 * fact card overlapping its edge (starting price + three reasons, from data.php).
 */
$fromPrice = min(array_column(PACKAGES, 'price'));
?>
<section id="about" class="section">
  <div class="container">
    <header class="about__head">
      <p class="about__label">About us</p>
      <h2 class="h2">About E-KINAMBA</h2>
      <p class="about__lead">A new on-demand car wash for Kigali: we collect your car, get it washed and bring it back.</p>
    </header>

    <div class="about__grid">
      <div class="about__copy">
        <h3 class="about__title">A smarter way to keep<br>your car clean</h3>
        <p class="about__text">
          E-KINAMBA is an on-demand car wash service in Kigali. You book online, a verified driver
          collects your car from your home or office, a trusted partner car wash cleans it, and we
          bring it back to you. You can follow every step from your phone, with no queues and no lost
          afternoons.
        </p>
        <a href="#packages" class="about__btn">Explore packages</a>
      </div>

      <div class="about__media">
        <img src="<?= asset('assets/img/car-wash.jpg') ?>" alt="Black SUV covered in soap foam with a green wash sponge on the bonnet"
             width="1536" height="1024" loading="lazy">

        <div class="about__fact">
          <p class="about__fact-big"><?= rwf($fromPrice) ?></p>
          <p class="about__fact-title">RWF &middot; washes start from</p>
          <p class="about__fact-text">Picked up from your home or office anywhere in Kigali.</p>
          <ul class="about__fact-list">
            <?php foreach (array_slice(ABOUT_FEATURES, 0, 3) as $feature): ?>
              <li><?= icon('check') ?><?= h($feature['title']) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
