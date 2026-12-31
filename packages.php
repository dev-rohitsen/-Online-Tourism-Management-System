<?php
$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $like = '%' . $q . '%';
    $packages = $conn->fetchAll(
        'SELECT * FROM packages WHERE status = 1 AND (title LIKE ? OR tour_location LIKE ? OR description LIKE ?) ORDER BY id DESC',
        [$like, $like, $like]
    );
} else {
    $packages = $conn->fetchAll('SELECT * FROM packages WHERE status = 1 ORDER BY RANDOM()');
}
?>
<section class="page-section bg-dark" id="home">
	<div class="container">
		<h2 class="text-center">Tour Packages</h2>
		<div class="d-flex w-100 justify-content-center">
			<hr class="border-warning" style="border:3px solid" width="15%">
		</div>
		<form method="get" action="./" class="mb-4">
			<input type="hidden" name="page" value="packages">
			<div class="input-group">
				<input type="search" name="q" class="form-control" placeholder="Search tour packages or destinations..." value="<?php echo e($q) ?>">
				<div class="input-group-append">
					<button class="btn btn-warning" type="submit"><i class="fa fa-search"></i> Search</button>
					<?php if ($q !== ''): ?>
					<a href="./?page=packages" class="btn btn-secondary">Clear</a>
					<?php endif; ?>
				</div>
			</div>
		</form>
		<div class="w-100">
			<?php if (empty($packages)): ?>
			<div class="alert alert-light text-center">No tour packages matched your search.</div>
			<?php endif; ?>
			<?php foreach ($packages as $row):
				$cover = '';
				$pkgId = (int) $row['id'];
				$pkgDir = base_app . 'uploads/package_' . $pkgId;
				if (is_dir($pkgDir)) {
					$imgs = array_values(array_diff(scandir($pkgDir) ?: [], ['.', '..']));
					if (isset($imgs[0])) {
						$cover = 'uploads/package_' . $pkgId . '/' . $imgs[0];
					}
				}
				$plainDesc = strip_tags(html_entity_decode(stripslashes((string) $row['description']), ENT_QUOTES, 'UTF-8'));
				$ratingRow = $conn->fetchOne(
					'SELECT COUNT(*) AS cnt, COALESCE(AVG(rate), 0) AS avg_rate FROM rate_review WHERE package_id = ?',
					[$pkgId]
				);
				$rate = (int) round((float) ($ratingRow['avg_rate'] ?? 0));
			?>
			<div class="card d-flex w-100 rounded-0 mb-3 package-item">
				<img class="card-img-top" src="<?php echo e(validate_image($cover)) ?>" alt="<?php echo e($row['title']) ?>" height="200rem" style="object-fit:cover">
				<div class="card-body">
					<h5 class="card-title truncate-1"><?php echo e($row['title']) ?></h5>
					<div class="w-100 d-flex justify-content-start">
						<div class="stars stars-small">
							<?php for ($s = 5; $s >= 1; $s--): ?>
							<input disabled class="star star-<?php echo $s ?>" id="pkg-star-<?php echo $pkgId ?>-<?php echo $s ?>" type="radio" name="star_pkg_<?php echo $pkgId ?>" <?php echo $rate === $s ? 'checked' : '' ?>/>
							<label class="star star-<?php echo $s ?>" for="pkg-star-<?php echo $pkgId ?>-<?php echo $s ?>"></label>
							<?php endfor; ?>
						</div>
					</div>
					<p class="card-text truncate"><?php echo e($plainDesc) ?></p>
					<div class="w-100 d-flex justify-content-between">
						<span class="rounded-0 btn btn-flat btn-sm btn-primary"><i class="fa fa-tag"></i> <?php echo number_format((float) $row['cost'], 2) ?></span>
						<a href="./?page=view_package&id=<?php echo $pkgId ?>" class="btn btn-sm btn-flat btn-warning">View Package <i class="fa fa-arrow-right"></i></a>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
