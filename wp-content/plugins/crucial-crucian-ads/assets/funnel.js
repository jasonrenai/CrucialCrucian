(function () {
	if (!/[?&]start=1(?:&|$)/.test(window.location.search)) {
		return;
	}

	function openRegister() {
		var loginTab = document.querySelector('.wbam-auth-tab[data-tab="login"]');
		var registerTab = document.querySelector('.wbam-auth-tab[data-tab="register"]');
		var loginForm = document.getElementById('wbam-login-form');
		var registerForm = document.getElementById('wbam-register-form');
		if (!registerTab || !registerForm) {
			return;
		}
		if (loginTab) {
			loginTab.classList.remove('active');
		}
		registerTab.classList.add('active');
		if (loginForm) {
			loginForm.style.display = 'none';
		}
		registerForm.style.display = 'block';
	}

	openRegister();
	document.addEventListener('DOMContentLoaded', openRegister);
	window.addEventListener('load', openRegister);
})();
