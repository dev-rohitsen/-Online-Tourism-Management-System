<?php
require_once 'config.php';
if (!tms_is_logged_in()) {
    http_response_code(401);
    echo '<div class="alert alert-warning">Please login first.</div>';
    exit;
}
$packageId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
?>
<style>
    #uni_modal .modal-content>.modal-footer{
        display:none;
    }
</style>
<div class="container-fluid">
    <form action="" id="rate-review">
        <input name="package_id" type="hidden" value="<?php echo $packageId ?>">
        <div class="form-group">
            <label for="" class="control-label">Rate</label>
            <div class="stars">
                <input value="5" class="star star-5" id="rr-star-5" type="radio" name="rate" /> <label class="star star-5" for="rr-star-5"></label>
                <input value="4" class="star star-4" id="rr-star-4" type="radio" name="rate" /> <label class="star star-4" for="rr-star-4"></label>
                <input value="3" class="star star-3" id="rr-star-3" type="radio" name="rate" /> <label class="star star-3" for="rr-star-3"></label>
                <input value="2" class="star star-2" id="rr-star-2" type="radio" name="rate" /> <label class="star star-2" for="rr-star-2"></label>
                <input value="1" class="star star-1" id="rr-star-1" type="radio" name="rate" checked/> <label class="star star-1" for="rr-star-1"></label>
            </div>
        </div>
        <div class="form-group">
            <label for="review" class="control-label">Feedback</label>
            <textarea name="review" id="review" cols="30" rows="10" class="form form-control summernote"></textarea>
        </div>
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-primary" id="submit" onclick="$('#uni_modal form').submit()">Submit</button>
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
</div>
<script>
$(function(){
    $('#rate-review').submit(function(e){
        e.preventDefault();
        start_loader();
        $.ajax({
            url: _base_url_ + "classes/Master.php?f=rate_review",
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
                    alert_toast("Rate and Review successfully submitted.", 'success');
                    setTimeout(function(){ location.reload(); }, 1500);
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
