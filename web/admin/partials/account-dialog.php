<?php /* Suspend or reactivate an account (users.status). Filled from the row's data-fill (admin.js). */ ?>
<dialog class="adm-dialog adm-dialog--sm" id="account-status" aria-labelledby="account-title">
  <form method="dialog" class="adm-dialog__box" data-demo-form>
    <header class="adm-dialog__head">
      <h2 id="account-title"><span data-f="title"></span></h2>
      <button type="submit" value="close" class="adm-dialog__x" aria-label="Close"><?= icon('close') ?></button>
    </header>
    <div class="acct">
      <span class="adm-avatar adm-avatar--lg" data-f="initials"></span>
      <p><b data-f="name"></b><span data-f="contact"></span></p>
    </div>
    <p class="panel__text" data-f="text"></p>
    <label class="adm-field" data-f-show="ask_reason"><span>Reason <em>(the person sees it)</em></span><textarea class="input input--textarea" rows="3" name="reason" placeholder="For example: repeated no-shows"></textarea></label>
    <footer class="adm-dialog__foot">
      <button type="submit" value="close" class="btn-sm btn-sm--lg">Cancel</button>
      <button type="button" class="btn-sm btn-sm--danger btn-sm--lg" data-demo-btn data-f-done><span data-f="action"></span></button>
    </footer>
  </form>
</dialog>
