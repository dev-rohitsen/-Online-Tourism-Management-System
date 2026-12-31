<?php
require_once '../../config.php';
tms_require_admin_page();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$inquiry = $conn->fetchOne('SELECT * FROM inquiry WHERE id = ? LIMIT 1', [$id]);
if (!$inquiry) {
    echo '<div class="alert alert-danger">Inquiry not found.</div>';
    exit;
}

if ((int) $inquiry['status'] === 0) {
    $conn->execute('UPDATE inquiry SET status = 1 WHERE id = ?', [$id]);
}
?>
<style>
    #uni_modal .modal-content>.modal-footer{
        display:none;
    }
</style>
<p><b>Inquirer:</b> <?php echo e(ucwords((string) $inquiry['name'])) ?></p>
<p><b>Inquirer's Email:</b> <?php echo e($inquiry['email']) ?></p>
<p><b>Subject:</b> <?php echo e($inquiry['subject']) ?></p>
<p><b>Message:</b></p>
<div><?php echo nl2br(e($inquiry['message'])) ?></div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
</div>
