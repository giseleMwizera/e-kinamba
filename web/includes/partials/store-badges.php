<?php
/*
 * Google Play and App Store badges (black, like the stores' own badges).
 * The customer app is not published yet: while PLAY_STORE_URL / APP_STORE_URL in data.php are
 * empty, the badges are not links and a small "Coming soon" tag sits above them.
 */
$soon = PLAY_STORE_URL === '' && APP_STORE_URL === '';
?>
<div class="stores">
  <div class="stores__row">
    <?php $tag = PLAY_STORE_URL !== '' ? 'a href="' . h(PLAY_STORE_URL) . '" target="_blank" rel="noopener"' : 'span'; ?>
    <<?= $tag ?> class="badge" aria-label="Google Play">
      <svg class="badge__logo" viewBox="0 0 24 26" aria-hidden="true" focusable="false">
        <path d="M1.2.6 13.6 13 1.2 25.4A1.6 1.6 0 0 1 .6 24.1V1.9c0-.5.2-1 .6-1.3z" fill="#00C3FF"/>
        <path d="M17.7 8.9 13.6 13 1.2.6c.4-.3 1-.4 1.6-.1z" fill="#00E676"/>
        <path d="M17.7 17.1 2.8 25.5c-.6.3-1.2.2-1.6-.1L13.6 13z" fill="#FF3D57"/>
        <path d="m22.3 11.5-4.6-2.6-4.1 4.1 4.1 4.1 4.6-2.6c1.2-.7 1.2-2.3 0-3z" fill="#FFC400"/>
      </svg>
      <span class="badge__text"><small>Get it on</small><b>Google Play</b></span>
    </<?= PLAY_STORE_URL !== '' ? 'a' : 'span' ?>>

    <?php $tag = APP_STORE_URL !== '' ? 'a href="' . h(APP_STORE_URL) . '" target="_blank" rel="noopener"' : 'span'; ?>
    <<?= $tag ?> class="badge" aria-label="App Store">
      <svg class="badge__logo badge__logo--apple" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path fill="#fff" d="M16.4 12.7c0-2.5 2-3.7 2.1-3.8-1.2-1.7-3-1.9-3.6-2-1.5-.2-3 .9-3.7.9-.8 0-2-.9-3.2-.9-1.7 0-3.2 1-4 2.4-1.7 3-.4 7.4 1.2 9.8.8 1.2 1.8 2.5 3 2.4 1.2 0 1.7-.8 3.2-.8 1.5 0 1.9.8 3.2.8 1.3 0 2.2-1.2 3-2.4.9-1.4 1.3-2.7 1.3-2.8 0 0-2.5-1-2.5-3.6zM14 5.3c.7-.8 1.1-1.9 1-3-1 0-2.1.7-2.8 1.5-.6.7-1.2 1.8-1 2.9 1 .1 2.1-.6 2.8-1.4z"/>
      </svg>
      <span class="badge__text"><small>Download on the</small><b>App Store</b></span>
    </<?= APP_STORE_URL !== '' ? 'a' : 'span' ?>>
  </div>
</div>
