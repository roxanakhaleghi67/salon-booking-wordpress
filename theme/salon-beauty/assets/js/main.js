/* اسکریپت‌های سبک پوستهٔ سالن: ظاهر و رفتارهای کوچک */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		// هدر چسبان سبک.
		var header = document.querySelector('.site-header');
		if (header) {
			window.addEventListener('scroll', function () {
				if (window.scrollY > 40) {
					header.classList.add('salon-header--scrolled');
				} else {
					header.classList.remove('salon-header--scrolled');
				}
			}, { passive: true });
		}

		// افزودن تدریجی با IntersectionObserver.
		if ('IntersectionObserver' in window) {
			var items = document.querySelectorAll('.salon-section, .salon-feature, .salon-service-card, .salon-product-card');
			items.forEach(function (el) { el.style.opacity = '0'; el.style.transform = 'translateY(16px)'; el.style.transition = 'opacity .5s ease, transform .5s ease'; });
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						entry.target.style.opacity = '1';
						entry.target.style.transform = 'none';
						io.unobserve(entry.target);
					}
				});
			}, { threshold: 0.12 });
			items.forEach(function (el) { io.observe(el); });
		}
	});
})();
