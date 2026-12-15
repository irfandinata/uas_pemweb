/*
 * RAMS client-side behaviour. Replaces the template's main.js (which expects the demo
 * settings panel). Needs libscripts.bundle.js (Bootstrap, jQuery, ApexCharts) loaded first.
 */
(function () {
	'use strict';

	var KUNCI_TEMA = 'rams-tema';
	var KUNCI_SIDEBAR = 'rams-sidebar-tersembunyi';

	// ---- Light / dark theme (the initial value is applied inline in <head>) ----
	document.querySelectorAll('.tombol-tema').forEach(function (tombol) {
		tombol.addEventListener('click', function () {
			var tema = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
			document.documentElement.setAttribute('data-bs-theme', tema);
			localStorage.setItem(KUNCI_TEMA, tema);
		});
	});

	// ---- Collapse / expand the sidebar on desktop, remembered between pages ----
	if (localStorage.getItem(KUNCI_SIDEBAR) === '1') {
		document.body.classList.add('sidebar-hide');
	}
	document.querySelectorAll('.sidebar-toggle').forEach(function (tombol) {
		tombol.addEventListener('click', function () {
			var tersembunyi = document.body.classList.toggle('sidebar-hide');
			localStorage.setItem(KUNCI_SIDEBAR, tersembunyi ? '1' : '0');
		});
	});

	// ---- Bootstrap tooltips ----
	if (window.bootstrap) {
		document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
			new bootstrap.Tooltip(el);
		});
	}

	// ---- Confirmation before submitting destructive forms: <form data-konfirmasi="..."> ----
	document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			if (form.dataset.terkonfirmasi === '1') {
				return;
			}
			event.preventDefault();
			var pesan = form.dataset.konfirmasi;
			if (window.Swal) {
				Swal.fire({
					text: pesan,
					icon: 'warning',
					showCancelButton: true,
					confirmButtonText: 'Ya, lanjutkan',
					cancelButtonText: 'Batal'
				}).then(function (hasil) {
					if (hasil.isConfirmed) {
						form.dataset.terkonfirmasi = '1';
						form.requestSubmit ? form.requestSubmit() : form.submit();
					}
				});
			} else if (window.confirm(pesan)) {
				form.dataset.terkonfirmasi = '1';
				form.submit();
			}
		});
	});

	// ---- Chart helper used by the dashboard and report pages ----
	window.initApexChart = function (element, options) {
		if (element && window.ApexCharts) {
			var chart = new ApexCharts(element, options);
			chart.render();
			return chart;
		}
		return null;
	};
})();
