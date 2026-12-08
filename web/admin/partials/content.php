<?php
/* The part of the page that changes between sections: page header + the page itself. */
$actions = $actions ?? '';
?>
<?php if ($page !== 'booking'): ?>
  <header class="pg-head">
    <h1 class="pg-head__title"><?= h($title) ?></h1>
    <div class="pg-head__tools">
      <input type="date" class="input" value="<?= API_CONNECTED ? date('Y-m-d') : '2026-12-02' ?>" aria-label="Day to look at" data-date-chip>
      <div class="gs" data-gs>
        <label class="pg-search">
          <?= icon('search') ?>
          <input type="search" placeholder="Search…" aria-label="Search bookings, customers, drivers" autocomplete="off" data-gs-input>
        </label>
        <div class="gs__panel" data-gs-results role="listbox" aria-label="Search results" hidden></div>
      </div>
      <?php $notes = sample_notifications(); $count = count($notes); ?>
      <div class="nt" data-nt>
        <button type="button" class="pg-icon" aria-haspopup="true" aria-expanded="false" aria-label="Notifications (<?= $count ?> new)" data-nt-btn>
          <?= icon('bell') ?><b class="nt__badge" data-nt-badge<?= $count ? '' : ' hidden' ?>><?= $count > 9 ? '9+' : $count ?></b>
        </button>
        <div class="nt__panel" data-nt-panel hidden>
          <header class="nt__head">
            <h2>Notifications <em data-nt-count<?= $count ? '' : ' hidden' ?>><?= $count ?> new</em></h2>
            <button type="button" class="nt__read" data-nt-read<?= $count ? '' : ' hidden' ?>>Mark all as read</button>
          </header>
          <ul class="nt__list" data-nt-list>
            <?php foreach ($notes as $n):
                $href = admin_url($n['page'], array_diff_key($n['params'], ['#' => 1])) . (isset($n['params']['#']) ? '#' . $n['params']['#'] : ''); ?>
              <li data-nt-id="<?= h($n['id']) ?>">
                <a class="nt__item" href="<?= $href ?>">
                  <span class="nt__icon nt__icon--<?= h($n['tone']) ?>"><?= icon($n['icon']) ?></span>
                  <span class="nt__text"><b><?= h($n['title']) ?></b><span><?= h($n['text']) ?></span><small><?= h(admin_when($n['created_at'])) ?></small></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="nt__empty" data-nt-empty<?= $count ? ' hidden' : '' ?>>
            <span><?= icon('bell') ?></span>
            <b>You're all caught up</b>
            <p>New bookings, payments and reviews will show here.</p>
          </div>
        </div>
      </div>
    </div>
  </header>
<?php endif; ?>
<?php
$file = __DIR__ . '/../pages/' . $page . '.php';
require is_file($file) ? $file : __DIR__ . '/../pages/coming-soon.php';
