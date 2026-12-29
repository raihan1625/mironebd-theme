/**
 * MirOne BD theme — navigation, drawer, slider, sticky header.
 */
(function () {
	'use strict';

	/* ---------- Mobile drawer ---------- */
	var menuBtn = document.getElementById('mobileMenuBtn');
	var drawer = document.getElementById('mobileDrawer');
	var overlay = document.getElementById('drawerOverlay');
	var drawerClose = document.getElementById('mobileDrawerClose');

	function openDrawer() {
		if (!drawer) return;
		drawer.classList.add('active');
		if (overlay) overlay.classList.add('active');
		if (menuBtn) menuBtn.setAttribute('aria-expanded', 'true');
		drawer.setAttribute('aria-hidden', 'false');
		drawer.removeAttribute('inert');
		document.body.style.overflow = 'hidden';
	}
	function closeDrawer() {
		if (!drawer) return;
		drawer.classList.remove('active');
		if (overlay) overlay.classList.remove('active');
		if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
		drawer.setAttribute('aria-hidden', 'true');
		drawer.setAttribute('inert', '');
		document.body.style.overflow = '';
	}

	if (menuBtn) menuBtn.addEventListener('click', openDrawer);
	if (drawerClose) drawerClose.addEventListener('click', closeDrawer);
	if (overlay) overlay.addEventListener('click', closeDrawer);
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') closeDrawer();
	});

	/* ---------- Browse categories dropdown ---------- */
	var browse = document.getElementById('browseCats');
	if (browse) {
		var btn = browse.querySelector('.browse-btn');
		if (btn) {
			btn.addEventListener('click', function (e) {
				e.stopPropagation();
				var open = browse.classList.toggle('open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		}
		document.addEventListener('click', function (e) {
			if (!browse.contains(e.target)) browse.classList.remove('open');
		});
	}

	/* ---------- Sticky header ---------- */
	var header = document.getElementById('siteHeader');
	var nav = document.getElementById('headerNav');
	if (header && nav) {
		var navTop = nav.offsetTop;
		var navH = nav.offsetHeight;
		var spacer = document.createElement('div');
		spacer.id = 'navSpacer';
		window.addEventListener('scroll', function () {
			if (window.pageYOffset > navTop + navH) {
				if (!document.getElementById('navSpacer')) {
					nav.parentNode.insertBefore(spacer, nav);
					spacer.style.height = navH + 'px';
				}
				header.classList.add('stuck');
			} else {
				header.classList.remove('stuck');
				var sp = document.getElementById('navSpacer');
				if (sp) sp.remove();
			}
		}, { passive: true });
	}

	/* ---------- Hero slider ---------- */
	var slider = document.getElementById('heroSlider');
	if (slider) {
		var slides = slider.querySelectorAll('.hero-slide');
		var dotsWrap = document.getElementById('heroDots');
		var current = 0;
		var timer = null;

		if (slides.length > 1) {
			slides.forEach(function (_, i) {
				var d = document.createElement('button');
				d.setAttribute('aria-label', 'Go to slide ' + (i + 1));
				if (i === 0) d.classList.add('active');
				d.addEventListener('click', function () { goTo(i); });
				dotsWrap.appendChild(d);
			});
			var dots = dotsWrap.querySelectorAll('button');

			function goTo(n) {
				slides[current].classList.remove('active');
				if (dots[current]) dots[current].classList.remove('active');
				current = (n + slides.length) % slides.length;
				slides[current].classList.add('active');
				if (dots[current]) dots[current].classList.add('active');
				restart();
			}
			function next() { goTo(current + 1); }
			function prev() { goTo(current - 1); }
			function restart() {
				clearInterval(timer);
				timer = setInterval(next, 5000);
			}
			slider.querySelector('.hero-next').addEventListener('click', next);
			slider.querySelector('.hero-prev').addEventListener('click', prev);
			restart();
		} else {
			var pn = slider.querySelectorAll('.hero-nav, .hero-dots');
			pn.forEach(function (el) { el.style.display = 'none'; });
		}
	}

	/* ---------- Mobile drawer sub-menu toggle ---------- */
	document.querySelectorAll('.mobile-cat-list .cat-parent > a, .mobile-menu .menu-item-has-children > a').forEach(function (a) {
		a.addEventListener('click', function (e) {
			var li = a.parentElement;
			var sub = li.querySelector(':scope > .children, :scope > .sub-menu');
			if (sub && a.getAttribute('href') === '#') {
				e.preventDefault();
			}
			if (sub) {
				var shown = sub.style.display === 'block';
				sub.style.display = shown ? 'none' : 'block';
				if (shown === false) e.preventDefault();
			}
		});
	});
})();

/* ---------- Quick Order toggle ---------- */
(function () {
	var toggle = document.getElementById('quickOrderToggle');
	var form = document.getElementById('quickOrderForm');
	if (toggle && form) {
		var cart = document.querySelector('form.cart');

		toggle.addEventListener('click', function () {
			var hidden = form.hasAttribute('hidden');
			if (hidden) { form.removeAttribute('hidden'); } else { form.setAttribute('hidden', ''); }
		});
		// keep quick-order qty in sync with the WC quantity input
		var qtyInput = cart ? cart.querySelector('.qty') : null;
		var qoQty = document.getElementById('qoQty');
		if (qtyInput && qoQty) {
			qtyInput.addEventListener('change', function () { qoQty.value = qtyInput.value; });
			qtyInput.addEventListener('input', function () { qoQty.value = qtyInput.value; });
		}

		function showError(msg) {
			var err = form.querySelector('.qo-error');
			if (!err) {
				err = document.createElement('p');
				err.className = 'qo-error';
				form.insertBefore(err, form.firstChild);
			}
			err.textContent = msg;
		}

		// Clear the variation error as soon as an option gets picked.
		if (cart && cart.classList.contains('variations_form')) {
			cart.addEventListener('change', function (e) {
				if (e.target && e.target.name && e.target.name.indexOf('attribute_') === 0) {
					var err = form.querySelector('.qo-error');
					if (err) err.remove();
				}
			});
		}

		// Meta funnel events moved earlier — AddToCart on the order-CTA
		// click, InitiateCheckout on the first keystroke (see the intent
		// module below). The flag-guarded helpers are the no-op fallback
		// for a submit that skipped both. GA4/GTM keep their submit-time
		// copy — their funnel position is unchanged.
		function fireEvents(vid) {
			if (form.getAttribute('data-track') !== '1') return;
			if (window.ctFireAtc) window.ctFireAtc(true);
			if (window.ctFireIc) window.ctFireIc(true);
			// Once per form instance — a double-submit must not re-fire.
			if (form.dataset.ctEventsFired) return;
			form.dataset.ctEventsFired = '1';
			var eid = 'ct-' + Date.now().toString(36) + '-' + Math.random().toString(36).substr(2, 8);
			var qty = parseInt(qoQty ? qoQty.value : '1', 10) || 1;
			var cur = form.getAttribute('data-currency') || 'BDT';
			var price = parseFloat(form.getAttribute('data-price')) || 0;
			var name = form.getAttribute('data-name') || '';
			var pid = form.getAttribute('data-pid') || '';
			var json = cart ? cart.getAttribute('data-product_variations') : '';
			if (vid && json) {
				try {
					JSON.parse(json).forEach(function (v) {
						if (parseInt(v.variation_id, 10) === vid && v.display_price) { price = v.display_price; }
					});
				} catch (e) { /* malformed variation data — keep the base price */ }
			}
			var cid = vid ? String(vid) : pid;
			var item = { item_id: cid, item_name: name, price: price, quantity: qty };
			var value = Math.round(price * qty * 100) / 100;
			try {
				if (window.gtag) {
					window.gtag('event', 'add_to_cart', { event_id: eid + '-atc', currency: cur, value: value, items: [item] });
					window.gtag('event', 'begin_checkout', { event_id: eid + '-ic', currency: cur, value: value, items: [item] });
				}
				if (window.dataLayer) {
					window.dataLayer.push({ event: 'add_to_cart', event_id: eid + '-atc', ecommerce: { currency: cur, value: value, items: [item] } });
					window.dataLayer.push({ event: 'begin_checkout', event_id: eid + '-ic', ecommerce: { currency: cur, value: value, items: [item] } });
				}
			} catch (e) { /* a broken pixel must never block the order */ }
		}

		// On submit, mirror the WC cart form's variation_id + attribute_* into
		// the quick-order form so the ORDER carries the chosen variation.
		form.addEventListener('submit', function (e) {
			if (!cart) return;
			var vidEl = cart.querySelector('input[name="variation_id"]');
			var vid = vidEl && vidEl.value ? parseInt(vidEl.value, 10) : 0;
			// Variable product without a chosen option: block right here with
			// its own message instead of bouncing through a page reload.
			if (cart.classList.contains('variations_form') && !vid) {
				e.preventDefault();
				showError(form.getAttribute('data-err-variation') || 'Please choose a product option before ordering.');
				cart.scrollIntoView({ behavior: 'smooth', block: 'center' });
				return;
			}
			form.querySelectorAll('input.qo-var').forEach(function (el) { el.remove(); });
			function clone(name, value) {
				var i = document.createElement('input');
				i.type = 'hidden'; i.name = name; i.value = value; i.className = 'qo-var';
				form.appendChild(i);
			}
			if (vid) clone('variation_id', String(vid));
			cart.querySelectorAll('select[name^="attribute_"], input[name^="attribute_"]').forEach(function (el) {
				if (el.value) clone(el.name, el.value);
			});
			fireEvents(vid);
		});
	}
})();

/* ---------- Live search suggestions ---------- */
(function () {
	// Fallbacks — cached pages or LiteSpeed JS defer can strip the localized
	// CT_SEARCH object; the feature must still work without it.
	var CT = (typeof CT_SEARCH !== 'undefined') ? CT_SEARCH : {};
	var ajax = CT.ajax || '/wp-admin/admin-ajax.php';
	var viewAll = CT.viewAll || 'View all results';
	var noResults = CT.noResults || 'No products found';
	var forms = document.querySelectorAll('form.header-search-form, form[role="search"]');
	forms.forEach(function (form) {
		if (form.dataset.ctSearchBound) return;
		var input = form.querySelector('.search-field, input[name="s"]');
		if (!input) return;
		form.dataset.ctSearchBound = '1';
		var box = document.createElement('div');
		box.className = 'search-results';
		// The form has overflow:hidden (rounded-corner clipping) which would
		// hide the dropdown — attach it to the parent wrapper instead.
		var host = form.parentElement || form;
		if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
		host.appendChild(box);
		var timer = null;

		function hide() { box.classList.remove('open'); }
		input.addEventListener('input', function () {
			clearTimeout(timer);
			var q = input.value.trim();
			if (q.length < 2) { hide(); return; }
			timer = setTimeout(function () {
				box.innerHTML = '<div class="sr-loading">...</div>';
				box.classList.add('open');
				fetch(ajax + '?action=ct_live_search&q=' + encodeURIComponent(q))
					.then(function (r) { return r.json(); })
					.then(function (res) {
						var items = (res && res.data) || [];
						if (!items.length) { box.innerHTML = '<div class="sr-empty">' + noResults + '</div>'; return; }
						box.innerHTML = items.map(function (p) {
							return '<a class="sr-item" href="' + p.url + '">' +
								'<img src="' + p.img + '" alt="">' +
								'<span class="sr-item-info"><span class="sr-item-title">' + p.title + '</span>' +
								'<span class="sr-item-price">' + p.price + '</span></span></a>';
						}).join('') +
						'<a class="sr-all" href="' + form.action + '?s=' + encodeURIComponent(q) + '&post_type=product">' + viewAll + '</a>';
					})
					.catch(function () { box.innerHTML = '<div class="sr-empty">' + noResults + '</div>'; });
			}, 300);
		});
		input.addEventListener('blur', function () { setTimeout(hide, 200); });
		input.addEventListener('focus', function () { if (box.innerHTML && input.value.trim().length >= 2) box.classList.add('open'); });
	});
})();

/* Checkout editable cart — qty change / item remove, then refresh totals. */
(function () {
	var doing = false;
	var ctAjax = (typeof CT_SEARCH !== 'undefined' && CT_SEARCH.ajax) ? CT_SEARCH.ajax : '/wp-admin/admin-ajax.php';
	function checkoutCart(key, qty) {
		if (doing) return;
		doing = true;
		var fd = new FormData();
		fd.append('action', 'ct_checkout_cart');
		fd.append('key', key);
		if (qty !== null) fd.append('qty', qty);
		fetch(ctAjax, { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res && res.success) {
					document.querySelectorAll('.mt-cart-count, .mbd-cart-count').forEach(function (b) {
						b.textContent = res.data.count;
					});
					if (window.jQuery) {
						window.jQuery(document.body).trigger('update_checkout');
						window.jQuery(document.body).trigger('wc_fragment_refresh');
					}
				}
			})
			.finally(function () { doing = false; });
	}
	document.addEventListener('change', function (e) {
		if (e.target.classList && e.target.classList.contains('ct-checkout-qty')) {
			checkoutCart(e.target.dataset.key, e.target.value);
		}
	});
	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('.ct-checkout-remove');
		if (btn) {
			e.preventDefault();
			checkoutCart(btn.dataset.key, 0);
		}
	});
})();

/* ---------- Native tracking events (inc/tracking.php) ---------- */
(function () {
	// window.ctTrk is printed in wp_head by the tracking module — same for
	// every visitor, so it is safe inside LiteSpeed-cached pages. metaMode:
	// 'server' = CAPI owns Meta funnel events, 'browser' = pixel-only,
	// 'off' = no Meta channel configured.
	var metaMode = (window.ctTrk && window.ctTrk.metaMode) || 'browser';
	var ctDay = new Date().toISOString().slice(0, 10);
	// sessionStorage dedupe flag — same keys the intent module uses, so an
	// order-CTA click and a real add/checkout never count twice per day.
	function ctFlag(key) {
		try {
			if (sessionStorage.getItem(key)) return true;
			sessionStorage.setItem(key, '1');
		} catch (e) { /* storage blocked — Meta-side event_id dedup still applies */ }
		return false;
	}
	function eid(p) {
		return p + '-' + Date.now().toString(36) + '-' + Math.random().toString(36).substr(2, 8);
	}

	// ViewContent / view_item — window.ctProduct is product-level data
	// printed on single product pages (cache-safe, identical for all).
	var p = window.ctProduct;
	if (p && p.cid) {
		try {
			if (window.fbq && 'off' !== metaMode) {
				// cids = parent + variation ids on variable products so the
				// catalog matches whichever id space the feed exported.
				var vcIds = (p.cids && p.cids.length) ? p.cids : [p.cid];
				window.fbq('track', 'ViewContent', { content_ids: vcIds, content_name: p.name, content_type: 'product', value: p.price, currency: p.currency }, { eventID: eid('vc-' + p.id) });
			}
			var vItem = { item_id: String(p.cid), item_name: p.name, price: p.price };
			if (window.gtag) {
				window.gtag('event', 'view_item', { currency: p.currency, value: p.price, items: [vItem] });
			}
			if (window.dataLayer) {
				window.dataLayer.push({ event: 'view_item', ecommerce: { currency: p.currency, value: p.price, items: [vItem] } });
			}
		} catch (e) { /* pixel blocked — page already rendered */ }
	}

	// AddToCart on WC's AJAX adds (loop buttons). Meta: 'server' mode is
	// covered by the CAPI call inside woocommerce_add_to_cart — browser
	// stays quiet; 'browser' mode fires fbq as the only Meta copy.
	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart', function (e, fragments, hash, btn) {
			var cid = btn && btn.getAttribute ? (btn.getAttribute('data-product_sku') || btn.getAttribute('data-product_id')) : '';
			if (!cid) { return; }
			var item = { item_id: String(cid), quantity: 1 };
			try {
				// fbq copy dedupes against a same-day CTA-click intent for
				// this product (server mode dedupes via the CAPI event ID).
				var pid = btn.getAttribute('data-product_id') || cid;
				if (window.fbq && 'browser' === metaMode && !ctFlag('ctAtc_' + pid + '_' + ctDay)) {
					window.fbq('track', 'AddToCart', { content_ids: [String(cid)], content_type: 'product' }, { eventID: eid('atc-' + cid) });
				}
				if (window.gtag) { window.gtag('event', 'add_to_cart', { items: [item] }); }
				if (window.dataLayer) { window.dataLayer.push({ event: 'add_to_cart', ecommerce: { items: [item] } }); }
			} catch (err) { /* tracking must never break the cart */ }
		});
	}

	// begin_checkout on the checkout page (a no-cache context). The fbq
	// copy dedupes against a Quick-Order typing IC fired earlier today;
	// GA4/GTM copies are unaffected — their funnel position stays.
	if (document.body.classList.contains('woocommerce-checkout')) {
		try {
			if (window.fbq && 'browser' === metaMode && !ctFlag('ctIc_' + ctDay)) {
				window.fbq('track', 'InitiateCheckout', {}, { eventID: eid('ic') });
			}
			if (window.gtag) { window.gtag('event', 'begin_checkout', {}); }
			if (window.dataLayer) { window.dataLayer.push({ event: 'begin_checkout' }); }
		} catch (e) { /* ignore */ }
	}
})();

/* ---------- Meta intent events: order-CTA click → ATC, typing → IC ---------- */
(function () {
	var form = document.getElementById('quickOrderForm');
	if (!form || form.getAttribute('data-track') !== '1') return;
	// ctTrk.intent=false → merchant switched intent events off. With the
	// module off entirely (pasted-pixel setups) ctTrk is absent and the
	// form's data-track is the gate, matching the PHP $qo_track logic.
	if (window.ctTrk && window.ctTrk.intent === false) return;
	var metaMode = form.getAttribute('data-trk-mode') || (window.ctTrk && window.ctTrk.metaMode) || 'browser';
	var pid = form.getAttribute('data-pid') || '';
	if (!pid) return;
	var ajax = (typeof CT_SEARCH !== 'undefined' && CT_SEARCH.ajax) ? CT_SEARCH.ajax : '/wp-admin/admin-ajax.php';
	var cart = document.querySelector('form.cart');
	var day = new Date().toISOString().slice(0, 10);
	var price = parseFloat(form.getAttribute('data-price')) || 0;
	var name = form.getAttribute('data-name') || '';
	var cur = form.getAttribute('data-currency') || 'BDT';

	function variationId() {
		var el = cart ? cart.querySelector('input[name="variation_id"]') : null;
		return el && el.value ? String(el.value) : '0';
	}
	function valueFor(vid) {
		// A chosen variation may carry a different price — same lookup
		// the submit-time events use against WC's variation data.
		var p = price, json = cart ? cart.getAttribute('data-product_variations') : '';
		if (vid && '0' !== vid && json) {
			try {
				JSON.parse(json).forEach(function (v) {
					if (parseInt(v.variation_id, 10) === parseInt(vid, 10) && v.display_price) { p = v.display_price; }
				});
			} catch (e) { /* malformed variation data — keep the base price */ }
		}
		return Math.round(p * 100) / 100;
	}
	function flag(key) {
		try {
			if (sessionStorage.getItem(key)) return true;
			sessionStorage.setItem(key, '1');
		} catch (e) { /* storage blocked — server mode still dedupes by event ID */ }
		return false;
	}
	function eid(p) { return p + '-' + Date.now().toString(36) + '-' + Math.random().toString(36).substr(2, 8); }
	function postIntent(intent) {
		// Stable browser id — the endpoint drops pings without one, so
		// raw scripts can't forge funnel events. Same get-or-create the
		// capture module uses; whichever runs first wins for both.
		var lid = '';
		try {
			lid = localStorage.getItem('ct_lead') || '';
			if (!/^[a-z0-9]{16,64}$/.test(lid)) {
				lid = '';
				for (var i = 0; i < 32; i++) {
					lid += 'abcdefghijklmnopqrstuvwxyz0123456789'.charAt(Math.floor(Math.random() * 36));
				}
				localStorage.setItem('ct_lead', lid);
			}
		} catch (e) { lid = ''; }
		var fd = new FormData();
		fd.append('action', 'ct_trk_intent');
		fd.append('intent', intent);
		fd.append('product_id', pid);
		fd.append('variation_id', variationId());
		fd.append('lead_id', lid);
		fetch(ajax, { method: 'POST', credentials: 'same-origin', keepalive: true, body: fd }).catch(function () {});
	}

	// Engagement gate — a CTA click only counts as AddToCart after the
	// visitor has BOTH spent 10s+ on the page AND interacted once
	// (scroll 35%+, gallery/reviews/features/variation/qty/delivery).
	// Visual-check taps get filtered out of the signal; a real buyer is
	// never lost because the submit fallback force-fires and any real
	// add_to_cart produces the same event ID server-side.
	var pageT0 = Date.now();
	var engaged = false;
	function markEngaged() { engaged = true; }
	document.addEventListener('scroll', function () {
		if (engaged) return;
		var doc = document.documentElement;
		var depth = doc.scrollHeight - window.innerHeight;
		if (depth > 0 && (window.pageYOffset / depth) >= 0.35) markEngaged();
	}, { passive: true });
	document.addEventListener('click', function (e) {
		if (engaged) return;
		var t = e.target.closest && e.target.closest('.ct-features-toggle, .ct-var-btn, .ct-carousel-prev, .ct-carousel-next, .ct-carousel-dots button, .ct-lb-open, .woocommerce-product-gallery');
		if (t) markEngaged();
	});
	document.addEventListener('change', function (e) {
		if (engaged || !e.target || !e.target.name) return;
		if (e.target.classList.contains('qty') || e.target.name.indexOf('attribute_') === 0 || 'qo_dc_zone' === e.target.name) markEngaged();
	});

	// Flag-guarded so a call is once per session+product+day — parent-
	// scoped like the server event ID, so a click before a variation
	// choice and the real add after it stay ONE AddToCart. The QO
	// submit handler calls both with force=true — a valid submission is
	// maximum intent and skips the gates entirely.
	window.ctFireAtc = function (force) {
		if (!force && !(engaged && Date.now() - pageT0 >= 10000)) return;
		var vid = variationId();
		var cid = '0' !== vid ? vid : pid;
		if (flag('ctAtc_' + pid + '_' + day)) return;
		if ('server' === metaMode) {
			postIntent('atc');
		} else if (window.fbq) {
			window.fbq('track', 'AddToCart', { content_ids: [String(cid)], content_name: name, content_type: 'product', value: valueFor(vid), currency: cur, num_items: 1 }, { eventID: eid('atc') });
		}
	};
	window.ctFireIc = function (force) {
		if (!force) {
			var nm = form.querySelector('[name="qo_name"]');
			var ph = form.querySelector('[name="qo_phone"]');
			var nmOk = nm && nm.value.trim().length >= 3;
			var phOk = ph && ph.value.replace(/\D/g, '').length >= 6;
			if (!(nmOk && phOk)) return;
		}
		if (flag('ctIc_' + day)) return;
		if ('server' === metaMode) {
			postIntent('ic');
		} else if (window.fbq) {
			var vid = variationId();
			var cid = '0' !== vid ? vid : pid;
			window.fbq('track', 'InitiateCheckout', { content_ids: [String(cid)], content_type: 'product', value: valueFor(vid), currency: cur, num_items: 1 }, { eventID: eid('ic') });
		}
	};

	// The three paths into the Quick Order form — the toggle, the
	// "Order Now" repeat CTA after reviews, and the sticky mobile bar
	// in QO mode. Engaged click = order intent → AddToCart.
	document.addEventListener('click', function (e) {
		var hit = e.target.closest && e.target.closest('#quickOrderToggle, .ct-repeat-cta');
		if (!hit) {
			var sb = e.target.closest && e.target.closest('.ct-sticky-atc-btn');
			var bar = sb && sb.closest('.ct-sticky-atc');
			if (bar && 'qo' === bar.getAttribute('data-mode')) hit = sb;
		}
		if (hit) window.ctFireAtc();
	});

	// A real name + phone forming inside the order form = checkout
	// intent → IC (same "lead-worthy" bar as abandoned capture).
	// The honeypot input can never receive real typing; explicit anyway.
	form.addEventListener('input', function (e) {
		if (e.target && 'qo_website' === e.target.name) return;
		window.ctFireIc();
	});
})();

/* ---------- Fake-order guard: JS-presence token ---------- */
(function () {
	// Fill every ct_ts hidden field (Quick Order form + checkout) with the
	// load-time unix timestamp. A headless POST of the cached form arrives
	// with it empty — the server bounces those. Always fresh, even on
	// LiteSpeed-cached pages, because it runs client-side at load.
	var ts = String(Math.floor(Date.now() / 1000));
	document.querySelectorAll('input[name="ct_ts"]').forEach(function (el) {
		el.value = ts;
	});
})();

/* ---------- Ad attribution capture (UTM / fbclid / gclid) ---------- */
(function () {
	var KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid'];
	try {
		var q = new URLSearchParams(location.search), got = {}, found = false;
		KEYS.forEach(function (k) { var v = q.get(k); if (v) { got[k] = v; found = true; } });
		if (found) {
			got.ct_landing = location.href.split('#')[0];
			localStorage.setItem('ct_attr', JSON.stringify(got));
		}
		var stored = JSON.parse(localStorage.getItem('ct_attr') || '{}');
		document.querySelectorAll('input.ct-utm').forEach(function (el) {
			el.value = stored[el.dataset.param] || '';
		});
	} catch (e) { /* storage unavailable — skip */ }
})();

/* ---------- Sticky mobile Add to Cart / Quick Order ---------- */
(function () {
	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('.ct-sticky-atc-btn');
		if (!btn) return;
		var bar = btn.closest('.ct-sticky-atc');
		// COD-first mode: land on the Quick Order form, opening it if folded.
		if (bar && bar.getAttribute('data-mode') === 'qo') {
			var qo = document.getElementById('quickOrder');
			var qoForm = document.getElementById('quickOrderForm');
			if (qoForm && qoForm.hasAttribute('hidden')) qoForm.removeAttribute('hidden');
			if (qo) { qo.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
		}
		var real = document.querySelector('form.cart .single_add_to_cart_button');
		if (real && !real.classList.contains('disabled')) {
			real.click();
		} else {
			var form = document.querySelector('form.cart');
			if (form) form.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}
	});
})();

/* ---------- Abandoned checkout capture ---------- */
(function () {
	var timer = null;
	var ctAjax2 = (typeof CT_SEARCH !== 'undefined' && CT_SEARCH.ajax) ? CT_SEARCH.ajax : '/wp-admin/admin-ajax.php';
	// Stable per-browser lead id — a guest's WC session id regenerates on
	// every request while no session cookie is pinned, which used to make
	// each keystroke-capture a new row. localStorage survives even FB
	// in-app browsers where cookies are flaky.
	var leadId = '';
	try {
		leadId = localStorage.getItem('ct_lead') || '';
		if (!/^[a-z0-9]{16,64}$/i.test(leadId)) {
			leadId = '';
			for (var i = 0; i < 32; i++) {
				leadId += 'abcdefghijklmnopqrstuvwxyz0123456789'.charAt(Math.floor(Math.random() * 36));
			}
			localStorage.setItem('ct_lead', leadId);
		}
	} catch (e) { leadId = ''; }
	// The order forms carry the same id — the server marks this browser's
	// lead row converted when the order lands, even with a partial phone.
	document.querySelectorAll('input.ct-lead-id').forEach(function (el) {
		el.value = leadId;
	});
	function send(source, fields, beacon) {
		var fd = new FormData();
		fd.append('action', 'ct_abandoned_capture');
		fd.append('source', source);
		fd.append('lead_id', leadId);
		Object.keys(fields).forEach(function (k) {
			var v = fields[k];
			if (v && typeof v === 'object') {
				Object.keys(v).forEach(function (kk) { fd.append(k + '[' + kk + ']', v[kk]); });
			} else {
				fd.append(k, v);
			}
		});
		if (beacon && navigator.sendBeacon && navigator.sendBeacon(ctAjax2, fd)) {
			return;
		}
		fetch(ctAjax2, { method: 'POST', credentials: 'same-origin', body: fd, keepalive: !!beacon }).catch(function () {});
	}
	// Attribution hidden inputs live inside both order forms — keep them on
	// the lead so a recovered order still credits the ad that brought it.
	function collectUtm(form) {
		var out = {};
		form.querySelectorAll('input.ct-utm').forEach(function (el) {
			if (el.value) { out[el.dataset.param] = el.value; }
		});
		return out;
	}
	function grab(form, names) {
		var out = {};
		names.forEach(function (n) {
			var el = form.querySelector('[name="' + n + '"]');
			out[n] = el ? String(el.value).trim() : '';
		});
		return out;
	}

	// Time-to-fill per form — first keystroke to submit. Bots paste a
	// whole form in milliseconds; humans take seconds.
	var started = {};

	var co = document.querySelector('form.checkout, form.woocommerce-checkout');
	if (co) {
		var coData = function () {
			var g = grab(co, ['billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email', 'billing_address_1', 'billing_city']);
			return {
				name: (g.billing_first_name + ' ' + g.billing_last_name).trim(),
				phone: g.billing_phone,
				email: g.billing_email,
				address: (g.billing_address_1 + ' ' + g.billing_city).trim(),
				utm: collectUtm(co)
			};
		};
		co.addEventListener('input', function () {
			if (!started.co) started.co = Date.now();
			clearTimeout(timer);
			timer = setTimeout(function () {
				var d = coData();
				if (d.phone.length >= 6 || d.email.length >= 5 || d.name.length >= 3) send('checkout', d);
			}, 800);
		});
		// The debounce loses whatever was typed in the final <800ms before
		// submit — beacon the complete snapshot as the page navigates.
		co.addEventListener('submit', function () {
			var d = coData();
			if (started.co) d.fill_ms = String(Date.now() - started.co);
			send('checkout', d, true);
		});
	}

	var qo = document.getElementById('quickOrderForm');
	if (qo) {
		var qoData = function () {
			var g = grab(qo, ['qo_name', 'qo_phone', 'qo_email', 'qo_address', 'product_id', 'qo_qty']);
			// variation_id lives in the WC cart form until submit-time
			// cloning — read it there so the recovered order keeps
			// the chosen option. dc_zone keeps the delivery charge.
			var cartForm = document.querySelector('form.cart');
			var vidEl = cartForm ? cartForm.querySelector('input[name="variation_id"]') : null;
			var dz = qo.querySelector('input[name="qo_dc_zone"]:checked');
			return {
				name: g.qo_name, phone: g.qo_phone, email: g.qo_email, address: g.qo_address,
				product_id: g.product_id, qty: g.qo_qty,
				variation_id: vidEl && vidEl.value ? vidEl.value : '',
				dc_zone: dz ? dz.value : '',
				utm: collectUtm(qo)
			};
		};
		qo.addEventListener('input', function () {
			if (!started.qo) started.qo = Date.now();
			clearTimeout(timer);
			timer = setTimeout(function () {
				var d = qoData();
				if (d.phone.length >= 6 || d.name.length >= 3) {
					send('quick_order', d);
				}
			}, 800);
		});
		qo.addEventListener('submit', function () {
			var d = qoData();
			if (started.qo) d.fill_ms = String(Date.now() - started.qo);
			send('quick_order', d, true);
		});
		// After a ?qo=error reload the form reopens prefilled — no input
		// event ever fires, so capture the restored values once on load.
		if (new URLSearchParams(location.search).get('qo') === 'error') {
			var d0 = qoData();
			if (d0.phone.length >= 6 || d0.name.length >= 3) send('quick_order', d0);
		}
	}
})();

/* ---------- Landing carousel + review lightbox + repeat CTA ---------- */
(function () {
	document.querySelectorAll('.ct-carousel').forEach(function (track) {
		var slides = track.querySelectorAll('.ct-carousel-slide');
		if (!slides.length) return;
		var wrap = track.closest('.ct-reviews') || track.parentElement;
		var prev = wrap ? wrap.querySelector('.ct-carousel-prev') : null;
		var next = wrap ? wrap.querySelector('.ct-carousel-next') : null;
		var dotsWrap = wrap ? wrap.querySelector('.ct-carousel-dots') : null;
		var dots = [];

		function slideW() {
			return slides[0].offsetWidth + parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap || 0);
		}
		if (dotsWrap && slides.length > 1) {
			slides.forEach(function (s, i) {
				var d = document.createElement('button');
				d.type = 'button';
				d.setAttribute('aria-label', 'Go to review ' + (i + 1));
				if (i === 0) d.classList.add('active');
				d.addEventListener('click', function () {
					track.scrollTo({ left: i * slideW(), behavior: 'smooth' });
				});
				dotsWrap.appendChild(d);
			});
			dots = dotsWrap.querySelectorAll('button');
			track.addEventListener('scroll', function () {
				var idx = Math.round(track.scrollLeft / slideW());
				dots.forEach(function (d, i) { d.classList.toggle('active', i === idx); });
			}, { passive: true });
		}
		if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -slideW(), behavior: 'smooth' }); });
		if (next) next.addEventListener('click', function () { track.scrollBy({ left: slideW(), behavior: 'smooth' }); });
	});

	/* Tap-to-zoom lightbox for review screenshots. */
	var lb;
	function openLb(src) {
		if (!lb) {
			lb = document.createElement('div');
			lb.className = 'ct-lightbox';
			lb.innerHTML = '<button type="button" class="ct-lb-close" aria-label="Close">&times;</button><img alt="">';
			document.body.appendChild(lb);
			lb.addEventListener('click', function (e) {
				if (!e.target || 'IMG' !== e.target.tagName) closeLb();
			});
			document.addEventListener('keydown', function (e) {
				if ('Escape' === e.key) closeLb();
			});
		}
		lb.querySelector('img').src = src;
		lb.classList.add('open');
		document.body.style.overflow = 'hidden';
	}
	function closeLb() {
		if (!lb) return;
		lb.classList.remove('open');
		document.body.style.overflow = '';
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a.ct-lb-open');
		if (!a) return;
		e.preventDefault();
		openLb(a.getAttribute('href'));
	});

	/* Product video modal — facade pattern. The page only carries the ytimg
	   thumbnail; the youtube-nocookie iframe is injected on click, so zero
	   YouTube JS loads until the customer actually presses play. */
	var vlb, vlbOpener;
	function openVid(id, opener) {
		if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;
		vlbOpener = opener || null;
		if (!vlb) {
			vlb = document.createElement('div');
			vlb.className = 'ct-vdrawer';
			vlb.innerHTML = '<div class="ct-vd-panel" role="dialog" aria-modal="true" aria-label="Product video"><div class="ct-vd-head"><span class="ct-vd-title"></span><button type="button" class="ct-vd-close" aria-label="Close">&times;</button></div><div class="ct-vid-frame"></div></div>';
			document.body.appendChild(vlb);
			vlb.querySelector('.ct-vd-close').addEventListener('click', closeVid);
			vlb.addEventListener('click', function (e) {
				if (!e.target || !e.target.closest('.ct-vd-panel')) closeVid();
			});
			document.addEventListener('keydown', function (e) {
				if ('Escape' === e.key) closeVid();
			});
		}
		var title = opener && opener.querySelector('.ct-vc-text strong');
		vlb.querySelector('.ct-vd-title').textContent = title ? title.textContent.trim() : 'Product video';
		vlb.querySelector('.ct-vid-frame').innerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&modestbranding=1" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen title="Product video"></iframe>';
		vlb.classList.toggle('ct-vd-vertical', !!(opener && '1' === opener.getAttribute('data-vertical')));
		vlb.classList.add('open');
		document.body.style.overflow = 'hidden';
		vlb.querySelector('.ct-vd-close').focus();
	}
	function closeVid() {
		if (!vlb) return;
		vlb.classList.remove('open');
		vlb.querySelector('.ct-vid-frame').innerHTML = '';
		document.body.style.overflow = '';
		if (vlbOpener) {
			vlbOpener.focus();
			vlbOpener = null;
		}
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a.ct-video-open');
		if (!a) return;
		e.preventDefault();
		openVid(a.getAttribute('data-vid'), a);
	});

	/* Savings bar on variable products — WC only resolves the picked
	   variation's price client-side; found_variation carries the display
	   prices so we compute OFF% + saved amount like the PHP path. Currency
	   format rides in data-* so a non-BDT store still renders correctly. */
	var saveVar = document.querySelector('.ct-save-var');
	var varForm = document.querySelector('form.variations_form');
	function ctSaveFmt(v, bar) {
		var dec = parseInt(bar.getAttribute('data-decimals') || '2', 10);
		var tsep = bar.getAttribute('data-tsep') || ',';
		var dsep = bar.getAttribute('data-dsep') || '.';
		var sym = bar.getAttribute('data-symbol') || '';
		var parts = v.toFixed(dec).split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, tsep);
		return sym + parts.join(dsep);
	}
	if (saveVar && varForm && window.jQuery) {
		window.jQuery(varForm).on('found_variation', function (e, v) {
			var reg = parseFloat(v && v.display_regular_price);
			var sale = parseFloat(v && v.display_price);
			if (!(reg > 0 && sale > 0 && sale < reg)) {
				saveVar.hidden = true;
				return;
			}
			saveVar.querySelector('.ct-save-off').textContent = Math.round((reg - sale) / reg * 100) + '% OFF';
			var txt = saveVar.querySelector('.ct-save-txt');
			txt.textContent = saveVar.getAttribute('data-label') + ' ';
			var amt = document.createElement('strong');
			amt.textContent = ctSaveFmt(reg - sale, saveVar);
			txt.appendChild(amt);
			saveVar.hidden = false;
		});
		window.jQuery(varForm).on('reset_data hide_variation', function () {
			saveVar.hidden = true;
		});
	}

	/* Repeat CTA after reviews — lands on the Quick Order form (opens it
	   when folded), falls back to the cart form when QO is disabled. */
	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('.ct-repeat-cta');
		if (!btn) return;
		var qoForm = document.getElementById('quickOrderForm');
		if (qoForm && qoForm.hasAttribute('hidden')) qoForm.removeAttribute('hidden');
		var target = document.getElementById('quickOrder') || document.querySelector('form.cart');
		if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
	});
})();

/* ---------- Mobile tabs -> accordion (landing style) ---------- */
(function () {
	if (!document.body.classList.contains('ct-tabs-accordion')) return;
	var tabs = document.querySelector('.woocommerce-tabs');
	if (!tabs) return;
	var links = tabs.querySelectorAll('ul.tabs li a');
	var panels = tabs.querySelectorAll('.panel');
	if (!links.length || !panels.length) return;
	panels.forEach(function (panel, i) {
		var link = links[i];
		if (!link) return;
		var h = document.createElement('button');
		h.type = 'button';
		h.className = 'ct-acc-header';
		h.innerHTML = '<span></span><span class="ct-acc-chev" aria-hidden="true"></span>';
		h.firstChild.textContent = link.textContent;
		h.addEventListener('click', function () {
			var open = !panel.classList.contains('ct-acc-open');
			panel.classList.toggle('ct-acc-open', open);
			h.classList.toggle('open', open);
			panel.style.display = open ? 'block' : 'none';
		});
		panel.parentNode.insertBefore(h, panel);
		if (getComputedStyle(panel).display !== 'none') {
			panel.classList.add('ct-acc-open');
			h.classList.add('open');
		}
	});
})();

/* ---------- Variation pill buttons (landing style) ---------- */
/* WC keeps the real <select> — its own variation JS still computes
   variation_id, price and availability. We only skin it: build buttons,
   mirror clicks into the select, and sync disabled/selected state from
   WC's option recalculation events. No JS = native dropdown (graceful). */
(function () {
	if (!document.body.classList.contains('ct-var-btns')) return;
	var form = document.querySelector('form.variations_form');
	if (!form) return;

	function syncButtons() {
		form.querySelectorAll('.variations select').forEach(function (sel) {
			var group = sel.parentNode && sel.parentNode.querySelector('.ct-var-btns-wrap');
			if (!group) return;
			group.querySelectorAll('.ct-var-btn').forEach(function (b) {
				var opt = sel.querySelector('option[value="' + b.dataset.value + '"]');
				b.disabled = !!(opt && opt.disabled);
				b.classList.toggle('selected', sel.value === b.dataset.value);
			});
		});
	}

	form.querySelectorAll('.variations select').forEach(function (sel) {
		var group = document.createElement('div');
		group.className = 'ct-var-btns-wrap';
		var any = false;
		sel.querySelectorAll('option').forEach(function (opt) {
			if (!opt.value) return;
			any = true;
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'ct-var-btn';
			b.dataset.value = opt.value;
			b.textContent = opt.text;
			b.disabled = !!opt.disabled;
			b.addEventListener('click', function () {
				if (b.disabled) return;
				sel.value = b.dataset.value;
				if (window.jQuery) {
					window.jQuery(sel).trigger('change');
				} else {
					sel.dispatchEvent(new Event('change', { bubbles: true }));
				}
				group.querySelectorAll('.ct-var-btn').forEach(function (x) {
					x.classList.toggle('selected', x === b);
				});
			});
			group.appendChild(b);
		});
		if (!any) return;
		sel.classList.add('ct-var-select-hidden');
		sel.parentNode.insertBefore(group, sel.nextSibling);
	});
	syncButtons();

	// WC fires these on the variations form when it recalculates which
	// option combinations are still purchasable, and on "Clear".
	if (window.jQuery) {
		window.jQuery(form).on('woocommerce_update_variation_values reset_variations check_variations', syncButtons);
	}
})();

/* ---------- Key Features dropdown (open on click, close on outside) ---------- */
(function () {
	document.addEventListener('click', function (e) {
		var wrap = document.querySelector('.ct-features-wrap');
		if (!wrap) return;
		var list = wrap.querySelector('.ct-features');
		var toggle = e.target.closest && e.target.closest('.ct-features-toggle');
		if (toggle && wrap.contains(toggle)) {
			var open = wrap.classList.toggle('open');
			if (list) list.hidden = !open;
			return;
		}
		if (!wrap.contains(e.target) && wrap.classList.contains('open')) {
			wrap.classList.remove('open');
			if (list) list.hidden = true;
		}
	});
})();

/* ---------- Compact description preview expand/collapse ---------- */
(function () {
	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('.ct-desc-toggle');
		if (!btn) return;
		var preview = btn.closest('.ct-desc-preview');
		if (!preview) return;
		var open = preview.classList.toggle('open');
		btn.classList.toggle('open', open);
		var label = btn.querySelector('.ct-desc-label');
		if (label) {
			label.textContent = open ? btn.dataset.less : btn.dataset.more;
		}
	});
})();

/* ---------- Delivery chip .checked fallback (browsers without :has()) ---------- */
(function () {
	if (window.CSS && CSS.supports && CSS.supports('selector(:has(*))')) return;
	document.addEventListener('change', function (e) {
		if (!e.target || 'qo_dc_zone' !== e.target.name) return;
		document.querySelectorAll('.qo-delivery label').forEach(function (l) {
			l.classList.toggle('checked', l.contains(e.target));
		});
	});
})();

/* ---------- Spin Wheel — lucky offers ---------- */
(function () {
	var shell = document.getElementById('ctWheel');
	var remShell = document.getElementById('ctWheelRemind');
	if (!shell && !remShell) return;

	var pid = shell ? (parseInt(shell.getAttribute('data-pid'), 10) || 0) : 0;
	var ajax = (typeof CT_SEARCH !== 'undefined' && CT_SEARCH.ajax) ? CT_SEARCH.ajax : '/wp-admin/admin-ajax.php';
	var $ = function (id) { return document.getElementById(id); };
	var launch = $('ctWheelLaunch'), overlay = $('ctWheelOverlay'), stage = $('ctWheelStage'),
		result = $('ctWheelResult'), disc = $('ctWheelDisc'), errBox = $('ctWheelErr'),
		phoneWrap = $('ctWheelPhone'), phoneIn = $('ctWheelPhoneInput'),
		spinBtn = $('ctWheelSpin'), hint = $('ctWheelHint');

	var set = null, slices = [], step = 0, curRot = 0, spinning = false, opened = false, builtW = 0,
		cruise = null, remSet = null, remHrs = 0, remindOpen = false;
	var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function lsGet(k) { try { return localStorage.getItem(k) || ''; } catch (e) { return ''; } }
	function lsSet(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
	function lsDel(k) { try { localStorage.removeItem(k); } catch (e) {} }
	function ssGet(k) { try { return sessionStorage.getItem(k) || ''; } catch (e) { return ''; } }
	function ssSet(k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} }
	function ssDel(k) { try { sessionStorage.removeItem(k); } catch (e) {} }
	function leadId() {
		var l = lsGet('ct_lead');
		return /^[a-z0-9]{16,64}$/i.test(l) ? l : '';
	}
	function err(msg) {
		if (!errBox) return;
		errBox.textContent = msg;
		errBox.hidden = !msg;
	}
	function copyCode(code, done) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(code).then(done, done);
			return;
		}
		var t = document.createElement('textarea');
		t.value = code; document.body.appendChild(t); t.select();
		try { document.execCommand('copy'); } catch (e) {}
		document.body.removeChild(t); done();
	}
	// Stats ping — fire-and-forget; the funnel counters feed the
	// WooCommerce → Spin Wheel stats line. Token + honeypot ride from
	// whichever shell exists on this page (wheel or reminder card).
	function ping(ev) {
		var root = shell || remShell || document;
		var ts = root.querySelector('input[name="ct_ts"]');
		var hp = root.querySelector('input[name="sw_website"]');
		var b = new FormData();
		b.append('action', 'ct_sw_event');
		b.append('ev', ev);
		b.append('ct_ts', ts ? ts.value : '');
		b.append('sw_website', hp ? hp.value : '');
		fetch(ajax, { method: 'POST', credentials: 'same-origin', keepalive: true, body: b }).catch(function () {});
	}
	function fillQo(code) {
		var f = document.getElementById('qoCoupon');
		if (f) f.value = code || '';
		// Visible confirmation inside the Quick Order area so the buyer
		// sees the discount carried — hidden fields alone read as "did
		// it work?" to non-technical shoppers.
		var qo = document.getElementById('quickOrderForm');
		if (qo && code && !qo.querySelector('.ct-wheel-qo-note')) {
			var n = document.createElement('p');
			n.className = 'ct-wheel-qo-note';
			n.textContent = '✓ ' + code + ' — offer applied to this order';
			qo.insertBefore(n, qo.querySelector('.qo-submit'));
		}
	}
	// A stored code from an earlier page re-fills the hidden QO field —
	// the customer does not need to spin again or re-copy anything.
	if (lsGet('ct_sw_code')) fillQo(lsGet('ct_sw_code'));

	// Phone-bound coupon bounce — let the buyer drop the stored code and
	// order at full price instead of staying stuck on the mismatch.
	var dropBtn = document.getElementById('qoDropCode');
	if (dropBtn) {
		dropBtn.addEventListener('click', function () {
			clearStored();
			var f = document.getElementById('qoCoupon');
			if (f) f.value = '';
			var n = document.querySelector('.ct-wheel-qo-note');
			if (n) n.parentNode.removeChild(n);
			dropBtn.disabled = true;
			dropBtn.textContent = dropBtn.getAttribute('data-done') || 'Offer removed — place your order';
		});
	}

	// Dev/merchant test reset — ?ct_sw_reset=1 wipes the stored win so a
	// fresh spin is possible without opening dev tools.
	if (/[?&]ct_sw_reset=1/.test(location.search)) {
		clearStored();
		lsDel('ct_sw_done');
		lsDel('ct_sw_snooze');
		ssDel('ct_sw_closed');
		var rf = document.getElementById('qoCoupon');
		if (rf) rf.value = '';
		var rn = document.querySelector('.ct-wheel-qo-note');
		if (rn) rn.parentNode.removeChild(rn);
	}

	/* ----- returning-winner reminder ----- */
	function clearStored() { lsDel('ct_sw_code'); lsDel('ct_sw_label'); lsDel('ct_sw_url'); lsDel('ct_sw_exp'); }
	function snooze() {
		var h = remSet && remSet.remindSnz ? remSet.remindSnz : 24;
		lsSet('ct_sw_snooze', String(Date.now() + h * 3600e3));
	}
	function snoozed() {
		var t = parseInt(lsGet('ct_sw_snooze'), 10) || 0;
		return t > 0 && Date.now() < t;
	}
	function hideRemindCard() {
		if (!remShell) return;
		remShell.classList.remove('show');
		setTimeout(function () { remShell.hidden = true; }, 280);
	}
	function wireRemindCard() {
		if (!remShell || remShell.getAttribute('data-wired')) return;
		remShell.setAttribute('data-wired', '1');
		var copy = $('ctWheelRemindCopy'), use = $('ctWheelRemindUse'),
			apply = $('ctWheelRemindApply'), later = $('ctWheelRemindLater');
		copy.textContent = remSet.remCopy || 'Copy';
		copy.onclick = function () {
			copyCode(lsGet('ct_sw_code'), function () { copy.textContent = remSet.remCopied || 'Copied!'; });
		};
		var qoForm = document.getElementById('quickOrderForm'), qo = document.getElementById('quickOrder');
		var hasQo = !!(qoForm && qo);
		if (hasQo) {
			use.textContent = remSet.remUse || remSet.qoText || 'Use in Quick Order';
			use.hidden = false;
			use.onclick = function () {
				hideRemindCard();
				armCart(url);
				if (qoForm.hasAttribute('hidden')) qoForm.removeAttribute('hidden');
				fillQo(lsGet('ct_sw_code'));
				qo.scrollIntoView({ behavior: 'smooth', block: 'center' });
			};
		}
		var url = lsGet('ct_sw_url');
		if (url && !hasQo) { apply.href = url; apply.textContent = remSet.remApply || remSet.applyText || 'Apply'; apply.hidden = false; }
		later.textContent = remSet.remDismiss || 'Later';
		later.onclick = function () { snooze(); hideRemindCard(); };
		$('ctWheelRemindX').onclick = function () { snooze(); hideRemindCard(); };
	}
	function showRemindCard() {
		if (!remShell) return;
		ping('remind');
		remShell.hidden = false;
		wireRemindCard();
		$('ctWheelRemindTitle').textContent = remSet.remTitle || '';
		$('ctWheelRemindSub').textContent = remSet.remSub || '';
		$('ctWheelRemindCode').textContent = lsGet('ct_sw_code');
		var exp = $('ctWheelRemindExp');
		if (remHrs > 0) {
			exp.textContent = (remSet.remValid || 'Valid for') + ' ' + remHrs + 'h';
			exp.hidden = false;
		}
		var lim = $('ctWheelRemindLimit');
		if (remSet.limitText) { lim.textContent = remSet.limitText; lim.hidden = false; }
		void remShell.offsetHeight;
		remShell.classList.add('show');
	}
	function showReminder() {
		var code = lsGet('ct_sw_code');
		if (!code || snoozed() || !remSet || !remSet.remindOn) return;
		showRemindCard();
	}
	function checkReminder() {
		var code = lsGet('ct_sw_code');
		if (!code || snoozed()) return;
		fetch(ajax + '?action=ct_wheel_status&code=' + encodeURIComponent(code), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (!j || !j.success || !j.data) return;
				if (!j.data.live) { clearStored(); return; }
				// Refresh the stored copy — a same-code re-issue keeps working.
				if (j.data.apply_url) lsSet('ct_sw_url', j.data.apply_url);
				if (j.data.label) lsSet('ct_sw_label', j.data.label);
				remHrs = parseInt(j.data.exp_hrs, 10) || 0;
				if (remHrs) lsSet('ct_sw_exp', String(remHrs));
				remSet = j.data.rem || remSet || (set && set.rem);
				if (!remSet || !remSet.remindOn) return;
				// Launcher hint switches to the returning-winner text.
				if (hint) {
					var m = $('ctWheelHintMsg');
					if (m) m.textContent = remSet.remTitle || '';
				}
				// Wheel pages greet the returning winner straight in the modal's
				// stored result; other pages get the small remind card.
				var remindFn = (shell && lsGet('ct_sw_done')) ? function () { remindOpen = true; ping('remind'); openModal(); }
					: showReminder;
				setTimeout(remindFn, Math.max(0, remSet.remindDelay || 8) * 1000);
			})
			.catch(function () {});
	}
	checkReminder();

	if (shell) {
		function buildWheel() {
			var n = slices.length;
			step = 360 / n;
			var parts = [];
			slices.forEach(function (s, i) {
				parts.push(s.color + ' ' + (i * step) + 'deg ' + ((i + 1) * step) + 'deg');
			});
			disc.style.background = 'conic-gradient(' + parts.join(',') + ')';
			disc.innerHTML = '';
			var rad = Math.max(50, (disc.clientWidth || 260) / 2 - 34);
			slices.forEach(function (s, i) {
				var lab = document.createElement('span');
				lab.className = 'ct-wheel-label';
				lab.textContent = s.label;
				lab.style.color = s.tcolor || '#fff';
				var a = i * step + step / 2;
				lab.style.transform = 'rotate(' + (a - 90) + 'deg) translate(' + rad + 'px,-50%)';
				disc.appendChild(lab);
			});
		}

		function openModal() {
			overlay.classList.add('open');
			document.body.classList.add('ct-wheel-lock');
			opened = true;
			// Rebuild once visible so label radius matches the real disc width.
			if (disc.clientWidth && disc.clientWidth !== builtW) { builtW = disc.clientWidth; buildWheel(); }
			// A stored win opens straight onto the result — that IS the
			// reminder a returning winner clicked the hint bubble for.
			if (set && lsGet('ct_sw_code') && lsGet('ct_sw_done')) showStoredResult(true);
		}
		function closeModal() {
			overlay.classList.remove('open');
			document.body.classList.remove('ct-wheel-lock');
			opened = false; // let the hint bubble nudge a closer later
			if (remindOpen) {
				snooze();
				remindOpen = false;
			}
			// Closed before spinning — one decline snoozes the auto-open
			// for this visit (unless the merchant picked "nudge" mode).
			if (!lsGet('ct_sw_done')) {
				ping('close');
				if (!set || 'nudge' !== set.closePolicy) ssSet('ct_sw_closed', '1');
			}
		}
		launch.addEventListener('click', openModal);
		$('ctWheelClose').addEventListener('click', closeModal);
		overlay.addEventListener('click', function (e) { if (e.target === overlay) closeModal(); });
		window.addEventListener('resize', function () {
			if (opened && disc.clientWidth && disc.clientWidth !== builtW) { builtW = disc.clientWidth; buildWheel(); }
		});

		function schedule() {
			if (lsGet('ct_sw_done')) return; // played already — manual open only.
			if (ssGet('ct_sw_closed')) return; // declined this visit — manual open only.
			function autoOpen() { if (!opened) { ping('open'); openModal(); } }
			var d = Math.max(0, (set.delay || 4) * 1000);
			if ('immediate' === set.trigger || 'delay' === set.trigger) {
				setTimeout(autoOpen, 'immediate' === set.trigger ? 400 : d);
			} else if ('scroll' === set.trigger) {
				var fired = false;
				window.addEventListener('scroll', function () {
					if (fired || opened) return;
					var h = document.documentElement;
					var pct = h.scrollTop / Math.max(1, h.scrollHeight - h.clientHeight);
					if (pct * 100 >= (parseInt(set.delay, 10) || 40)) { fired = true; ping('open'); openModal(); }
				}, { passive: true });
			}
		}

		// Launcher hint bubble — smart-timed, session-capped, dismissible.
		function hintInit() {
			if (!hint || !set.hintOn) return;
			var times = parseInt(set.hintTimes, 10) || 0;
			if (ssGet('ct_sw_hint_x')) return;
			var shown = parseInt(ssGet('ct_sw_hint_n'), 10) || 0;
			var dismissed = false, hideTimer = null;
			var msg = $('ctWheelHintMsg');
			msg.textContent = lsGet('ct_sw_code') ? (set.hintRText || set.hintText) : set.hintText;
			function hide() {
				hint.classList.remove('show');
				hideTimer = setTimeout(function () { hint.hidden = true; }, 300);
			}
			function showOnce() {
				if (dismissed || opened || (times && shown >= times)) return;
				shown++;
				ssSet('ct_sw_hint_n', String(shown));
				hint.hidden = false;
				void hint.offsetHeight;
				hint.classList.add('show');
				clearTimeout(hideTimer);
				hideTimer = setTimeout(hide, Math.max(1, set.hintSecs || 6) * 1000);
			}
			msg.addEventListener('click', openModal);
			$('ctWheelHintX').addEventListener('click', function (e) {
				e.stopPropagation();
				dismissed = true;
				ssSet('ct_sw_hint_x', '1');
				clearTimeout(hideTimer);
				hide();
			});
			setTimeout(showOnce, Math.max(0, set.hintDelay || 3) * 1000);
			setInterval(showOnce, Math.max(15, (set.hintDelay || 3) + (set.hintSecs || 6) + 10) * 1000);
		}

		function armCart(url) {
			if (!url || typeof fetch !== 'function') return;
			try { fetch(url, { credentials: 'same-origin', redirect: 'manual' }); } catch (e) {}
		}
		function wireResultCtas(code) {
			var copy = $('ctWheelCopy');
			copy.textContent = set.copyText;
			copy.hidden = false;
			copy.onclick = function () { copyCode(code, function () { copy.textContent = set.copiedText; }); };
			var apply = $('ctWheelApply');
			var url = lsGet('ct_sw_url');
			var qoBtn = $('ctWheelQO'), qoForm = document.getElementById('quickOrderForm'), qo = document.getElementById('quickOrder');
			var hasQo = !!(qoForm && qo);
			// One master CTA: Quick Order where it exists, checkout elsewhere —
			// two visible actions confused buyers, so the unused path stays hidden.
			if (url && !hasQo) { apply.href = url; apply.textContent = set.applyText; apply.hidden = false; }
			if (hasQo) {
				qoBtn.textContent = set.qoText;
				qoBtn.hidden = false;
				qoBtn.onclick = function () {
					closeModal();
					armCart(url);
					if (qoForm.hasAttribute('hidden')) qoForm.removeAttribute('hidden');
					qo.scrollIntoView({ behavior: 'smooth', block: 'center' });
				};
			}
		}

		function showStoredResult(reminder) {
			var code = lsGet('ct_sw_code'), label = lsGet('ct_sw_label');
			stage.hidden = true;
			result.hidden = false;
			$('ctWheelRTitle').textContent = reminder
				? ((remSet && remSet.remTitle) || set.winTitle)
				: (code ? set.winTitle : set.loseTitle);
			$('ctWheelRLabel').textContent = label || '';
			if (code) {
				$('ctWheelCodeWrap').hidden = false;
				$('ctWheelCode').textContent = code;
				wireResultCtas(code);
				var exp = $('ctWheelExp'), eh = parseInt(lsGet('ct_sw_exp'), 10) || 0;
				if (eh) { exp.textContent = set.expiryPre + ' ' + eh + 'h'; exp.hidden = false; }
			}
		}

		function confetti() {
			if (!set.confetti || reducedMotion) return;
			var box = document.createElement('div');
			box.className = 'ct-wheel-confetti';
			var colors = ['#ff9b05', '#1a1a1a', '#2ecc71', '#d5222b', '#3498db', '#8e44ad'];
			for (var i = 0; i < 14; i++) {
				var s = document.createElement('span');
				var ang = (i / 14) * Math.PI * 2;
				s.style.background = colors[i % colors.length];
				s.style.setProperty('--dx', Math.round(Math.cos(ang) * 130) + 'px');
				s.style.setProperty('--dy', Math.round(Math.sin(ang) * 130 - 40) + 'px');
				box.appendChild(s);
			}
			result.appendChild(box);
			setTimeout(function () { if (box.parentNode) box.parentNode.removeChild(box); }, 1700);
		}

		// Cruise — the disc starts turning the instant SPIN is tapped, so
		// the server round-trip never reads as dead time. commitStyles
		// + cancel hands the rotation back to the CSS transition.
		function startCruise() {
			if (reducedMotion || !disc.animate) return;
			disc.classList.add('live');
			cruise = disc.animate(
				[
					{ transform: 'rotate(' + curRot + 'deg)' },
					{ transform: 'rotate(' + (curRot + 720) + 'deg)' }
				],
				{ duration: 1100, iterations: Infinity, easing: 'linear' }
			);
		}
		function stopCruise() {
			if (!cruise) return;
			try {
				cruise.commitStyles();
				cruise.cancel();
				if (window.DOMMatrix) {
					var m = new DOMMatrix(window.getComputedStyle(disc).transform);
					var deg = Math.atan2(m.b, m.a) * 180 / Math.PI;
					if (!isNaN(deg)) {
						curRot = ((deg % 360) + 360) % 360;
						disc.style.transition = 'none';
						disc.style.transform = 'rotate(' + curRot + 'deg)';
						void disc.offsetHeight;
						disc.style.transition = '';
					}
				}
			} catch (e) {}
			disc.classList.remove('live');
			cruise = null;
		}

		function landOn(seg, after) {
			// Rotate so the winning slice's center sits under the top
			// pointer: conic 0deg = 12 o'clock, slices run clockwise.
			var target = curRot + (6 * 360) + (360 - ((seg * step) + (step / 2)) - (curRot % 360));
			curRot = target;
			disc.style.transform = 'rotate(' + target + 'deg)';
			setTimeout(after, 4600);
		}

		function finish(r) {
			if ('win' === r.result) {
				lsSet('ct_sw_done', '1');
				lsSet('ct_sw_code', r.code);
				lsSet('ct_sw_label', r.label);
				if (r.apply_url) lsSet('ct_sw_url', r.apply_url);
				if (set.expiryHrs) lsSet('ct_sw_exp', String(set.expiryHrs));
				fillQo(r.code);
				$('ctWheelRTitle').textContent = set.winTitle;
				$('ctWheelRLabel').textContent = r.label;
				$('ctWheelCodeWrap').hidden = false;
				$('ctWheelCode').textContent = r.code;
				var exp = $('ctWheelExp');
				exp.hidden = false;
				exp.textContent = set.expiryPre + ' ' + set.expiryHrs + 'h';
				var lim = $('ctWheelLimit');
				if (set.limitText) { lim.textContent = set.limitText; lim.hidden = false; }
				wireResultCtas(r.code);
				confetti();
				// Optional lead signal — same deterministic eventID
				// discipline as tracking.php; the coupon code is a
				// natural unique key.
				try {
					if (window.fbq) window.fbq('track', 'Lead', {}, { eventID: 'sw-lead-' + r.code });
					if (window.gtag) window.gtag('event', 'generate_lead', { transaction_id: 'sw-lead-' + r.code });
				} catch (e) {}
			} else {
				lsSet('ct_sw_done', '1');
				lsSet('ct_sw_code', '');
				$('ctWheelRTitle').textContent = set.loseTitle;
				$('ctWheelRLabel').textContent = set.loseText;
				$('ctWheelCodeWrap').hidden = true;
			}
			stage.hidden = true;
			result.hidden = false;
			spinning = false;
		}

		spinBtn.addEventListener('click', function () {
			if (spinning) return;
			var phone = '';
			if (set.phoneGate) {
				phone = (phoneIn.value || '').replace(/\D+/g, '');
				if (!/^01[3-9][0-9]{8}$/.test(phone)) { err(set.phoneErr); phoneIn.focus(); return; }
			}
			err('');
			spinning = true;
			spinBtn.classList.add('spinning');
			startCruise();

			var body = new FormData();
			body.append('action', 'ct_wheel_spin');
			body.append('product_id', pid);
			body.append('phone', phone);
			body.append('lead_id', leadId());
			body.append('ct_ts', $('ctWheelTs').value || '');
			body.append('sw_website', $('ctWheelHp').value || '');

			fetch(ajax, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (j) {
					stopCruise();
					if (!j || !j.success) {
						var c = j && j.data;
						spinning = false;
						spinBtn.classList.remove('spinning');
						if ('spun' === c) {
							if (lsGet('ct_sw_code')) { showStoredResult(false); return; }
							stage.hidden = true; result.hidden = false;
							$('ctWheelRTitle').textContent = set.spunText;
							$('ctWheelRLabel').textContent = '';
							$('ctWheelCodeWrap').hidden = true;
						} else if ('phone' === c) {
							err(set.phoneErr);
						} else if ('busy' === c) {
							err(set.busyText || set.errorText);
						} else if ('reload' === c) {
							err(set.errorText);
							$('ctWheelTs').value = String(Math.floor(Date.now() / 1000));
						} else {
							err(set.errorText);
						}
						return;
					}
					landOn(j.data.seg, function () { finish(j.data); });
				})
				.catch(function () {
					stopCruise();
					spinning = false;
					spinBtn.classList.remove('spinning');
					err(set.errorText);
				});
		});

		// Init — deferred off the critical path, and cached per session so
		// repeat pageviews cost zero admin-ajax calls.
		function applyInit(j) {
			if (!j || !j.success || !j.data.slices || !j.data.slices.length) {
				if (shell && shell.parentNode) shell.parentNode.removeChild(shell);
				shell = null;
				return;
			}
			set = j.data.set;
			remSet = set.rem || remSet;
			slices = j.data.slices;
			shell.hidden = false;
			$('ctWheelTitle').textContent = set.title;
			$('ctWheelSub').textContent = set.subtitle;
			spinBtn.textContent = set.spinText;
			phoneIn.placeholder = set.phonePh;
			phoneWrap.hidden = !set.phoneGate;
			buildWheel();
			schedule();
			hintInit();
		}
		function boot() {
			var key = 'ct_sw_init_' + pid;
			var cached = ssGet(key);
			if (cached) {
				try { applyInit(JSON.parse(cached)); return; } catch (e) {}
			}
			fetch(ajax + '?action=ct_wheel_init&product_id=' + pid, { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (j) {
					if (j && j.success) ssSet(key, JSON.stringify(j));
					applyInit(j);
				})
				.catch(function () {
					if (shell && shell.parentNode) shell.parentNode.removeChild(shell);
				});
		}
		if ('requestIdleCallback' in window) {
			requestIdleCallback(boot, { timeout: 2500 });
		} else {
			setTimeout(boot, 900);
		}
	}
})();

/* ---------- Real review modal — verified-order review submission ---------- */
(function () {
	var modal = document.getElementById('ctRrModal');
	if (!modal) return;
	var ajax = (typeof CT_SEARCH !== 'undefined' && CT_SEARCH.ajax) ? CT_SEARCH.ajax : '/wp-admin/admin-ajax.php';
	var pidEl = modal.querySelector('.ct-rr-pid');
	var phoneEl = modal.querySelector('.ct-rr-phone');
	var nameEl = modal.querySelector('.ct-rr-name');
	var textEl = modal.querySelector('.ct-rr-text');
	var stepPhone = modal.querySelector('.ct-rr-step-phone');
	var stepForm = modal.querySelector('.ct-rr-step-form');
	var stepDone = modal.querySelector('.ct-rr-done');
	var rating = 0;

	function open() {
		modal.classList.add('open');
		document.body.style.overflow = 'hidden';
		phoneEl.focus();
	}
	function close() {
		modal.classList.remove('open');
		// The reviews drawer can sit underneath — keep the scroll lock
		// until it closes too.
		var ar = document.getElementById('ctArDrawer');
		if (!(ar && ar.classList.contains('open'))) {
			document.body.style.overflow = '';
		}
	}
	function go(step) {
		stepPhone.hidden = 'phone' !== step;
		stepForm.hidden = 'form' !== step;
		stepDone.hidden = 'done' !== step;
	}
	function msg(stepEl, t) {
		var m = stepEl.querySelector('.ct-rr-msg');
		if (m) m.textContent = t || '';
	}
	function post(fd, ok, fail) {
		fd.append('rr_website', modal.querySelector('.ct-rr-hp').value || '');
		fd.append('ct_ts', modal.querySelector('.ct-ts').value || '');
		fetch(ajax, { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (j && j.success) { ok(j.data || {}); }
				else { fail(j && j.data && j.data.msg ? j.data.msg : ''); }
			})
			.catch(function () { fail(''); });
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('.ct-rr-open');
		if (b) { e.preventDefault(); open(); }
	});
	modal.querySelector('.ct-rr-close').addEventListener('click', close);
	modal.addEventListener('click', function (e) {
		if (!e.target.closest('.ct-rr-panel')) close();
	});
	document.addEventListener('keydown', function (e) {
		if ('Escape' === e.key && modal.classList.contains('open')) close();
	});

	modal.querySelector('.ct-rr-verify').addEventListener('click', function () {
		var btn = this;
		btn.disabled = true;
		msg(stepPhone, '');
		var fd = new FormData();
		fd.append('action', 'ct_ar_verify_phone');
		fd.append('phone', phoneEl.value);
		post(fd, function (d) {
			btn.disabled = false;
			if (d.name && !nameEl.value) nameEl.value = d.name;
			go('form');
			nameEl.focus();
		}, function (m) {
			btn.disabled = false;
			msg(stepPhone, m);
		});
	});

	modal.querySelectorAll('.ct-rr-star').forEach(function (s) {
		s.addEventListener('click', function () {
			rating = parseInt(s.getAttribute('data-v'), 10);
			modal.querySelectorAll('.ct-rr-star').forEach(function (x) {
				x.classList.toggle('on', parseInt(x.getAttribute('data-v'), 10) <= rating);
			});
		});
	});

	modal.querySelector('.ct-rr-submit').addEventListener('click', function () {
		var btn = this;
		btn.disabled = true;
		msg(stepForm, '');
		var fd = new FormData();
		fd.append('action', 'ct_ar_submit_review');
		fd.append('product_id', pidEl ? pidEl.value : '');
		fd.append('phone', phoneEl.value);
		fd.append('name', nameEl.value);
		fd.append('rating', rating);
		fd.append('text', textEl.value);
		post(fd, function () {
			go('done');
		}, function (m) {
			btn.disabled = false;
			msg(stepForm, m);
		});
	});
})();

/* ---------- Auto Reviews drawer — trigger bar opens a bottom sheet ---------- */
(function () {
	var drawer = document.getElementById('ctArDrawer');
	if (!drawer) return;
	var trigger = document.querySelector('.ct-ar-trigger');
	var rrModal = document.getElementById('ctRrModal');
	var panel = drawer.querySelector('.ct-ar-panel');
	var closeTimer = null;
	var dragY = null;

	function open() {
		if (closeTimer) { clearTimeout(closeTimer); closeTimer = null; }
		drawer.classList.remove('closing');
		drawer.classList.add('open');
		document.body.style.overflow = 'hidden';
		if (trigger) trigger.setAttribute('aria-expanded', 'true');
		var c = drawer.querySelector('.ct-ar-drawer-close');
		if (c) c.focus();
	}
	function close() {
		if (!drawer.classList.contains('open') || closeTimer) return;
		if (trigger) trigger.setAttribute('aria-expanded', 'false');
		// .closing runs the slide-down + fade before .open drops.
		drawer.classList.add('closing');
		closeTimer = setTimeout(function () {
			closeTimer = null;
			drawer.classList.remove('open', 'closing');
			// The write-review modal can sit above — keep the scroll
			// lock until it closes too.
			if (!(rrModal && rrModal.classList.contains('open'))) {
				document.body.style.overflow = '';
			}
			if (trigger) trigger.focus();
		}, 240);
	}
	function snapBack() {
		dragY = null;
		panel.style.transition = 'transform .18s ease';
		panel.style.transform = '';
		setTimeout(function () {
			panel.style.transition = '';
			panel.style.animation = '';
		}, 200);
	}

	if (trigger) {
		trigger.addEventListener('click', open);
	}
	drawer.querySelector('.ct-ar-drawer-close').addEventListener('click', close);
	drawer.addEventListener('click', function (e) {
		if (!e.target.closest('.ct-ar-panel')) close();
	});
	// Capture phase: runs before the write-review modal's own bubble-phase
	// Escape handler, so one Escape peels only the top layer.
	document.addEventListener('keydown', function (e) {
		if ('Escape' !== e.key || !drawer.classList.contains('open')) return;
		if (rrModal && rrModal.classList.contains('open')) return;
		close();
	}, true);

	// Pull-to-close — drag the grab handle or the header downwards; past
	// ~90px the sheet dismisses, otherwise it springs back.
	if (window.PointerEvent) {
		panel.addEventListener('pointerdown', function (e) {
			if (e.button || !e.target.closest('.ct-ar-grip, .ct-ar-drawer-head')) return;
			if (e.target.closest('.ct-ar-drawer-close')) return;
			dragY = e.clientY;
			panel.style.transition = 'none';
			panel.style.animation = 'none';
			panel.setPointerCapture(e.pointerId);
		});
		panel.addEventListener('pointermove', function (e) {
			if (null === dragY) return;
			var dy = Math.max(0, e.clientY - dragY);
			panel.style.transform = 'translateY(' + dy + 'px)';
		});
		panel.addEventListener('pointerup', function (e) {
			if (null === dragY) return;
			var dy = Math.max(0, e.clientY - dragY);
			if (dy > 90) {
				dragY = null;
				panel.style.transform = '';
				panel.style.animation = '';
				close();
			} else {
				snapBack();
			}
		});
		panel.addEventListener('pointercancel', snapBack);
	}
})();
