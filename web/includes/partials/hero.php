<?php
/*
 * Hero — light background, text on the left (eyebrow, headline, intro, Book button, Call us);
 * the photo slideshow (crossfade + slow zoom, main.js) fills a curved panel on the right,
 * stacked below the text on phones.
 * The header sits transparent over it until the page is scrolled.
 */
// The customer's journey, in order: she books on her computer, hands her keys to our driver,
// he drives the car away, it gets washed, then he brings it back and hands her the keys.
$slides = [
    ['img' => '1-book',     'pos' => '66% 35%'],
    ['img' => '2-handover', 'pos' => '82% 40%'],
    ['img' => '2-pick',     'pos' => '70% 40%'],
    ['img' => '3-wash',     'pos' => '55% 50%'],
    ['img' => '4-return',   'pos' => '78% 40%'],
];
?>
<section id="home" class="hero" data-hero>
  <div class="hero__slides" aria-hidden="true">
    <?php foreach ($slides as $i => $slide): ?>
      <img class="hero__slide<?= $i === 0 ? ' is-active' : '' ?>" style="object-position: <?= $slide['pos'] ?>"
           src="<?= asset('assets/img/hero/' . $slide['img'] . '.jpg') ?>"
           srcset="<?= asset('assets/img/hero/' . $slide['img'] . '-sm.jpg') ?> 900w, <?= asset('assets/img/hero/' . $slide['img'] . '.jpg') ?> 1600w"
           sizes="100vw" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
    <?php endforeach; ?>
  </div>

  <div class="container hero__content">
    <p class="hero__eyebrow">On-demand car wash for Kigali</p>

    <h2 class="hero__title">
      <span>Book. We pick.</span>
      <span>We wash.</span>
      <span>We <span class="hero__title-accent">deliver.</span></span>
    </h2>

    <p class="hero__text">
      A spotless car. An uninterrupted day.<br>
      Picked up, cared for, and brought back to you.
    </p>

    <div class="hero__actions">
      <a href="get-the-app.php" class="hero__cta">Get Started <span class="hero__cta-icon"><?= icon('arrow-right') ?></span></a>

      <a href="tel:<?= h(preg_replace('/[^\d+]/', '', CONTACT_PHONE)) ?>" class="hero__call">
        <span class="hero__call-icon"><?= icon('phone') ?></span>
        <span>
          <span class="hero__call-label">Call us</span>
          <span class="hero__call-number"><?= h(CONTACT_PHONE) ?></span>
        </span>
      </a>
    </div>
  </div>
</section>
