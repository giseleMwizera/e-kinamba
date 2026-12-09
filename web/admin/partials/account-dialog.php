<?php
/*
 * Suspend or reactivate an account (users.status). Filled from the row's data-fill (admin.js):
 * title, name, initials, contact, text, ask_reason, danger, action, done, user_id, status, back.
 * With the API connected it posts to actions.php (action=user_status → PATCH /api/users/{id}/status);
 * in design mode it only shows the demo message.
 */
?>
<dialog class="adm-dialog adm-dialog--sm" id="account-status" aria-labelledby="account-title">
  <?php if (API_CONNECTED): ?>
  <form method="post" action="actions.php" class="adm-dialog__box">
    <input type="hidden" name="csrf" value="<?= h(auth_csrf_token()) ?>">
    <input type="hidden" name="action" value="user_status">
    <input type="hidden" name="user_id" value="">
    <input type="hidden" name="status" value="">
    <input type="hidden" name="back" value="">
  <?php else: ?>
  <form method="dialog" class="adm-dialog__box" data-demo-form>
  <?php endif; ?>
    <header class="adm-dialog__head">
      <h2 id="account-title"><span data-f="title"></span></h2>
      <button type="submit" value="close" class="adm-dialog__x" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="acct">
      <span class="adm-avatar adm-avatar--lg" data-f="initials"></span>
      <p><b data-f="name"></b><span data-f="contact"></span></p>
    </div>
    <p class="panel__text" data-f="text"></p>
    <label class="adm-field" data-f-show="ask_reason"><span>Reason <em>(the person sees it)</em></span><textarea class="input input--textarea" rows="3" name="reason" maxlength="255" placeholder="For example: repeated no-shows"></textarea></label>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg" formmethod="dialog" formnovalidate>Cancel</button>
      <?php if (API_CONNECTED): ?>
        <button type="submit" class="btn-sm btn-sm--danger btn-sm--lg" data-f-done><span data-f="button"></span></button>
      <?php else: ?>
        <button type="button" class="btn-sm btn-sm--danger btn-sm--lg" data-demo-btn data-f-done><span data-f="button"></span></button>
      <?php endif; ?>
    </footer>
  </form>
</dialog>
