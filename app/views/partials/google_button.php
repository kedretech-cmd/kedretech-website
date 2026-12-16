<?php $gid = (string)config('google.client_id', ''); if ($gid !== ''): ?>
<div class="kt-google-wrap mb-3">
  <div id="kt-google-btn" data-client-id="<?= e($gid) ?>" data-csrf="<?= e(csrf_token()) ?>" data-action="<?= e(url('/auth/google')) ?>"></div>
  <p class="small text-danger mt-2 mb-0" id="kt-google-err" hidden></p>
</div>
<div class="d-flex align-items-center gap-3 my-3" aria-hidden="true"><hr class="flex-grow-1 m-0"><span class="small text-secondary">or</span><hr class="flex-grow-1 m-0"></div>
<script src="https://accounts.google.com/gsi/client" async defer></script>
<script src="<?= e(url('assets/js/google-auth.js')) ?>" defer></script>
<?php endif; ?>
