<?php
$pkgCount = (int) (($conn->fetchOne('SELECT COUNT(*) AS c FROM packages')['c'] ?? 0));
$bookCount = (int) (($conn->fetchOne('SELECT COUNT(*) AS c FROM book_list')['c'] ?? 0));
$pendingBookCount = (int) (($conn->fetchOne('SELECT COUNT(*) AS c FROM book_list WHERE status = 0')['c'] ?? 0));
$unreadInqCount = (int) (($conn->fetchOne('SELECT COUNT(*) AS c FROM inquiry WHERE status = 0')['c'] ?? 0));
$reviewCount = (int) (($conn->fetchOne('SELECT COUNT(*) AS c FROM rate_review')['c'] ?? 0));
?>
<h1>Welcome to <?php echo e($_settings->info('name') ?: 'Tourism Management System') ?></h1>
<hr>
<div class="row mb-3">
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box bg-light">
      <span class="info-box-icon bg-info elevation-1"><i class="fas fa-map-marked"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Tour Packages</span>
        <span class="info-box-number"><?php echo $pkgCount ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box bg-light">
      <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-th-list"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Bookings (<?php echo $pendingBookCount ?> Pending)</span>
        <span class="info-box-number"><?php echo $bookCount ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box bg-light">
      <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-question-circle"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Unread Inquiries</span>
        <span class="info-box-number"><?php echo $unreadInqCount ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box bg-light">
      <span class="info-box-icon bg-success elevation-1"><i class="fas fa-comment-alt"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Reviews</span>
        <span class="info-box-number"><?php echo $reviewCount ?></span>
      </div>
    </div>
  </div>
</div>
<div class="container">
  <?php
    $files = [];
    $packages = $conn->fetchAll('SELECT id FROM packages ORDER BY RANDOM()');
    foreach ($packages as $row) {
      $dir = base_app . 'uploads/package_' . (int) $row['id'];
      if (!is_dir($dir)) {
        continue;
      }
      $fopen = scandir($dir) ?: [];
      foreach ($fopen as $fname) {
        if ($fname === '.' || $fname === '..') {
          continue;
        }
        $files[] = validate_image('uploads/package_' . (int) $row['id'] . '/' . $fname);
      }
    }
    if (empty($files)) {
      $files[] = validate_image('');
    }
  ?>
  <div id="tourCarousel" class="carousel slide" data-ride="carousel" data-interval="3000">
    <div class="carousel-inner h-100">
      <?php foreach ($files as $k => $img): ?>
      <div class="carousel-item h-100 <?php echo $k === 0 ? 'active' : '' ?>">
        <img class="d-block w-100 h-100" src="<?php echo e($img) ?>" alt="Tour image">
      </div>
      <?php endforeach; ?>
    </div>
    <a class="carousel-control-prev" href="#tourCarousel" role="button" data-slide="prev">
      <span class="carousel-control-prev-icon" aria-hidden="true"></span>
      <span class="sr-only">Previous</span>
    </a>
    <a class="carousel-control-next" href="#tourCarousel" role="button" data-slide="next">
      <span class="carousel-control-next-icon" aria-hidden="true"></span>
      <span class="sr-only">Next</span>
    </a>
  </div>
</div>
