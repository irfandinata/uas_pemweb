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
			document.dispatchEvent(new CustomEvent('rams:tema', { detail: tema }));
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

	// ---- Print buttons: <button data-cetak> (no inline handlers, see the CSP) ----
	document.querySelectorAll('[data-cetak]').forEach(function (tombol) {
		tombol.addEventListener('click', function () {
			window.print();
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

	// ---- Dynamic subcategory list: <select data-kategori="#kategori" data-pilihan='{"akademik":[...]}'> ----
	document.querySelectorAll('select[data-kategori][data-pilihan]').forEach(function (sub) {
		var kategori = document.querySelector(sub.dataset.kategori);
		var pilihan = JSON.parse(sub.dataset.pilihan);
		if (!kategori) {
			return;
		}

		function isiUlang() {
			var terpilih = sub.value;
			var daftar = pilihan[kategori.value] || [];
			sub.innerHTML = '';

			var kosong = document.createElement('option');
			kosong.value = '';
			kosong.textContent = daftar.length ? 'Pilih subkategori' : 'Pilih kategori terlebih dahulu';
			sub.appendChild(kosong);

			daftar.forEach(function (nama) {
				var opsi = document.createElement('option');
				opsi.value = nama;
				opsi.textContent = nama;
				opsi.selected = nama === terpilih;
				sub.appendChild(opsi);
			});
			sub.disabled = daftar.length === 0;
		}

		kategori.addEventListener('change', isiUlang);
		isiUlang();
	});

	// ---- Sorting and paging for list tables (search is done on the server) ----
	window.aktifkanTabelData = function (selektor) {
		if (!window.jQuery || !jQuery.fn.DataTable) {
			return;
		}
		jQuery(selektor || 'table.tabel-data').DataTable({
			searching: false,
			order: [],
			pageLength: 10,
			lengthMenu: [10, 25, 50, 100],
			columnDefs: [{ targets: 'no-sort', orderable: false }],
			language: {
				lengthMenu: 'Tampilkan _MENU_ data',
				info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
				infoEmpty: 'Tidak ada data',
				emptyTable: 'Tidak ada data',
				zeroRecords: 'Tidak ada data yang cocok',
				paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' }
			}
		});
	};

	// ---- Single-series bar charts: <div class="grafik-batang" data-grafik='{"seri","label","nilai"}'
	//      data-horizontal="1">. Colours come from CSS variables, so a theme switch re-renders. ----
	function warnaCss(nama, cadangan) {
		var nilai = getComputedStyle(document.documentElement).getPropertyValue(nama).trim();
		return nilai || cadangan;
	}

	function opsiGrafikBatang(el, data) {
		var horizontal = el.dataset.horizontal === '1';
		var gelap = document.documentElement.getAttribute('data-bs-theme') === 'dark';
		var tinta = warnaCss('--bs-secondary-color', '#6c757d');
		var maks = Math.max.apply(null, data.nilai.concat([1]));
		var sumbuNilai = {
			min: 0,
			tickAmount: Math.min(maks, 5),
			labels: { formatter: function (v) { return Math.round(v); }, style: { colors: tinta } }
		};
		var sumbuLabel = { labels: { style: { colors: tinta } } };
		return {
			chart: {
				type: 'bar',
				height: Math.max(260, horizontal ? data.label.length * 44 + 60 : 260),
				toolbar: { show: false },
				fontFamily: 'inherit',
				background: 'transparent',
				animations: { enabled: false }
			},
			theme: { mode: gelap ? 'dark' : 'light' },
			series: [{ name: data.seri, data: data.nilai }],
			colors: [warnaCss('--grafik-batang', '#0089a3')],
			plotOptions: {
				bar: {
					horizontal: horizontal,
					borderRadius: 4,
					borderRadiusApplication: 'end',
					columnWidth: '55%',
					barHeight: '60%'
				}
			},
			dataLabels: { enabled: false },
			grid: {
				borderColor: warnaCss('--bs-border-color', '#dee2e6'),
				strokeDashArray: 0,
				xaxis: { lines: { show: horizontal } },
				yaxis: { lines: { show: !horizontal } }
			},
			xaxis: Object.assign({ categories: data.label, axisBorder: { color: warnaCss('--bs-border-color', '#dee2e6') }, axisTicks: { show: false } },
				horizontal ? sumbuNilai : sumbuLabel),
			yaxis: horizontal ? sumbuLabel : sumbuNilai,
			tooltip: { theme: gelap ? 'dark' : 'light', y: { formatter: function (v) { return v + ' pengajuan'; } } },
			states: { hover: { filter: { type: 'darken', value: 0.85 } } }
		};
	}

	document.querySelectorAll('.grafik-batang[data-grafik]').forEach(function (el) {
		if (!window.ApexCharts) {
			return;
		}
		var data = JSON.parse(el.dataset.grafik);
		var grafik = new ApexCharts(el, opsiGrafikBatang(el, data));
		grafik.render();
		document.addEventListener('rams:tema', function () {
			grafik.updateOptions(opsiGrafikBatang(el, data), true, false);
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
