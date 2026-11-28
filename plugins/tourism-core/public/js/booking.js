/* Vanilla JS: live server-side price quote + double-submit guard. No frameworks. */
(function () {
	'use strict';
	if (typeof TourismCoreBooking === 'undefined') { return; }
	var cfg = TourismCoreBooking;
	var form = document.querySelector('.ts-booking form');
	if (!form) { return; }

	var quoteEl = form.querySelector('.ts-quote');
	var travelers = form.querySelector('#ts-travelers');
	var date = form.querySelector('#ts-date');
	var timer = null;

	function refreshQuote() {
		if (!quoteEl || !travelers || !date || !date.value) { return; }
		window.fetch(cfg.restUrl + 'bookings/quote', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify({
				tour_id: cfg.tourId,
				travelers_count: parseInt(travelers.value, 10) || 0,
				travel_date: date.value
			})
		}).then(function (res) {
			if (!res.ok) { throw new Error('quote failed'); }
			return res.json();
		}).then(function (data) {
			quoteEl.textContent = data.formatted ? 'Estimated total: ' + data.formatted : '';
		}).catch(function () {
			quoteEl.textContent = cfg.strings.quoteError;
		});
	}

	function schedule() {
		window.clearTimeout(timer);
		timer = window.setTimeout(refreshQuote, 350);
	}
	if (travelers) { travelers.addEventListener('input', schedule); }
	if (date) { date.addEventListener('change', schedule); }

	form.addEventListener('submit', function (event) {
		if (form.dataset.submitted === '1') {
			event.preventDefault();
			return;
		}
		form.dataset.submitted = '1';
		var button = form.querySelector('button[type="submit"]');
		if (button) {
			button.disabled = true;
			button.textContent = cfg.strings.submitting;
		}
	});
})();
