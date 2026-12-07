<?php
/*
 * How it works — bookings happen in the customer app. Left: heading and the four steps
 * (icon tile, title, text, from STEPS in data.php). Right: two phones showing the app
 * (partials/phone.php): the package list behind, the booking's progress in front.
 */
?>
<section id="how-it-works" class="section">
  <div class="container how">
    <div class="how__copy">
      <p class="how__label">How it works</p>
      <h2 class="h2 how__title">Book and Follow Every Wash<br class="how__br"> From Your Phone</h2>

      <ol class="how__list">
        <?php foreach (STEPS as $i => $step): ?>
          <li class="how-item">
            <span class="how-item__icon"><?= icon($step['icon']) ?></span>
            <div>
              <h3 class="how-item__title"><?= h($step['title']) ?></h3>
              <p class="how-item__text"><?= h($step['text']) ?></p>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>

    <div class="how__phones">
      <?php partial('phone', ['screen' => 'packages', 'hero' => true, 'class' => 'how__phone how__phone--back']); ?>
      <?php partial('phone', ['screen' => 'trip', 'hero' => true, 'class' => 'how__phone how__phone--front']); ?>
    </div>
  </div>
</section>
