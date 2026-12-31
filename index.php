<?php
require_once 'config.php';
$allowed_pages = ['portal', 'packages', 'view_package', 'my_account', 'edit_account'];
$requested_page = isset($_GET['page']) ? (string) $_GET['page'] : 'portal';
$page = tms_resolve_page($requested_page, $allowed_pages, 'portal');

// Enforce user login on account pages before rendering HTML
if (in_array($page, ['my_account', 'edit_account'], true) && !tms_is_logged_in()) {
    redirect('./');
}
?>
<!DOCTYPE html>
<html lang="en" class="" style="height: auto;">
<?php require_once 'inc/header.php'; ?>
<body class="hold-transition layout-top-nav">
<?php require_once 'inc/topBarNav.php'; ?>
<?php
if ($page === null || !file_exists($page . '.php')) {
    http_response_code(404);
    include '404.html';
} else {
    include $page . '.php';
}
?>
<script>
$(function(){
  if ($('header.masthead').length <= 0) {
    $('#mainNav').addClass('navbar-shrink');
  }
});
</script>
<?php require_once 'inc/footer.php'; ?>
  <div class="modal fade text-dark" id="confirm_modal" role="dialog">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Confirmation</h5>
        </div>
        <div class="modal-body">
          <div id="delete_content"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-primary" id="confirm" onclick="">Continue</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
  <div class="modal fade text-dark rounded-0" id="uni_modal" role="dialog">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
      <div class="modal-content rounded-0">
        <div class="modal-header">
          <h5 class="modal-title"></h5>
        </div>
        <div class="modal-body"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-primary" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        </div>
      </div>
    </div>
  </div>
  <div class="modal fade text-dark" id="uni_modal_right" role="dialog">
    <div class="modal-dialog modal-full-height modal-md" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span class="fa fa-arrow-right"></span>
          </button>
        </div>
        <div class="modal-body"></div>
      </div>
    </div>
  </div>
  <div class="modal fade text-dark" id="viewer_modal" role="dialog">
    <div class="modal-dialog modal-md" role="document">
      <div class="modal-content">
        <button type="button" class="btn-close" data-dismiss="modal"><span class="fa fa-times"></span></button>
        <img src="" alt="">
      </div>
    </div>
  </div>
</body>
</html>
