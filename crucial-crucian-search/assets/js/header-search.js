(function () {
	var config = window.ccHeaderSearch || {};
	var i18n = config.i18n || {};

	function ready(fn) {
		if (document.readyState === "loading") {
			document.addEventListener("DOMContentLoaded", fn);
		} else {
			fn();
		}
	}

	function debounce(fn, wait) {
		var timer = 0;
		return function () {
			var args = arguments;
			var ctx = this;
			window.clearTimeout(timer);
			timer = window.setTimeout(function () {
				fn.apply(ctx, args);
			}, wait);
		};
	}

	function setExpanded(input, list, open) {
		input.setAttribute("aria-expanded", open ? "true" : "false");
		list.hidden = !open;
	}

	function clearList(list) {
		list.innerHTML = "";
		list.hidden = true;
	}

	function renderItems(list, items, activeIndex) {
		list.innerHTML = "";
		if (!items.length) {
			var empty = document.createElement("div");
			empty.className = "cc-header-search__suggestion";
			empty.setAttribute("role", "option");
			empty.textContent = i18n.noMatches || "No matches";
			list.appendChild(empty);
			list.hidden = false;
			return;
		}
		items.forEach(function (item, index) {
			var option = document.createElement(item.url ? "a" : "button");
			option.className = "cc-header-search__suggestion" + (index === activeIndex ? " is-active" : "");
			option.setAttribute("role", "option");
			option.setAttribute("data-index", String(index));
			if (item.url) {
				option.href = item.url;
			} else {
				option.type = "button";
			}
			var text = document.createElement("span");
			text.className = "cc-header-search__suggestion-text";
			text.textContent = item.text;
			option.appendChild(text);
			if (item.meta) {
				var meta = document.createElement("span");
				meta.className = "cc-header-search__suggestion-meta";
				meta.textContent = item.meta;
				option.appendChild(meta);
			}
			list.appendChild(option);
		});
		list.hidden = false;
	}

	function bindCombobox(input, list, fetcher, onChoose) {
		var items = [];
		var activeIndex = -1;
		var requestId = 0;

		function close() {
			activeIndex = -1;
			setExpanded(input, list, false);
		}

		function openWith(nextItems) {
			items = nextItems;
			activeIndex = nextItems.length ? 0 : -1;
			renderItems(list, items, activeIndex);
			setExpanded(input, list, true);
		}

		var run = debounce(function () {
			var query = input.value.trim();
			if (query.length < 2) {
				items = [];
				close();
				clearList(list);
				return;
			}
			var current = ++requestId;
			fetcher(query).then(function (nextItems) {
				if (current !== requestId) {
					return;
				}
				openWith(nextItems);
			}).catch(function () {
				if (current !== requestId) {
					return;
				}
				close();
			});
		}, 180);

		input.addEventListener("input", run);
		input.addEventListener("focus", function () {
			if (input.value.trim().length >= 2) {
				run();
			}
		});

		input.addEventListener("keydown", function (event) {
			if (list.hidden) {
				return;
			}
			if (event.key === "ArrowDown") {
				event.preventDefault();
				activeIndex = Math.min(items.length - 1, activeIndex + 1);
				renderItems(list, items, activeIndex);
			} else if (event.key === "ArrowUp") {
				event.preventDefault();
				activeIndex = Math.max(0, activeIndex - 1);
				renderItems(list, items, activeIndex);
			} else if (event.key === "Enter" && activeIndex >= 0 && items[activeIndex]) {
				event.preventDefault();
				onChoose(items[activeIndex]);
			} else if (event.key === "Escape") {
				close();
			}
		});

		list.addEventListener("mousedown", function (event) {
			var option = event.target.closest("[data-index]");
			if (!option) {
				return;
			}
			event.preventDefault();
			var item = items[Number(option.getAttribute("data-index"))];
			if (item) {
				onChoose(item);
			}
		});

		document.addEventListener("click", function (event) {
			if (!input.contains(event.target) && !list.contains(event.target)) {
				close();
			}
		});
	}

	function fetchJson(url) {
		return fetch(url, { credentials: "same-origin" }).then(function (response) {
			if (!response.ok) {
				throw new Error("Request failed");
			}
			return response.json();
		});
	}

	function keywordSuggestions(query) {
		var url = config.suggestUrl + "?q=" + encodeURIComponent(query) + "&limit=8";
		return fetchJson(url).then(function (data) {
			var suggestions = Array.isArray(data && data.suggestions) ? data.suggestions : [];
			var items = suggestions.map(function (row) {
				return {
					text: row.text || "",
					meta: row.meta || "",
					url: row.url || "",
					type: row.type || "listing"
				};
			}).filter(function (item) {
				var text = item.text.toLowerCase();
				var q = query.toLowerCase();
				return text.indexOf(q) === 0 || text.indexOf(" " + q) >= 0;
			});
			items.push({
				text: (i18n.seeAll || "See all results") + " for “" + query + "”",
				meta: i18n.searchListings || "Search listings",
				url: "",
				type: "search",
				query: query
			});
			return items;
		});
	}

	function locationSuggestions(query) {
		var url = config.locationsUrl + "?search=" + encodeURIComponent(query) + "&per_page=20";
		return fetchJson(url).then(function (rows) {
			var seen = {};
			var items = [];
			(Array.isArray(rows) ? rows : []).forEach(function (row) {
				var name = row && row.name ? String(row.name) : "";
				var count = row && typeof row.count === "number" ? row.count : 0;
				if (!name || seen[name.toLowerCase()] || count < 1) {
					return;
				}
				seen[name.toLowerCase()] = true;
				items.push({
					text: name,
					meta: "Location",
					url: "",
					type: "location"
				});
			});
			return items.slice(0, 8);
		});
	}

	function setStatus(form, message) {
		var status = form.querySelector("[data-cc-search-status]");
		if (!status) {
			return;
		}
		if (!message) {
			status.hidden = true;
			status.textContent = "";
			return;
		}
		status.hidden = false;
		status.textContent = message;
	}

	function enableNearFields(form, lat, lng) {
		var latField = form.querySelector("[data-cc-lat]");
		var lngField = form.querySelector("[data-cc-lng]");
		var radiusField = form.querySelector("[data-cc-radius]");
		var sortField = form.querySelector("[data-cc-sort]");
		if (!latField || !lngField || !radiusField || !sortField) {
			return;
		}
		latField.disabled = false;
		lngField.disabled = false;
		radiusField.disabled = false;
		sortField.disabled = false;
		latField.value = String(lat);
		lngField.value = String(lng);
		radiusField.value = String(config.radius || 5);
		sortField.value = "distance";
	}

	function bindNearMe(form) {
		var button = form.querySelector("[data-cc-near-me]");
		if (!button) {
			return;
		}
		button.addEventListener("click", function () {
			if (!navigator.geolocation) {
				setStatus(form, i18n.geoUnsupported || "Location is not available in this browser.");
				return;
			}
			button.disabled = true;
			setStatus(form, i18n.locating || "Finding your location…");
			navigator.geolocation.getCurrentPosition(
				function (position) {
					enableNearFields(form, position.coords.latitude, position.coords.longitude);
					stripEmptyFields(form);
					if (typeof form.requestSubmit === "function") {
						form.requestSubmit();
					} else {
						form.submit();
					}
				},
				function () {
					button.disabled = false;
					setStatus(form, i18n.geoDenied || "Location access was denied.");
				},
				{ enableHighAccuracy: false, timeout: 10000 }
			);
		});
	}

	function bindMobileToggle(form) {
		var toggle = document.querySelector(".cc-header-search-toggle");
		if (!toggle) {
			return;
		}
		toggle.removeAttribute("data-bn-search-open");
		toggle.removeAttribute("aria-haspopup");
		toggle.setAttribute("aria-controls", "cc-header-keyword");
		toggle.setAttribute("aria-expanded", "false");
		toggle.addEventListener("click", function (event) {
			if (window.matchMedia("(min-width: 1024px)").matches) {
				return;
			}
			event.preventDefault();
			var open = document.body.classList.toggle("cc-search-open");
			toggle.setAttribute("aria-expanded", open ? "true" : "false");
			if (!open) {
				return;
			}
			var keyword = form.querySelector("#cc-header-keyword");
			if (keyword) {
				window.setTimeout(function () {
					keyword.focus();
				}, 0);
			}
		});
		document.addEventListener("keydown", function (event) {
			if (event.key === "Escape") {
				document.body.classList.remove("cc-search-open");
				toggle.setAttribute("aria-expanded", "false");
			}
		});
	}

	function stripEmptyFields(form) {
		["#cc-header-keyword", "#cc-header-location"].forEach(function (selector) {
			var field = form.querySelector(selector);
			if (field && !field.value.trim()) {
				field.disabled = true;
			}
		});
	}

	function bindEmptyFields(form) {
		form.addEventListener("submit", function () {
			stripEmptyFields(form);
		});
	}

	ready(function () {
		var form = document.querySelector("[data-cc-header-search]");
		if (!form) {
			return;
		}
		var keyword = form.querySelector("#cc-header-keyword");
		var location = form.querySelector("#cc-header-location");
		var keywordList = form.querySelector("#cc-header-keyword-suggestions");
		var locationList = form.querySelector("#cc-header-location-suggestions");

		if (keyword && keywordList) {
			bindCombobox(keyword, keywordList, keywordSuggestions, function (item) {
				if (item.type === "search") {
					keyword.value = item.query || keyword.value;
					form.submit();
					return;
				}
				if (item.url) {
					window.location.href = item.url;
				}
			});
		}

		if (location && locationList) {
			bindCombobox(location, locationList, locationSuggestions, function (item) {
				location.value = item.text;
				form.submit();
			});
		}

		bindNearMe(form);
		bindMobileToggle(form);
		bindEmptyFields(form);
	});
})();
