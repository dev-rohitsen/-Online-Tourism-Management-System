<?php
require_once __DIR__ . '/config.php';
?>
<style>
    #uni_modal .modal-content>.modal-footer{
        display:none;
    }
</style>
<div class="container-fluid">
    <?php echo is_file(base_app . 'privacy_policy.html') ? tms_sanitize_rich_html((string) file_get_contents(base_app . 'privacy_policy.html')) : '' ?>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
</div>
