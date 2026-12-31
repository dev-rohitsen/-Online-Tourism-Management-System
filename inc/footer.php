<script>
  $(document).ready(function(){
    $('#p_use').click(function(){
      uni_modal("Privacy Policy","policy.php","mid-large");
    });
    window.viewer_modal = function($src = ''){
      start_loader();
      var parts = $src.split('.');
      var ext = parts[parts.length - 1].toLowerCase();
      var view = (ext === 'mp4')
        ? $("<video controls autoplay></video>").attr('src', $src)
        : $("<img>").attr('src', $src);
      $('#viewer_modal .modal-content video,#viewer_modal .modal-content img').remove();
      $('#viewer_modal .modal-content').append(view);
      $('#viewer_modal').modal({
        show: true,
        backdrop: 'static',
        keyboard: false,
        focus: true
      });
      end_loader();
    };
    window.uni_modal = function($title = '', $url = '', $size = ''){
      start_loader();
      $.ajax({
        url: $url,
        error: function(err){
          console.log(err);
          end_loader();
          alert_toast("An error occurred", 'error');
        },
        success: function(resp){
          if (resp) {
            $('#uni_modal .modal-title').html($title);
            $('#uni_modal .modal-body').html(resp);
            if ($size !== '') {
              $('#uni_modal .modal-dialog').attr('class', 'modal-dialog ' + $size + ' modal-dialog-centered');
            } else {
              $('#uni_modal .modal-dialog').attr('class', 'modal-dialog modal-md modal-dialog-centered');
            }
            $('#uni_modal').modal({
              show: true,
              backdrop: 'static',
              keyboard: false,
              focus: true
            });
          }
          end_loader();
        }
      });
    };
    window._conf = function($msg = '', $func = '', $params = []){
      $('#confirm_modal #confirm').attr('onclick', $func + "(" + $params.join(',') + ")");
      $('#confirm_modal .modal-body').html($msg);
      $('#confirm_modal').modal('show');
    };
  });
</script>
<footer class="footer py-4">
	<div class="container">
		<div class="row align-items-center">
			<div class="col-lg-4 text-lg-start">Copyright &copy; <?php echo e($_settings->info('short_name') ?: 'TMS') ?> <?php echo date('Y') ?></div>
			<div class="col-lg-4 my-3 my-lg-0">
				<a class="btn btn-dark btn-social mx-2" href="#!"><i class="fab fa-twitter"></i></a>
				<a class="btn btn-dark btn-social mx-2" href="#!"><i class="fab fa-facebook-f"></i></a>
				<a class="btn btn-dark btn-social mx-2" href="#!"><i class="fab fa-linkedin-in"></i></a>
			</div>
			<div class="col-lg-4 text-lg-end">
				<a class="link-dark text-decoration-none me-3" href="javascript:void(0)" id="p_use">Privacy Policy</a>
			</div>
		</div>
	</div>
</footer>
<script>
  $.widget.bridge('uibutton', $.ui.button);
</script>
<script src="<?php echo e(base_url) ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/chart.js/Chart.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/sparklines/sparkline.js"></script>
<script src="<?php echo e(base_url) ?>plugins/select2/js/select2.full.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/jqvmap/jquery.vmap.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/jqvmap/maps/jquery.vmap.usa.js"></script>
<script src="<?php echo e(base_url) ?>plugins/jquery-knob/jquery.knob.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/moment/moment.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/daterangepicker/daterangepicker.js"></script>
<script src="<?php echo e(base_url) ?>plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/summernote/summernote-bs4.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/datatables/jquery.dataTables.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="<?php echo e(base_url) ?>plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="<?php echo e(base_url) ?>dist/js/adminlte.js"></script>
