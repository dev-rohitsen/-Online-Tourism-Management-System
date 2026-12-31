<?php
$package = null;
$rawId = trim((string) ($_GET['id'] ?? ''));

if ($rawId !== '') {
    if (ctype_digit($rawId)) {
        $package = $conn->fetchOne('SELECT * FROM packages WHERE id = ? LIMIT 1', [(int) $rawId]);
    } elseif (preg_match('/^[a-f0-9]{32}$/i', $rawId)) {
        $allPkgs = $conn->fetchAll('SELECT * FROM packages');
        foreach ($allPkgs as $candidate) {
            if (hash_equals(strtolower($rawId), md5((string) $candidate['id']))) {
                $package = $candidate;
                break;
            }
        }
    }
}

if (!$package):
?>
<section class="page-section">
    <div class="container">
        <div class="alert alert-warning">
            <h4>Package Not Found</h4>
            <p>The tour package you requested could not be found.</p>
            <a href="./?page=packages" class="btn btn-primary btn-sm">Browse Packages</a>
        </div>
    </div>
</section>
<?php
return;
endif;

$id = (int) $package['id'];
$title = (string) $package['title'];
$tour_location = (string) $package['tour_location'];
$cost = (float) $package['cost'];
$description = (string) $package['description'];

$reviews = $conn->fetchAll(
    "SELECT r.*, (u.firstname || ' ' || u.lastname) AS name FROM rate_review r INNER JOIN users u ON r.user_id = u.id WHERE r.package_id = ? ORDER BY r.date_created DESC, r.id DESC",
    [$id]
);
$review_count = count($reviews);
$rateSum = 0;
$feed = [];
foreach ($reviews as $row) {
    $rateSum += (int) $row['rate'];
    if (!empty($row['review'])) {
        $row['review'] = tms_sanitize_rich_html((string) $row['review']);
        $feed[] = $row;
    }
}
$rate = ($rateSum > 0 && $review_count > 0) ? (int) round($rateSum / $review_count) : 0;

$files = [];
$pkgDir = base_app . 'uploads/package_' . $id;
if (is_dir($pkgDir)) {
    $ofile = scandir($pkgDir) ?: [];
    foreach ($ofile as $img) {
        if ($img === '.' || $img === '..') {
            continue;
        }
        $files[] = validate_image('uploads/package_' . $id . '/' . $img);
    }
}
if (empty($files)) {
    $files[] = validate_image('');
}
?>
<section class="page-section">
    <div class="container">
        <div class="row">
            <div class="col-md-5">
                <div id="tourCarousel" class="carousel slide" data-ride="carousel" data-interval="3000">
                    <div class="carousel-inner h-100">
                        <?php foreach ($files as $k => $img): ?>
                        <div class="carousel-item h-100 <?php echo $k === 0 ? 'active' : '' ?>">
                            <img class="d-block w-100 h-100" src="<?php echo e($img) ?>" alt="<?php echo e($title) ?>">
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
                <div class="w-100">
                    <hr class="border-warning">
                    <h5>Ratings (<?php echo $review_count ?>)</h5>
                    <div>
                        <div class="stars">
                            <?php for ($s = 5; $s >= 1; $s--): ?>
                            <input disabled class="star star-<?php echo $s ?>" id="view-star-<?php echo $s ?>" type="radio" name="star" <?php echo $rate === $s ? 'checked' : '' ?>/>
                            <label class="star star-<?php echo $s ?>" for="view-star-<?php echo $s ?>"></label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <hr>
                    <div class="w-100 d-flex justify-content-between">
                        <span class="rounded-0 btn-flat btn-sm btn-primary d-flex align-items-center justify-content-between"><i class="fa fa-tag"></i> <span class="ml-1"><?php echo number_format($cost, 2) ?></span></span>
                        <button class="btn btn-flat btn-warning" type="button" id="book">Book Now</button>
                    </div>
                </div>
            </div>
            <div class="col-md-7">
                <h3><?php echo e($title) ?></h3>
                <hr class="border-warning">
                <small class="text-muted">Location: <?php echo e($tour_location) ?></small>
                <h4>Details</h4>
                <div><?php echo tms_sanitize_rich_html($description) ?></div>
                <hr>
                <h5>Reviews (<?php echo count($feed) ?>)</h5>
                <hr class="border-primary">
                <?php if (empty($feed)): ?>
                <p class="text-muted">No reviews yet for this package.</p>
                <?php endif; ?>
                <?php foreach ($feed as $r): ?>
                <div class="w-100 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <img src="<?php echo e(validate_image('assets/img/user.jpg')) ?>" class="border mr-3 review-user-avatar" alt="User avatar">
                        <span><?php echo e($r['name']) ?></span>
                    </div>
                    <span class="text-muted"><?php echo e(date('Y-m-d H:i', strtotime((string) $r['date_created']))) ?></span>
                </div>
                <div class="w-100 review-feedback">
                    <?php echo $r['review'] ?>
                </div>
                <hr class="border-light">
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<script>
$(function(){
    $('#book').click(function(){
        if (<?php echo tms_current_user_id() ?> > 0) {
            uni_modal("Book Info", "book_form.php?package_id=<?php echo $id ?>");
        } else {
            uni_modal("", "login.php", "large");
        }
    });
});
</script>
