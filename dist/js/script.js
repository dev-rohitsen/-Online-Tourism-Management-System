function start_loader(){
	if ($('#preloader').length === 0) {
		$('body').append('<div id="preloader"><div class="loader-holder"><div></div><div></div><div></div><div></div></div></div>');
	}
}
function end_loader(){
	$('#preloader').fadeOut('fast', function() {
		$('#preloader').remove();
	});
}
window.alert_toast = function($msg = 'TEST', $bg = 'success', $pos = ''){
	var Toast = Swal.mixin({
		toast: true,
		position: $pos || 'top-end',
		showConfirmButton: false,
		timer: 5000
	});
	Toast.fire({
		icon: $bg,
		title: $msg
	});
};

// Vanilla JS safety fallback so #preloader never gets stuck
(function(){
	function hidePreloader(){
		var el = document.getElementById('preloader');
		if (el && el.parentNode) {
			el.style.display = 'none';
			el.parentNode.removeChild(el);
		}
	}
	document.addEventListener('DOMContentLoaded', function(){ setTimeout(hidePreloader, 300); });
	window.addEventListener('load', hidePreloader);
	setTimeout(hidePreloader, 3500);
})();

$(document).ready(function(){
	// Admin Login
	$('#login-frm').submit(function(e){
		e.preventDefault();
		start_loader();
		if ($('.err_msg').length > 0) {
			$('.err_msg').remove();
		}
		$.ajax({
			url: _base_url_ + 'classes/Login.php?f=login',
			method: 'POST',
			data: $(this).serialize(),
			error: function(err){
				console.log(err);
				end_loader();
			},
			success: function(resp){
				if (resp) {
					var data = (typeof resp === 'object') ? resp : JSON.parse(resp);
					if (data.status === 'success') {
						location.replace(_base_url_ + 'admin/');
						return;
					} else if (data.status === 'incorrect') {
						var _frm = $('#login-frm');
						var _msg = "<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> Incorrect username or password</div>";
						_frm.prepend(_msg);
						_frm.find('input').addClass('is-invalid');
						$('[name="username"]').focus();
					}
				}
				end_loader();
			}
		});
	});

	// System Info
	$('#system-frm').submit(function(e){
		e.preventDefault();
		start_loader();
		if ($('.err_msg').length > 0) {
			$('.err_msg').remove();
		}
		$.ajax({
			url: _base_url_ + 'classes/SystemSettings.php?f=update_settings',
			data: new FormData($(this)[0]),
			cache: false,
			contentType: false,
			processData: false,
			method: 'POST',
			error: function(err){
				console.log(err);
				$('#msg').html('<div class="alert alert-danger err_msg">An Error occurred</div>');
				end_loader();
			},
			success: function(resp){
				if (String(resp).trim() === '1') {
					location.reload();
				} else {
					$('#msg').html('<div class="alert alert-danger err_msg">An Error occurred</div>');
					end_loader();
				}
			}
		});
	});
});
