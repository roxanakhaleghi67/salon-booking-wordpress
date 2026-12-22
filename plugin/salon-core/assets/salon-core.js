/* نوبت‌دهی سالن: بارگذاری ساعت‌های آزاد و انتخاب ساعت */
(function () {
	'use strict';

	function initBooking(form) {
		var slotsBox = document.getElementById('sl-slots');
		var resultBox = document.getElementById('sl-booking-result');
		var serviceEl = document.getElementById('sl-service');
		var staffEl = document.getElementById('sl-staff');
		var dateEl = document.getElementById('sl-date');
		var timeInput = form.querySelector('input[name="time"]');
		if (!slotsBox || !serviceEl || !dateEl || !timeInput) return;

		function loadSlots() {
			var serviceId = serviceEl.value;
			var staffId = staffEl ? staffEl.value : 0;
			var date = dateEl.value;
			if (!serviceId || !date) return;
			slotsBox.innerHTML = '<p class="sl-slots__hint">' + SL_BOOK.i18n.loading + '</p>';
			timeInput.value = '';
			var body = new URLSearchParams();
			body.append('action', 'sl_slots');
			body.append('nonce', SL_BOOK.nonce);
			body.append('service_id', serviceId);
			body.append('staff_id', staffId);
			body.append('date', date);
			fetch(SL_BOOK.ajax, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.success || !res.data.slots.length) {
						slotsBox.innerHTML = '<p class="sl-slots__hint">' + SL_BOOK.i18n.none + '</p>';
						return;
					}
					slotsBox.innerHTML = '';
					res.data.slots.forEach(function (slot) {
						var btn = document.createElement('button');
						btn.type = 'button';
						btn.className = 'sl-slot';
						btn.textContent = slot.time;
						btn.addEventListener('click', function () {
							slotsBox.querySelectorAll('.sl-slot').forEach(function (b) { b.classList.remove('is-selected'); });
							btn.classList.add('is-selected');
							timeInput.value = slot.time;
						});
						slotsBox.appendChild(btn);
					});
				})
				.catch(function () { slotsBox.innerHTML = '<p class="sl-slots__hint">' + SL_BOOK.i18n.error + '</p>'; });
		}

		serviceEl.addEventListener('change', loadSlots);
		dateEl.addEventListener('change', loadSlots);
		if (staffEl) staffEl.addEventListener('change', loadSlots);

		form.addEventListener('submit', function (e) {
			if (!timeInput.value) {
				e.preventDefault();
				alert(SL_BOOK.i18n.time);
				return;
			}
			if (!form.dataset.ajax) return;
			e.preventDefault();
			var body = new URLSearchParams(new FormData(form));
			var submitBtn = form.querySelector('button[type="submit"]');
			if (submitBtn) submitBtn.disabled = true;
			fetch(SL_BOOK.ajax, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (submitBtn) submitBtn.disabled = false;
					if (!res || !res.success) {
						var msg = res && res.data && res.data.message ? res.data.message : SL_BOOK.i18n.error;
						if (resultBox) { resultBox.hidden = false; resultBox.innerHTML = '<p class="sl-alert sl-alert--error">' + msg + '</p>'; }
						return;
					}
					var d = res.data;
					var html = '<div class="sl-alert sl-alert--ok"><p>' + d.message + '</p>';
					if (d.pay_url) {
						html += '<p><a class="sl-btn sl-btn--primary" href="' + d.pay_url + '">پرداخت بیعانه</a></p>';
					}
					html += '</div>';
					if (resultBox) { resultBox.hidden = false; resultBox.innerHTML = html; }
					form.reset();
					timeInput.value = '';
					slotsBox.innerHTML = '<p class="sl-slots__hint">' + SL_BOOK.i18n.pick + '</p>';
					resultBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
				})
				.catch(function () {
					if (submitBtn) submitBtn.disabled = false;
					if (resultBox) { resultBox.hidden = false; resultBox.innerHTML = '<p class="sl-alert sl-alert--error">' + SL_BOOK.i18n.error + '</p>'; }
				});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		if (typeof SL_BOOK === 'undefined') return;
		document.querySelectorAll('.sl-booking__form').forEach(initBooking);
	});
})();
