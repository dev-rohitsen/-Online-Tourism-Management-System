<?php
require_once '../../config.php';
tms_require_admin_page();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$booking = $conn->fetchOne(
    "SELECT b.*, p.title, p.description, (u.firstname || ' ' || u.lastname) AS name FROM book_list b INNER JOIN packages p ON p.id = b.package_id INNER JOIN users u ON u.id = b.user_id WHERE b.id = ? LIMIT 1",
    [$id]
);

if (!$booking) {
    echo '<div class="alert alert-danger">Booking record not found.</div>';
    exit;
}

$title = (string) $booking['title'];
$description = strip_tags(html_entity_decode(stripslashes((string) $booking['description']), ENT_QUOTES, 'UTF-8'));
$name = (string) $booking['name'];
$schedule = (string) $booking['schedule'];
$status = (int) $booking['status'];
?>
<style>
    #uni_modal .modal-content>.modal-footer{
        display:none;
    }
</style>
<p><b>Customer:</b> <?php echo e($name) ?></p>
<p><b>Package:</b> <?php echo e($title) ?></p>
<p><b>Details:</b> <span class="truncate"><?php echo e($description) ?></span></p>
<p><b>Schedule:</b> <?php echo e(date('F d, Y', strtotime($schedule))) ?></p>
<form action="" id="book-status">
    <input type="hidden" name="id" value="<?php echo $id ?>">
    <div class="form-group">
        <label for="status" class="control-label">Status</label>
        <select name="status" id="status" class="select custom-select">
            <option value="0" <?php echo $status === 0 ? 'selected' : '' ?>>Pending</option>
            <option value="1" <?php echo $status === 1 ? 'selected' : '' ?>>Confirmed</option>
            <option value="2" <?php echo $status === 2 ? 'selected' : '' ?>>Cancelled</option>
            <option value="3" <?php echo $status === 3 ? 'selected' : '' ?>>Done</option>
        </select>
    </div>
</form>

<div class="modal-footer">
    <button type="button" class="btn btn-primary" id="submit" onclick="$('#uni_modal form').submit()">Update</button>
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
</div>

<script>
$(function(){
    $('#book-status').submit(function(e){
        e.preventDefault();
        start_loader();
        $.ajax({
            url: _base_url_ + "classes/Master.php?f=update_book_status",
            method: "POST",
            data: $(this).serialize(),
            dataType: "json",
            error: function(err){
                console.log(err);
                alert_toast("An error occurred", 'error');
                end_loader();
            },
            success: function(resp){
                if (typeof resp === 'object' && resp.status === 'success') {
                    location.reload();
                } else {
                    alert_toast((resp && resp.msg) ? resp.msg : "An error occurred", 'error');
                    end_loader();
                }
            }
        });
    });
});
</script>
