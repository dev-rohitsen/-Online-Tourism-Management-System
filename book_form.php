<?php
require_once 'config.php';
if (!tms_is_logged_in()) {
    http_response_code(401);
    echo '<div class="alert alert-warning">Please login first to book a package.</div>';
    exit;
}

$bookingId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$packageId = isset($_GET['package_id']) ? (int) $_GET['package_id'] : 0;
$schedule = '';

if ($bookingId > 0) {
    $booking = $conn->fetchOne(
        'SELECT id, package_id, schedule, status FROM book_list WHERE id = ? AND user_id = ? LIMIT 1',
        [$bookingId, tms_current_user_id()]
    );
    if (!$booking || (int) $booking['status'] !== 0) {
        echo '<div class="alert alert-danger">Only pending bookings can be edited.</div>';
        exit;
    }
    $packageId = (int) $booking['package_id'];
    $schedule = (string) $booking['schedule'];
}
?>
<div class="container-fluid">
    <form action="" id="book-form">
        <?php if ($bookingId > 0): ?>
        <input name="id" type="hidden" value="<?php echo $bookingId ?>">
        <?php endif; ?>
        <input name="package_id" type="hidden" value="<?php echo $packageId ?>">
        <div class="form-group">
            <label for="schedule" class="control-label">Preferred Tour Date</label>
            <input type="date" id="schedule" class="form form-control" required name="schedule" min="<?php echo date('Y-m-d') ?>" value="<?php echo e($schedule) ?>">
        </div>
    </form>
</div>
<script>
$(function(){
    $('#book-form').submit(function(e){
        e.preventDefault();
        start_loader();
        $.ajax({
            url: _base_url_ + "classes/Master.php?f=book_tour",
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
                    alert_toast("Booking saved successfully.", 'success');
                    $('.modal').modal('hide');
                    if (location.search.indexOf('my_account') !== -1) {
                        setTimeout(function(){ location.reload(); }, 1000);
                    }
                } else {
                    alert_toast((resp && resp.msg) ? resp.msg : "An error occurred", 'error');
                }
                end_loader();
            }
        });
    });
});
</script>
