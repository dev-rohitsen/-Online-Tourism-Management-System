<?php
if (!tms_is_logged_in()) {
    redirect('./');
}
$userId = tms_current_user_id();
?>
<section class="page-section">
    <div class="container">
        <div class="w-100 justify-content-between d-flex">
            <h4><b>Booked Packages</b></h4>
            <a href="./?page=edit_account" class="btn btn-primary btn-flat"><div class="fa fa-user-cog"></div> Manage Account</a>
        </div>
        <hr class="border-warning">
        <table class="table table-striped text-dark">
            <colgroup>
                <col width="5%">
                <col width="15%">
                <col width="30%">
                <col width="20%">
                <col width="15%">
                <col width="15%">
            </colgroup>
            <thead>
                <tr>
                    <th>#</th>
                    <th>DateTime</th>
                    <th>Package</th>
                    <th>Schedule</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                $bookings = $conn->fetchAll(
                    'SELECT b.*, p.title FROM book_list b INNER JOIN packages p ON p.id = b.package_id WHERE b.user_id = ? ORDER BY b.date_created DESC, b.id DESC',
                    [$userId]
                );
                foreach ($bookings as $row):
                    $reviewExists = $conn->fetchOne(
                        'SELECT id FROM rate_review WHERE package_id = ? AND user_id = ? LIMIT 1',
                        [(int) $row['package_id'], $userId]
                    );
                    $status = (int) $row['status'];
                ?>
                <tr>
                    <td><?php echo $i++ ?></td>
                    <td><?php echo e(date('Y-m-d H:i', strtotime((string) $row['date_created']))) ?></td>
                    <td><?php echo e($row['title']) ?></td>
                    <td><?php echo e(date('Y-m-d', strtotime((string) $row['schedule']))) ?></td>
                    <td class="text-center">
                        <?php if ($status === 0): ?>
                            <span class="badge badge-warning">Pending</span>
                        <?php elseif ($status === 1): ?>
                            <span class="badge badge-primary">Confirmed</span>
                        <?php elseif ($status === 2): ?>
                            <span class="badge badge-danger">Cancelled</span>
                        <?php elseif ($status === 3): ?>
                            <span class="badge badge-success">Done</span>
                        <?php endif; ?>
                    </td>
                    <td align="center">
                        <button type="button" class="btn btn-flat btn-default border btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                            Action
                            <span class="sr-only">Toggle Dropdown</span>
                        </button>
                        <div class="dropdown-menu" role="menu">
                            <?php if ($status === 0): ?>
                            <a class="dropdown-item edit_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id'] ?>">Edit</a>
                            <?php endif; ?>
                            <?php if ($status === 3 && !$reviewExists): ?>
                            <a class="dropdown-item submit_review" href="javascript:void(0)" data-id="<?php echo (int) $row['package_id'] ?>">Submit Review</a>
                            <?php endif; ?>
                            <?php if (in_array($status, [0, 1], true)): ?>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item cancel_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id'] ?>">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<script>
function cancel_book($id){
    start_loader();
    $.ajax({
        url: _base_url_ + "classes/Master.php?f=update_book_status",
        method: "POST",
        data: {id: $id, status: 2},
        dataType: "json",
        error: function(err){
            console.log(err);
            alert_toast("An error occurred", 'error');
            end_loader();
        },
        success: function(resp){
            if (typeof resp === 'object' && resp.status === 'success') {
                alert_toast("Booking cancelled successfully", 'success');
                setTimeout(function(){ location.reload(); }, 1500);
            } else {
                alert_toast((resp && resp.msg) ? resp.msg : "An error occurred", 'error');
            }
            end_loader();
        }
    });
}
$(function(){
    $('.edit_data').click(function(){
        uni_modal("Update Booking Schedule", "book_form.php?id=" + $(this).data('id'));
    });
    $('.cancel_data').click(function(){
        _conf("Are you sure to cancel this booking?", "cancel_book", [$(this).data('id')]);
    });
    $('.submit_review').click(function(){
        uni_modal("Rate & Feedback", "./rate_review.php?id=" + $(this).data('id'), 'mid-large');
    });
    $('table').dataTable();
});
</script>
