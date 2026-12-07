<?php
/*
 * Contact section. Needs $contact from contact_handle_request():
 *   values, errors, status ('idle' | 'sent' | 'failed'), sent (first_name, phone)
 */
$values = $contact['values'];
$errors = $contact['errors'];

$selectedSubject = CONTACT_SUBJECTS[0];
foreach (CONTACT_SUBJECTS as $s) {
    if ($s['value'] === $values['subject']) {
        $selectedSubject = $s;
    }
}

/** Label row: the error sits beside the label, so showing it never changes the form's height. */
$label = static function (string $id, string $text, ?string $error, bool $optional = false): string {
    $html = '<div class="field__top"><label for="' . $id . '" class="field__label">' . h($text)
        . ($optional ? ' <span class="field__optional">(optional)</span>' : '') . '</label>'
        . '<p id="' . $id . '-err" class="field__error" title="' . h($error ?? '') . '">' . h($error ?? '') . '</p></div>';
    return $html;
};
$invalid = static fn (string $key): string => isset($errors[$key]) ? ' has-error" aria-invalid="true' : '';
?>
<!-- Centred heading, same as About, Packages and How it works -->
<header class="container contact__head">
  <p class="contact__label">Contact us</p>
  <h2 class="h2 contact__title">We&rsquo;re here to help</h2>
  <p class="contact__lead">Questions about a booking, our packages or partnering? We&rsquo;ll get back to you.</p>
</header>

<div class="container contact">
  <!-- Left: contact line and the dotted world map with Kigali pinned -->
  <div class="contact-info">
    <!-- Phone · address · email (values in includes/data.php) -->
    <ul class="contact-info__line">
      <li><?= icon('phone') ?><a href="tel:<?= h(preg_replace('/[^\d+]/', '', CONTACT_PHONE)) ?>"><?= h(CONTACT_PHONE) ?></a></li>
      <li><?= icon('map-pin') ?><span><?= h(CONTACT_ADDRESS) ?></span></li>
      <li><?= icon('mail') ?><a href="mailto:<?= h(CONTACT_EMAIL) ?>"><?= h(CONTACT_EMAIL) ?></a></li>
    </ul>

    <!-- Dotted world map with Kigali pinned (30.06°E, 1.95°S → 58.35% across, 59.96% down) -->
    <div class="contact-map" aria-hidden="true">
      <img src="<?= asset('assets/img/world-dots.svg') ?>" alt="" width="360" height="140">
      <span class="contact-map__pin" style="left: 58.35%; top: 59.96%">
        <span class="contact-map__label">We are here &middot; Kigali</span>
      </span>
    </div>
  </div>

  <!-- Form -->
  <div class="contact-card">
    <?php if ($contact['status'] === 'sent'): ?>
      <div class="contact-success" role="status">
        <span class="contact-success__icon"><?= icon('check') ?></span>
        <h3 class="contact-success__title">Thanks, <?= h($contact['sent']['first_name']) ?>!</h3>
        <p class="contact-success__text">
          We&rsquo;ve got your message and will get back to you on <?= h($contact['sent']['phone']) ?> soon.
        </p>
        <a href="./#contact" class="btn btn--ghost">Send another message</a>
      </div>
    <?php else: ?>
      <form class="contact-form" method="post" action="#contact" novalidate>
        <input type="hidden" name="form" value="contact">
        <input type="hidden" name="csrf" value="<?= h(contact_csrf_token()) ?>">

        <div class="field">
          <?= $label('c-name', 'Full name', $errors['full_name'] ?? null) ?>
          <input id="c-name" name="full_name" class="input<?= $invalid('full_name') ?>" autocomplete="name"
                 placeholder="Jean Habimana" value="<?= h($values['full_name']) ?>" aria-describedby="c-name-err">
        </div>

        <div class="field">
          <?= $label('c-phone', 'Phone number', $errors['phone'] ?? null) ?>
          <input id="c-phone" name="phone" type="tel" class="input<?= $invalid('phone') ?>" autocomplete="tel"
                 placeholder="078 123 4567" value="<?= h($values['phone']) ?>" aria-describedby="c-phone-err">
        </div>

        <div class="field">
          <?= $label('c-email', 'Email', $errors['email'] ?? null, true) ?>
          <input id="c-email" name="email" type="email" class="input<?= $invalid('email') ?>" autocomplete="email"
                 placeholder="you@example.com" value="<?= h($values['email']) ?>" aria-describedby="c-email-err">
        </div>

        <div class="field">
          <?= $label('c-subject', 'Subject', $errors['subject'] ?? null) ?>
          <!-- Custom dropdown; the chosen value travels in the hidden input. Behaviour: main.js -->
          <div class="select" data-select>
            <input type="hidden" name="subject" value="<?= h($selectedSubject['value']) ?>" data-select-input>
            <button id="c-subject" type="button" class="select__button" role="combobox"
                    aria-haspopup="listbox" aria-expanded="false" aria-controls="c-subject-list">
              <span class="select__icon" data-select-icon><?= icon($selectedSubject['icon']) ?></span>
              <span class="select__label" data-select-label><?= h($selectedSubject['value']) ?></span>
              <?= icon('chevron-down', 'select__chevron') ?>
            </button>
            <div class="select__panel" hidden>
              <span class="select__arrow" aria-hidden="true"></span>
              <ul id="c-subject-list" class="select__list" role="listbox" aria-labelledby="c-subject">
                <?php foreach (CONTACT_SUBJECTS as $i => $s): ?>
                  <li role="presentation">
                    <?php if (!empty($s['divider'])): ?><div class="select__divider" role="separator"></div><?php endif; ?>
                    <div id="c-subject-opt-<?= $i ?>" class="select__option" role="option"
                         data-value="<?= h($s['value']) ?>"
                         aria-selected="<?= $s['value'] === $selectedSubject['value'] ? 'true' : 'false' ?>">
                      <?= icon($s['icon']) ?><?= h($s['value']) ?>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        </div>

        <div class="field field--full">
          <?= $label('c-message', 'Message', $errors['message'] ?? null) ?>
          <textarea id="c-message" name="message" rows="3" class="input input--textarea<?= $invalid('message') ?>"
                    placeholder="How can we help?" aria-describedby="c-message-err"><?= h($values['message']) ?></textarea>
        </div>

        <div class="contact-form__footer">
          <button type="submit" class="btn btn--submit">
            <span data-submit-label>Send message</span> <?= icon('arrow-right') ?>
          </button>
          <?php if ($contact['status'] === 'failed'): ?>
            <p class="contact-form__failed" role="alert">Sorry, your message couldn&rsquo;t be sent. Please try again.</p>
          <?php else: ?>
            <p class="contact-form__note">All fields are required except email.</p>
          <?php endif; ?>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
