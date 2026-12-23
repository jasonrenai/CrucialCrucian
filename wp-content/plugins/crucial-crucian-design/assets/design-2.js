(function () {
	function isPhoneArchive() {
		return window.matchMedia('(max-width: 900px)').matches;
	}

	function listingArchiveMap() {
		if (document.body.classList.contains('cc-post-archive')) {
			return null;
		}
		return document.querySelector(
			'body.listora-term-archive .listora-map-wrapper, body.cc-split-map .listora-map-wrapper, body.cc-directory-archive .listora-map-wrapper, body.post-type-archive-listora_listing .listora-map-wrapper'
		);
	}

	function reorderArchiveMap() {
		var map = listingArchiveMap();
		var grid = document.querySelector('.listora-grid-wrapper');
		if (!map || !grid || !grid.parentNode) {
			return;
		}
		if (!isPhoneArchive()) {
			return;
		}
		if (grid.nextElementSibling !== map) {
			grid.parentNode.insertBefore(map, grid.nextSibling);
		}
	}

	function fillListingMain() {
		var main = document.querySelector('.listora-detail__main');
		var sidebar = document.querySelector('.listora-detail__sidebar');
		if (!main) {
			return;
		}
		var contact = document.querySelector('.listora-detail__contact-card');
		var social = document.querySelector('.listora-detail__social-card');
		var hours = document.querySelector('.listora-detail__hours-card');
		var lead = document.querySelector('.listora-lead-form');
		var claim = document.querySelector('.cc-listing-claim-card, .listora-detail__claimed-badge');
		var map = document.querySelector('.listora-detail__map-card');
		if (sidebar) {
			[contact, social, hours, lead].forEach(function (node) {
				if (node) {
					sidebar.appendChild(node);
				}
			});
			if (claim) {
				sidebar.insertBefore(claim, sidebar.firstChild);
			}
		}
		var related = document.querySelector('.cc-related-rows');
		var listingRows = document.querySelector('.cc-listing-rows');
		if (related) {
			main.appendChild(related);
		}
		if (listingRows) {
			main.appendChild(listingRows);
		}
		if (map) {
			main.appendChild(map);
		}
	}

	function movePostAd() {
		var content = document.querySelector('body.single-post .entry-content');
		if (!content) {
			return;
		}
		var ad = content.querySelector('.wbam-placement-before-content, .wbam-placement');
		if (!ad) {
			return;
		}
		var paragraphs = [];
		Array.prototype.forEach.call(content.children, function (node) {
			if (node.tagName === 'P' && node.textContent.trim()) {
				paragraphs.push(node);
			}
		});
		var anchor = paragraphs[1] || paragraphs[0];
		if (anchor && ad.previousElementSibling !== anchor) {
			anchor.after(ad);
		}
	}

	function hideEmptyAuthor() {
		var box = document.querySelector('body.single-post .reign-author-info, body.single-post .entry-author');
		if (!box) {
			return;
		}
		var desc = box.querySelector('.author-description, .author-bio');
		var text = desc ? desc.textContent.replace(/\s+/g, ' ').trim() : '';
		if (!text) {
			box.classList.add('is-empty');
		}
	}

	function eventsTitle() {
		var browse = document.querySelector('.cc-events-browse');
		if (!browse || browse.querySelector('.cc-events-browse__title')) {
			return;
		}
		var heading = document.createElement('h1');
		heading.className = 'cc-events-browse__title';
		heading.textContent = 'Events';
		browse.insertBefore(heading, browse.firstChild);
	}

	function isPhoneScroller() {
		return window.matchMedia('(max-width: 700px)').matches;
	}

	function alignPhoneScrollers() {
		var scrollers = document.querySelectorAll('.cc-home-scroller');
		if (!scrollers.length) {
			return;
		}
		var phone = isPhoneScroller();
		var gap = 12;
		var card = Math.round((document.documentElement.clientWidth - gap) / 1.5);
		Array.prototype.forEach.call(scrollers, function (scroller) {
			if (!phone) {
				Array.prototype.forEach.call(scroller.querySelectorAll('.cc-home-card, .cc-listing-card'), function (item) {
					item.style.removeProperty('flex');
					item.style.removeProperty('width');
					item.style.removeProperty('min-width');
					item.style.removeProperty('max-width');
				});
				return;
			}
			scroller.style.setProperty('padding-left', '0px', 'important');
			scroller.style.setProperty('padding-right', '0px', 'important');
			scroller.style.setProperty('scroll-padding-left', '0px', 'important');
			scroller.style.setProperty('gap', gap + 'px', 'important');
			Array.prototype.forEach.call(scroller.querySelectorAll('.cc-home-card, .cc-listing-card'), function (item) {
				item.style.setProperty('flex', '0 0 ' + card + 'px', 'important');
				item.style.setProperty('width', card + 'px', 'important');
				item.style.setProperty('min-width', card + 'px', 'important');
				item.style.setProperty('max-width', card + 'px', 'important');
			});
		});
	}

	function tidyListingSort() {
		var sort = document.querySelector('.listora-grid__sort');
		if (!sort) {
			return;
		}
		if (!sort.querySelector('.cc-sort-icon')) {
			var icon = document.createElement('span');
			icon.className = 'cc-sort-icon';
			icon.setAttribute('aria-hidden', 'true');
			icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h10"></path><path d="M4 12h7"></path><path d="M4 17h4"></path><path d="M17 5v14"></path><path d="M14 16l3 3 3-3"></path></svg>';
			sort.insertBefore(icon, sort.firstChild);
		}
		alignSortWithTags();
	}

	function alignSortWithTags() {
		var intro = document.querySelector('.cc-category-intro');
		var toolbar = document.querySelector('.listora-grid__toolbar');
		var wrap = document.querySelector('.listora-grid-wrapper');
		var sort = document.querySelector('.listora-grid__sort');
		if (!toolbar || !wrap || !sort) {
			return;
		}
		if (sort.parentNode !== toolbar.querySelector('.listora-grid__toolbar-actions') && toolbar.querySelector('.listora-grid__toolbar-actions')) {
			toolbar.querySelector('.listora-grid__toolbar-actions').appendChild(sort);
		}
		if (!intro) {
			toolbar.style.position = '';
			toolbar.style.top = '';
			toolbar.style.right = '';
			return;
		}
		wrap.style.position = 'relative';
		var introRect = intro.getBoundingClientRect();
		var wrapRect = wrap.getBoundingClientRect();
		toolbar.style.position = 'absolute';
		toolbar.style.top = Math.round(introRect.top - wrapRect.top + (introRect.height - 36) / 2) + 'px';
		toolbar.style.right = window.matchMedia('(max-width: 700px)').matches ? '16px' : '0px';
		toolbar.style.left = 'auto';
		toolbar.style.margin = '0';
		toolbar.style.zIndex = '3';
	}

	function markCurrentNav() {
		var path = window.location.pathname.replace(/\/+$/, '') + '/';
		Array.prototype.forEach.call(document.querySelectorAll('#cc-spectra-header a'), function (link) {
			var href = link.pathname.replace(/\/+$/, '') + '/';
			var current = path === href;
			if (!current && href === '/activity/' && path.indexOf('/activity') === 0) {
				current = true;
			}
			if (!current && href !== '/' && path.indexOf(href) === 0) {
				current = true;
			}
			link.classList.toggle('cc-nav-current', current);
			if (current) {
				link.setAttribute('aria-current', 'page');
			} else {
				link.removeAttribute('aria-current');
			}
		});
	}

	function desktopHeader() {
		return window.matchMedia('(min-width: 1024px)').matches;
	}

	function syncCollapsedMaps() {
		var masthead = document.getElementById('masthead');
		if (!masthead || !document.body.classList.contains('cc-header-collapsed')) {
			document.documentElement.style.removeProperty('--cc-map-top');
			return;
		}
		var admin = 0;
		if (document.body.classList.contains('admin-bar')) {
			admin = window.matchMedia('(max-width: 782px)').matches ? 46 : 32;
		}
		var top = Math.round(admin + masthead.getBoundingClientRect().height);
		document.documentElement.style.setProperty('--cc-map-top', top + 'px');
	}

	function setHeaderCollapsed(collapsed) {
		var next = !!collapsed && desktopHeader();
		var changed = document.body.classList.contains('cc-header-collapsed') !== next;
		document.body.classList.toggle('cc-header-collapsed', next);
		if (!next) {
			document.body.classList.remove('cc-search-open');
		}
		syncCollapsedMaps();
		if (changed) {
			window.dispatchEvent(new Event('resize'));
		}
		return changed;
	}

	function bindHeaderCollapse() {
		if (bindHeaderCollapse.bound) {
			return;
		}
		bindHeaderCollapse.bound = true;
		var lastY = window.scrollY || 0;
		var collapsed = false;
		var lock = false;
		window.addEventListener('scroll', function () {
			var y = window.scrollY || 0;
			if (lock) {
				lastY = y;
				return;
			}
			if (!desktopHeader() || y < 16) {
				collapsed = false;
			} else if (y > lastY + 8) {
				collapsed = true;
			} else if (y < lastY - 8) {
				collapsed = false;
			}
			lastY = y;
			if (setHeaderCollapsed(collapsed)) {
				lock = true;
				window.setTimeout(function () {
					lastY = window.scrollY || 0;
					lock = false;
				}, 80);
			}
		}, { passive: true });
		window.addEventListener('resize', function () {
			if (!desktopHeader()) {
				collapsed = false;
				setHeaderCollapsed(false);
			} else {
				syncCollapsedMaps();
			}
		});
		document.addEventListener('click', function (event) {
			var toggle = event.target.closest('.cc-header-search-toggle');
			if (!toggle || !document.body.classList.contains('cc-header-collapsed') || !desktopHeader()) {
				return;
			}
			event.preventDefault();
			var open = document.body.classList.toggle('cc-search-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (!open) {
				return;
			}
			var keyword = document.getElementById('cc-header-keyword');
			if (keyword) {
				window.setTimeout(function () {
					keyword.focus();
				}, 0);
			}
		}, true);
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				document.body.classList.remove('cc-search-open');
			}
		});
	}

	function hideAnnualEventIds() {
		Array.prototype.forEach.call(document.querySelectorAll('.ec-card .ec-excerpt'), function (excerpt) {
			if (/^annual-event:\d+$/i.test(excerpt.textContent.replace(/\s+/g, ' ').trim())) {
				excerpt.classList.add('is-annual-id');
			}
		});
	}

	function placeVisitorActions() {
		var actions = document.querySelector('.cc-visitor-actions:not(.cc-visitor-actions--menu)');
		var icons = document.querySelector('#masthead .reign-header-icons');
		var topbar = document.querySelector('#masthead .reign-nav-top-bar');
		var phone = window.matchMedia('(max-width: 1023px)').matches;
		if (!actions) {
			return;
		}
		if (phone && topbar) {
			if (actions.parentNode !== topbar) {
				topbar.appendChild(actions);
			}
		} else if (icons && actions.parentNode !== icons) {
			icons.insertBefore(actions, icons.firstChild);
		}
		var menu = document.querySelector('#masthead .navbar-menu-container');
		var menuCopy = document.querySelector('.cc-visitor-actions--menu');
		if (menu && !menuCopy) {
			menuCopy = actions.cloneNode(true);
			menuCopy.classList.add('cc-visitor-actions--menu');
			var nav = document.getElementById('primary-navbar');
			if (nav && nav.parentNode === menu) {
				menu.insertBefore(menuCopy, nav);
			} else {
				menu.appendChild(menuCopy);
			}
		}
	}

	function placePrefooter() {
		var pre = document.getElementById('cc-prefooter');
		var foot = document.getElementById('cc-site-footer');
		var ad = document.querySelector('.cc-ads-footer-slot');
		if (!pre || !foot || !foot.parentNode) {
			return;
		}
		if (pre.parentNode !== foot.parentNode || pre.nextElementSibling !== foot) {
			foot.parentNode.insertBefore(pre, foot);
		}
		if (ad && ad.parentNode === foot.parentNode && ad.nextElementSibling !== pre) {
			foot.parentNode.insertBefore(ad, pre);
		}
	}

	function run() {
		reorderArchiveMap();
		fillListingMain();
		movePostAd();
		hideEmptyAuthor();
		eventsTitle();
		alignPhoneScrollers();
		tidyListingSort();
		markCurrentNav();
		hideAnnualEventIds();
		placePrefooter();
		placeVisitorActions();
		bindHeaderCollapse();
		syncCollapsedMaps();
		window.dispatchEvent(new Event('resize'));
	}

	document.addEventListener('DOMContentLoaded', run);
	window.addEventListener('load', function () {
		run();
		window.setTimeout(alignPhoneScrollers, 50);
		window.setTimeout(alignPhoneScrollers, 300);
		window.setTimeout(placePrefooter, 50);
		window.setTimeout(placePrefooter, 300);
		window.setTimeout(placePrefooter, 800);
		window.setTimeout(placeVisitorActions, 50);
		window.setTimeout(placeVisitorActions, 300);
		window.setTimeout(fillListingMain, 50);
		window.setTimeout(fillListingMain, 300);
		window.setTimeout(hideAnnualEventIds, 300);
		window.setTimeout(hideAnnualEventIds, 900);
	});

	if (window.MutationObserver) {
		var exploreWatch = new MutationObserver(function () {
			hideAnnualEventIds();
			tidyListingSort();
			markCurrentNav();
		});
		exploreWatch.observe(document.documentElement, { childList: true, subtree: true });
	}
		window.addEventListener('resize', function () {
		reorderArchiveMap();
		placeVisitorActions();
		window.setTimeout(alignPhoneScrollers, 0);
		window.setTimeout(alignSortWithTags, 0);
	});
})();
