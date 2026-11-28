/* Accessible mobile navigation + header scroll state. No dependencies. */
(function () {
	'use strict';
	var toggle = document.querySelector('.ts-nav__toggle');
	var nav = document.getElementById('ts-primary-nav');
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			var open = nav.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			document.body.classList.toggle('ts-nav-open', open);
		});
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && nav.classList.contains('is-open')) {
				nav.classList.remove('is-open');
				toggle.setAttribute('aria-expanded', 'false');
				document.body.classList.remove('ts-nav-open');
				toggle.focus();
			}
		});
	}
	var header = document.querySelector('.ts-header');
	if (header) {
		var onScroll = function () {
			header.classList.toggle('is-scrolled', window.scrollY > 8);
		};
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}
})();
