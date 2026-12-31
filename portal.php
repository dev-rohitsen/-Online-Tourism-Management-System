<style>
	header.masthead{
		background-image: url('<?php echo e(validate_image($_settings->info('cover'))) ?>') !important;
	}
	header.masthead .container{
		background:#0000006b;
	}
</style>
<!-- Masthead-->
<header class="masthead">
	<div class="container">
		<div class="masthead-subheading">Welcome To <?php echo e($_settings->info('short_name') ?: 'TMS') ?></div>
		<div class="masthead-heading text-uppercase">Explore our Tour Packages</div>
		<a class="btn btn-primary btn-xl text-uppercase" href="#home">View Tours</a>
	</div>
</header>
<!-- Tour Packages -->
<section class="page-section bg-dark" id="home">
	<div class="container">
		<h2 class="text-center">Tour Packages</h2>
		<div class="d-flex w-100 justify-content-center">
			<hr class="border-warning" style="border:3px solid" width="15%">
		</div>
		<div class="row">
			<?php
			$packages = $conn->fetchAll('SELECT * FROM packages WHERE status = 1 ORDER BY RANDOM() LIMIT 3');
			foreach ($packages as $row):
				$cover = '';
				$pkgDir = base_app . 'uploads/package_' . (int) $row['id'];
				if (is_dir($pkgDir)) {
					$imgs = array_values(array_diff(scandir($pkgDir) ?: [], ['.', '..']));
					if (isset($imgs[0])) {
						$cover = 'uploads/package_' . (int) $row['id'] . '/' . $imgs[0];
					}
				}
				$plainDesc = strip_tags(html_entity_decode(stripslashes((string) $row['description']), ENT_QUOTES, 'UTF-8'));

				$ratingRow = $conn->fetchOne(
					'SELECT COUNT(*) AS cnt, COALESCE(AVG(rate), 0) AS avg_rate FROM rate_review WHERE package_id = ?',
					[(int) $row['id']]
				);
				$rate = (int) round((float) ($ratingRow['avg_rate'] ?? 0));
				$pkgId = (int) $row['id'];
			?>
			<div class="col-md-4 p-4">
				<div class="card w-100 rounded-0">
					<img class="card-img-top" src="<?php echo e(validate_image($cover)) ?>" alt="<?php echo e($row['title']) ?>" height="200rem" style="object-fit:cover">
					<div class="card-body">
						<h5 class="card-title truncate-1 w-100"><?php echo e($row['title']) ?></h5><br>
						<div class="w-100 d-flex justify-content-start">
							<div class="stars stars-small">
								<?php for ($s = 5; $s >= 1; $s--): ?>
								<input disabled class="star star-<?php echo $s ?>" id="portal-star-<?php echo $pkgId ?>-<?php echo $s ?>" type="radio" name="star_portal_<?php echo $pkgId ?>" <?php echo $rate === $s ? 'checked' : '' ?>/>
								<label class="star star-<?php echo $s ?>" for="portal-star-<?php echo $pkgId ?>-<?php echo $s ?>"></label>
								<?php endfor; ?>
							</div>
						</div>
						<p class="card-text truncate"><?php echo e($plainDesc) ?></p>
						<div class="w-100 d-flex justify-content-end">
							<a href="./?page=view_package&id=<?php echo $pkgId ?>" class="btn btn-sm btn-flat btn-warning">View Package <i class="fa fa-arrow-right"></i></a>
						</div>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
		<div class="d-flex w-100 justify-content-end">
			<a href="./?page=packages" class="btn btn-flat btn-warning mr-4">Explore Package <i class="fa fa-arrow-right"></i></a>
		</div>
	</div>
</section>
<!-- About-->
<section class="page-section" id="about">
	<div class="container">
		<div class="text-center">
			<h2 class="section-heading text-uppercase">About Us</h2>
		</div>
		<div>
			<div class="card w-100">
				<div class="card-body">
					<?php echo is_file(base_app . 'about.html') ? tms_sanitize_rich_html((string) file_get_contents(base_app . 'about.html')) : '' ?>
				</div>
			</div>
		</div>
	</div>
</section>
<!-- Contact-->
<section class="page-section" id="contact">
	<div class="container">
		<div class="text-center">
			<h2 class="section-heading text-uppercase">Contact Us</h2>
			<h3 class="section-subheading text-muted">Send us a message for inquiries.</h3>
		</div>
		<form id="contactForm">
			<div class="row align-items-stretch mb-5">
				<div class="col-md-6">
					<div class="form-group">
						<input class="form-control" id="name" name="name" type="text" placeholder="Your Name *" required />
					</div>
					<div class="form-group">
						<input class="form-control" id="email" name="email" type="email" placeholder="Your Email *" required />
					</div>
					<div class="form-group mb-md-0">
						<input class="form-control" id="subject" name="subject" type="text" placeholder="Subject *" required />
					</div>
				</div>
				<div class="col-md-6">
					<div class="form-group form-group-textarea mb-md-0">
						<textarea class="form-control" id="message" name="message" placeholder="Your Message *" required></textarea>
					</div>
				</div>
			</div>
			<div class="text-center"><button class="btn btn-primary btn-xl text-uppercase" id="submitButton" type="submit">Send Message</button></div>
		</form>
	</div>
</section>
<script>
$(function(){
	$('#contactForm').submit(function(e){
		e.preventDefault();
		start_loader();
		$.ajax({
			url: _base_url_ + "classes/Master.php?f=save_inquiry",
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
					alert_toast("Inquiry sent", 'success');
					$('#contactForm').get(0).reset();
				} else {
					alert_toast((resp && resp.msg) ? resp.msg : "An error occurred", 'error');
				}
				end_loader();
			}
		});
	});
});
</script>
