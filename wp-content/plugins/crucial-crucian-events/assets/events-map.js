(function () {
	function escapeHtml(value) {
		return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
			return {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#39;'
			}[char];
		});
	}

	function initEventsMap() {
		var canvas = document.getElementById('cc-events-map');
		if (!canvas || canvas._ccEventsMap || typeof L === 'undefined') {
			return;
		}

		var points = [];
		try {
			points = JSON.parse(canvas.getAttribute('data-points') || '[]');
		} catch (error) {
			points = [];
		}

		var map = L.map(canvas, {
			scrollWheelZoom: false,
			zoomControl: true
		}).setView([17.728, -64.75], 11);

		L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
			attribution: '&copy; OpenStreetMap',
			maxZoom: 19
		}).addTo(map);

		var bounds = [];
		points.forEach(function (point) {
			var lat = Number(point.lat);
			var lng = Number(point.lng);
			if (!isFinite(lat) || !isFinite(lng)) {
				return;
			}
			var marker = L.marker([lat, lng], { alt: point.title || '' }).addTo(map);
			var place = point.place ? '<div class="cc-events-map__place">' + escapeHtml(point.place) + '</div>' : '';
			marker.bindPopup(
				'<div class="cc-events-map__popup"><strong><a href="' + escapeHtml(point.url) + '">' + escapeHtml(point.title) + '</a></strong>' + place + '</div>'
			);
			bounds.push([lat, lng]);
		});

		if (bounds.length === 1) {
			map.setView(bounds[0], 13);
		} else if (bounds.length > 1) {
			map.fitBounds(bounds, { padding: [28, 28], maxZoom: 13 });
		}

		canvas._ccEventsMap = map;
		window.setTimeout(function () {
			map.invalidateSize();
		}, 200);
		window.addEventListener('resize', function () {
			map.invalidateSize();
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initEventsMap);
	} else {
		initEventsMap();
	}
	window.addEventListener('load', initEventsMap);
})();
