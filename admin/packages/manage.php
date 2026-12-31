<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    $pkg = $conn->fetchOne('SELECT * FROM packages WHERE id = ? LIMIT 1', [$id]);
    if ($pkg) {
        $title = $pkg['title'];
        $tour_location = $pkg['tour_location'];
        $cost = $pkg['cost'];
        $description = $pkg['description'];
        $status = (int) $pkg['status'];
        $upload_path = $pkg['upload_path'];
    } else {
        $id = 0;
    }
}
?>
<div class="card card-outline card-info">
	<div class="card-header">
		<h3 class="card-title"><?php echo $id > 0 ? 'Update Package' : 'Create New Package' ?></h3>
	</div>
	<div class="card-body">
		<form action="" id="package-form">
			<input type="hidden" name="id" value="<?php echo $id > 0 ? $id : '' ?>">
			<div class="form-group">
				<label for="title" class="control-label">Package Title</label>
                <textarea name="title" id="title" cols="30" rows="2" class="form-control form no-resize" required><?php echo isset($title) ? e($title) : '' ?></textarea>
			</div>
            <div class="form-group">
				<label for="tour_location" class="control-label">Tour Location</label>
                <textarea name="tour_location" id="tour_location" cols="30" rows="2" class="form-control form no-resize" required><?php echo isset($tour_location) ? e($tour_location) : '' ?></textarea>
			</div>
            <div class="form-group">
				<label for="cost" class="control-label">Price</label>
                <input type="number" step="any" min="0" class="form form-control" id="cost" name="cost" value="<?php echo isset($cost) ? e($cost) : '0' ?>" required>
			</div>
            <div class="form-group">
				<label for="description" class="control-label">Description</label>
                <textarea name="description" id="description" cols="30" rows="2" class="form-control form no-resize summernote"><?php echo isset($description) ? e(html_entity_decode(stripslashes((string) $description), ENT_QUOTES, 'UTF-8')) : '' ?></textarea>
			</div>
            <div class="form-group">
				<label for="status" class="control-label">Status</label>
                <select name="status" id="status" class="custom-select">
                    <option value="1" <?php echo (!isset($status) || $status === 1) ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?php echo (isset($status) && $status === 0) ? 'selected' : '' ?>>Inactive</option>
                </select>
			</div>
            <div class="form-group">
				<label for="customFile" class="control-label">Images</label>
				<div class="custom-file">
	              <input type="file" class="custom-file-input rounded-circle" id="customFile" name="img[]" multiple accept="image/*" onchange="displayImg(this,$(this))">
	              <label class="custom-file-label" for="customFile">Choose file</label>
	            </div>
			</div>
            <?php if (isset($upload_path) && $upload_path !== '' && is_dir(base_app . $upload_path)): ?>
            <?php
                $files = scandir(base_app . $upload_path) ?: [];
                foreach ($files as $img):
                    if ($img === '.' || $img === '..') {
                        continue;
                    }
                    $relImg = trim((string) $upload_path, '/') . '/' . $img;
            ?>
                <div class="d-flex w-100 align-items-center img-item mb-2">
                    <span><img src="<?php echo e(base_url . $relImg) ?>" width="150px" height="100px" style="object-fit:cover;" class="img-thumbnail" alt="Package image"></span>
                    <span class="ml-4"><button class="btn btn-sm btn-default text-danger rem_img" type="button" data-path="<?php echo e($relImg) ?>"><i class="fa fa-trash"></i></button></span>
                </div>
            <?php endforeach; ?>
            <?php endif; ?>
		</form>
	</div>
	<div class="card-footer">
		<button class="btn btn-flat btn-primary" form="package-form">Save</button>
		<a class="btn btn-flat btn-default" href="?page=packages">Cancel</a>
	</div>
</div>
<script>
function displayImg(input, _this) {
    var fnames = [];
    Object.keys(input.files).map(function(k){
        fnames.push(input.files[k].name);
    });
    _this.siblings('.custom-file-label').html(fnames.join(', '));
}
function delete_img($path){
    start_loader();
    $.ajax({
        url: _base_url_ + 'classes/Master.php?f=delete_p_img',
        data: {path: $path},
        method: 'POST',
        dataType: "json",
        error: function(err){
            console.log(err);
            alert_toast("An error occurred while deleting the image", "error");
            end_loader();
        },
        success: function(resp){
            $('.modal').modal('hide');
            if (typeof resp === 'object' && resp.status === 'success') {
                $('[data-path="' + $path + '"]').closest('.img-item').hide('slow', function(){
                    $(this).remove();
                });
                alert_toast("Image Successfully Deleted", "success");
            } else {
                alert_toast((resp && resp.error) ? resp.error : "An error occurred while deleting the image", "error");
            }
            end_loader();
        }
    });
}
$(document).ready(function(){
    $('.rem_img').click(function(){
        _conf("Are you sure to delete this image permanently?", 'delete_img', [JSON.stringify($(this).attr('data-path'))]);
    });
    $('#package-form').submit(function(e){
        e.preventDefault();
        $('.err-msg').remove();
        start_loader();
        $.ajax({
            url: _base_url_ + "classes/Master.php?f=save_package",
            data: new FormData($(this)[0]),
            cache: false,
            contentType: false,
            processData: false,
            method: 'POST',
            dataType: 'json',
            error: function(err){
                console.log(err);
                alert_toast("An error occurred", 'error');
                end_loader();
            },
            success: function(resp){
                if (typeof resp === 'object' && resp.status === 'success') {
                    location.href = "./?page=packages";
                } else {
                    alert_toast((resp && resp.msg) ? resp.msg : "An error occurred", 'error');
                    end_loader();
                }
            }
        });
    });

    $('.summernote').summernote({
        height: 200,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
            ['fontname', ['fontname']],
            ['fontsize', ['fontsize']],
            ['color', ['color']],
            ['para', ['ol', 'ul', 'paragraph', 'height']],
            ['table', ['table']],
            ['view', ['undo', 'redo', 'fullscreen', 'codeview', 'help']]
        ]
    });
});
</script>
