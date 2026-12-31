<?php if ($_settings->chk_flashdata('success')): ?>
<script>
	alert_toast(<?php echo json_encode($_settings->flashdata('success')) ?>, 'success');
</script>
<?php endif; ?>
<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Feedbacks</h3>
	</div>
	<div class="card-body">
        <div class="container-fluid">
        <table class="table table-striped text-dark">
            <colgroup>
                <col width="10%">
                <col width="15%">
                <col width="25%">
                <col width="10%">
                <col width="30%">
                <col width="10%">
            </colgroup>
            <thead>
                <tr>
                    <th>#</th>
                    <th>DateTime</th>
                    <th>Details</th>
                    <th>Rate</th>
                    <th>Feedback</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                $rows = $conn->fetchAll(
                    "SELECT r.*, (u.firstname || ' ' || u.lastname) AS name, p.title FROM rate_review r INNER JOIN users u ON u.id = r.user_id INNER JOIN packages p ON p.id = r.package_id ORDER BY r.date_created DESC, r.id DESC"
                );
                foreach ($rows as $row):
                    $plainReview = strip_tags(html_entity_decode(stripslashes((string) $row['review']), ENT_QUOTES, 'UTF-8'));
                ?>
                <tr>
                    <td><?php echo $i++ ?></td>
                    <td><?php echo e(date('Y-m-d H:i', strtotime((string) $row['date_created']))) ?></td>
                    <td>
                        <p class="m-0"><b>User:</b> <?php echo e(ucwords((string) $row['name'])) ?></p>
                        <p class="m-0"><b>Package:</b> <?php echo e(ucwords((string) $row['title'])) ?></p>
                    </td>
                    <td><p class="truncate-1 m-0"><?php echo (int) $row['rate'] ?> / 5</p></td>
                    <td><p class="truncate-1 m-0" title="<?php echo e($plainReview) ?>"><?php echo e($plainReview) ?></p></td>
                    <td align="center">
                        <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                            Action
                            <span class="sr-only">Toggle Dropdown</span>
                        </button>
                        <div class="dropdown-menu" role="menu">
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
		_conf("Are you sure to delete this feedback permanently?", "delete_review", [$(this).attr('data-id')]);
	});
	$('.table').dataTable();
});
function delete_review($id){
	start_loader();
	$.ajax({
		url: _base_url_ + "classes/Master.php?f=delete_review",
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
