<?php
if (!tms_is_logged_in()) {
    redirect('./');
}
?>
<section class="page-section">
    <div class="container">
        <div class="w-100 justify-content-between d-flex">
            <h4><b>Update Account Details</b></h4>
            <a href="./?page=my_account" class="btn btn-primary btn-flat"><div class="fa fa-angle-left"></div> Back to Booking List</a>
        </div>
        <hr class="border-warning">
        <div class="col-md-6">
            <form action="" id="update_account">
                <div class="form-group">
                    <label for="firstname" class="control-label">Firstname</label>
                    <input type="text" name="firstname" class="form-control form" value="<?php echo e($_settings->userdata('firstname')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="lastname" class="control-label">Lastname</label>
                    <input type="text" name="lastname" class="form-control form" value="<?php echo e($_settings->userdata('lastname')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="username" class="control-label">Username</label>
                    <input type="text" name="username" class="form-control form" value="<?php echo e($_settings->userdata('username')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="password" class="control-label">New Password</label>
                    <input type="password" name="password" class="form-control form" value="" placeholder="(Enter value to change password)">
                </div>
                <div class="form-group">
                    <label for="cpassword" class="control-label">Current Password</label>
                    <input type="password" name="cpassword" class="form-control form" value="" placeholder="(Enter value to change password)">
                </div>
                <div class="form-group d-flex justify-content-end">
                    <button class="btn btn-primary btn-flat">Update</button>
                </div>
            </form>
        </div>
    </div>
</section>
<script>
$(function(){
    $('#update_account [name="password"],#update_account [name="cpassword"]').on('input', function(){
        var hasPwd = $('#update_account [name="password"]').val() !== '' || $('#update_account [name="cpassword"]').val() !== '';
        $('#update_account [name="password"],#update_account [name="cpassword"]').attr('required', hasPwd);
    });
    $('#update_account').submit(function(e){
        e.preventDefault();
        start_loader();
        $('.err-msg').remove();
        $.ajax({
            url: _base_url_ + "classes/Master.php?f=update_account",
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
                    alert_toast("Account successfully updated", 'success');
                    $('#update_account [name="password"],#update_account [name="cpassword"]').attr('required', false).val('');
                } else if (resp && resp.status === 'failed' && resp.msg) {
                    var _err_el = $('<div>').addClass("alert alert-danger err-msg").text(resp.msg);
                    $('#update_account').prepend(_err_el);
                } else {
                    alert_toast("An error occurred", 'error');
                }
                end_loader();
            }
        });
    });
});
</script>
