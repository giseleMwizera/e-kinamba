<?php
/* The part of the page that changes between sections: page header + the page itself. */
$actions = $actions ?? '';
?>
<?php if ($page !== 'booking'): ?>
  <header class="pg-head">
    <h1 class="pg-head__title"><?= h($title) ?></h1>
    <div class="pg-head__tools">
      <input type="date" class="input" value="2026-12-02" aria-label="Day to look at" data-date-chip>
      <div class="gs" data-gs>
        <label class="pg-search">
          <?= icon('search') ?>
          <input type="search" placeholder="Search…" aria-label="Search bookings, customers, drivers" autocomplete="off" data-gs-input>
        </label>
        <div class="gs__panel" data-gs-results role="listbox" aria-label="Search results" hidden></div>
      </div>
      <button type="button" class="pg-icon" aria-label="Notifications (2 new)"><?= icon('bell') ?><i></i></button>
    </div>
  </header>
<?php endif; ?>
<?php
$file = __DIR__ . '/../pages/' . $page . '.php';
require is_file($file) ? $file : __DIR__ . '/../pages/coming-soon.php';
