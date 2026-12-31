<?php if ($_settings->chk_flashdata('success')): ?>
<script>
	alert_toast(<?php echo json_encode($_settings->flashdata('success')) ?>, 'success');
</script>
<?php endif; ?>
<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Bookings</h3>
	</div>
	<div class="card-body">
        <div class="container-fluid">
        <table class="table table-striped text-dark">
            <colgroup>
                <col width="5%">
                <col width="15%">
                <col width="20%">
                <col width="25%">
                <col width="15%">
                <col width="10%">
                <col width="10%">
            </colgroup>
            <thead>
                <tr>
                    <th>#</th>
                    <th>DateTime</th>
                    <th>User</th>
                    <th>Package</th>
                    <th>Schedule</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                $rows = $conn->fetchAll(
                    "SELECT b.*, p.title, (u.firstname || ' ' || u.lastname) AS name FROM book_list b INNER JOIN packages p ON p.id = b.package_id INNER JOIN users u ON u.id = b.user_id ORDER BY b.date_created DESC, b.id DESC"
                );
                foreach ($rows as $row):
                    $status = (int) $row['status'];
                ?>
                <tr>
                    <td><?php echo $i++ ?></td>
                    <td><?php echo e(date('Y-m-d H:i', strtotime((string) $row['date_created']))) ?></td>
                    <td><?php echo e($row['name']) ?></td>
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
                        <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                            Action
                            <span class="sr-only">Toggle Dropdown</span>
                        </button>
                        <div class="dropdown-menu" role="menu">
                            <a class="dropdown-item view_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id'] ?>"><span class="fa fa-file text-primary"></span> View</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
		</div>
	</div>
</div>
<script>
$(document).ready(function(){
	$('.delete_data').click(function(){
		_conf("Are you sure to delete this booking permanently?", "delete_booking", [$(this).attr('data-id')]);
	});
    $('.view_data').click(function(){
        uni_modal("Booking Information", "books/view.php?id=" + $(this).attr('data-id'));
    });
	$('.table').dataTable();
});
function delete_booking($id){
	start_loader();
	$.ajax({
		url: _base_url_ + "classes/Master.php?f=delete_booking",
		method: "POST",
		data: {id: $id},
		dataType: "json",
		error: function(err){
			console.log(err);
			alert_toast("An error occurred.", 'error');
			end_loader();
		},
		success: function(resp){
			if (typeof resp === 'object' && resp.status === 'success') {
				location.reload();
			} else {
				alert_toast("An error occurred.", 'error');
				end_loader();
			}
		}
	});
}
</script>
