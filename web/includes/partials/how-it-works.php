<?php
/*
 * How it works — centred heading, then the four steps in one row: a numbered dashed circle with
 * the step's photo, with the title and text below.
 * The highlighted circle moves through the steps in turn (main.js).
 * Step words come from STEPS (data.php); each circle shows the photo for that step.
 */
$stepPhotos = ['1-book', '2-pick', '3-wash', '4-deliver'];
$stepAlts = [
    'Customer booking a car wash on her phone',
    "E-KINAMBA driver collecting a customer's car",
    'Partner car wash staff washing a car',
    'Driver handing the car keys back to the customer',
];
?>
<section id="how-it-works" class="section">
  <div class="container">
    <header class="how__head">
      <p class="how__label">How it works</p>
      <h2 class="h2 how__title">Your clean car in four simple steps</h2>
      <p class="how__lead">You book, we handle the rest: from your door to a trusted car wash and back.</p>
    </header>

    <ol class="how__steps" data-steps>
      <?php foreach (STEPS as $i => $step): ?>
        <li class="how-step<?= $i === 0 ? ' is-active' : '' ?>">
          <div class="how-step__circle">
            <span class="how-step__num"><?= $i + 1 ?></span>
            <img class="how-step__photo" src="<?= asset('assets/img/hero/' . $stepPhotos[$i] . '-sm.jpg') ?>"
                 alt="<?= h($stepAlts[$i]) ?>" width="900" height="506" loading="lazy">
          </div>
          <h3 class="how-step__title"><?= h($step['title']) ?></h3>
          <p class="how-step__text"><?= h($step['text']) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
