<?php
require_once '../config.php';
require_once 'inc/sess_auth.php';

$allowed_pages = ['home', 'packages', 'packages/manage', 'books', 'inquiries', 'review', 'system_info', 'user'];
$requested_page = isset($_GET['page']) ? (string) $_GET['page'] : 'home';
$page = tms_resolve_page($requested_page, $allowed_pages, 'home');
$pageTitle = $page !== null ? ucwords(str_replace(['/', '_'], ' ', $page)) : 'Page Not Found';
?>
<!DOCTYPE html>
<html lang="en" class="" style="height: auto;">
<?php require_once 'inc/header.php'; ?>
<body class="layout-fixed layout-footer-fixed text-sm sidebar-mini control-sidebar-slide-open layout-navbar-fixed text-dark" style="height: auto;">
<div class="wrapper">
<?php require_once 'inc/topBarNav.php'; ?>
<?php require_once 'inc/navigation.php'; ?>
  <div class="content-wrapper bg-dark" style="min-height: 567.854px;">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?php echo e($pageTitle) ?></h1>
          </div>
        </div>
      </div>
    </div>
    <section class="content text-dark">
      <div class="container-fluid">
        <?php
        if ($page === null || (!file_exists($page . '.php') && !is_dir($page))) {
            http_response_code(404);
            include '404.html';
        } elseif (is_dir($page)) {
            include $page . '/index.php';
        } else {
            include $page . '.php';
        }
        ?>
      </div>
    </section>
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
  <div class="modal fade text-dark" id="uni_modal" role="dialog">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
      <div class="modal-content">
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
  </div>
<?php require_once 'inc/footer.php'; ?>
</body>
</html>
