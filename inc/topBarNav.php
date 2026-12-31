<nav class="navbar navbar-expand-lg navbar-dark fixed-top navbar-shrink" id="mainNav">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo e(base_url) ?>"><span class="text-warning"><?php echo e($_settings->info('short_name') ?: 'Tourism') ?></span></a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation">
            Menu
            <i class="fas fa-bars ms-1"></i>
        </button>
        <div class="collapse navbar-collapse" id="navbarResponsive">
            <ul class="navbar-nav text-uppercase ms-auto py-4 py-lg-0">
                <li class="nav-item"><a class="nav-link" href="./">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="./?page=packages">Packages</a></li>
                <li class="nav-item"><a class="nav-link" href="./#about">About</a></li>
                <li class="nav-item"><a class="nav-link" href="./#contact">Contact</a></li>
                <?php if (tms_is_logged_in()): ?>
                  <?php if (tms_is_admin()): ?>
                  <li class="nav-item"><a class="nav-link" href="./admin/"><i class="fa fa-tachometer-alt"></i> Admin</a></li>
                  <?php else: ?>
                  <li class="nav-item"><a class="nav-link" href="./?page=my_account"><i class="fa fa-user"></i> Hi, <?php echo e($_settings->userdata('firstname')) ?>!</a></li>
                  <?php endif; ?>
                  <li class="nav-item"><a class="nav-link" href="logout.php" title="Logout"><i class="fa fa-sign-out-alt"></i></a></li>
                <?php else: ?>
                  <li class="nav-item"><a class="nav-link" href="javascript:void(0)" id="login_btn">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<script>
$(function(){
  $('#login_btn').click(function(){
    uni_modal("", "login.php", "large");
  });
  $('#navbarResponsive').on('show.bs.collapse', function(){
    $('#mainNav').addClass('navbar-shrink');
  });
  $('#navbarResponsive').on('hidden.bs.collapse', function(){
    if ($('body').offset().top === 0) {
      $('#mainNav').removeClass('navbar-shrink');
    }
  });
});
</script>
