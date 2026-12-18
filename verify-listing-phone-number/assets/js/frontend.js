(function () {
	'use strict';

	var cfg = window.vlpnVerify || {};
	var tokens = { submit: '', claim: '' };
	var verifiedPhone = { submit: '', claim: '' };

	function t(key) {
		return (cfg.i18n && cfg.i18n[key]) || key;
	}

	function digits(value) {
		return String(value || '').replace(/\D+/g, '');
	}

	function api(path, method, body) {
		var opts = {
			method: method || 'GET',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': cfg.nonce || '',
				Accept: 'application/json'
			}
		};
		if (body) {
			opts.headers['Content-Type'] = 'application/json';
			opts.body = JSON.stringify(body);
		}
		return fetch((cfg.restUrl || '') + path, opts).then(function (res) {
			return res.json().then(function (data) {
				if (!res.ok) {
					var message = (data && (data.message || (data.data && data.data.message))) || t('needVerify');
					throw new Error(message);
				}
				return data;
			});
		});
	}

	function findPhoneInput(root) {
		return root.querySelector('input[name="phone"], input[name="meta_phone"], input[name="_listora_phone"], input[type="tel"]');
	}

	function isContactForm(form) {
		return form.classList.contains('listora-contact-form__form') || form.classList.contains('listora-lead-form__form');
	}

	function isSubmitForm(form) {
		if (!form || isContactForm(form)) {
			return false;
		}
		return form.classList.contains('listora-submission__form') || !!form.closest('.listora-submission, .wp-block-listora-listing-submission');
	}

	function isClaimForm(form) {
		if (!form || isContactForm(form)) {
			return false;
		}
		return form.classList.contains('listora-detail__claim-form') || !!form.querySelector('[name="proof_text"]');
	}

	function setStatus(box, message, kind) {
		var status = box.querySelector('.vlpn-status');
		if (!status) {
			return;
		}
		status.textContent = message || '';
		status.className = 'vlpn-status' + (kind ? ' vlpn-status--' + kind : '');
	}

	function buildBox(purpose, listingId, presetPhone, lockedPhone) {
		var box = document.createElement('div');
		box.className = 'vlpn-box';
		box.dataset.purpose = purpose;
		box.dataset.listingId = listingId ? String(listingId) : '';

		var help = document.createElement('p');
		help.className = 'vlpn-help';
		help.textContent = lockedPhone ? t('claimHelp') : (purpose === 'claim' ? t('claimEmpty') : t('needVerify'));
		box.appendChild(help);

		var phoneWrap = document.createElement('label');
		phoneWrap.className = 'vlpn-field';
		phoneWrap.textContent = t('phone');
		var phoneInput = document.createElement('input');
		phoneInput.type = 'tel';
		phoneInput.className = 'vlpn-phone';
		phoneInput.value = presetPhone || '';
		phoneInput.readOnly = !!lockedPhone;
		phoneWrap.appendChild(phoneInput);
		if (!lockedPhone || purpose === 'claim') {
			box.appendChild(phoneWrap);
		}

		var actions = document.createElement('div');
		actions.className = 'vlpn-actions';
		var sendBtn = document.createElement('button');
		sendBtn.type = 'button';
		sendBtn.className = 'vlpn-send';
		sendBtn.textContent = t('send');
		actions.appendChild(sendBtn);
		box.appendChild(actions);

		var codeWrap = document.createElement('label');
		codeWrap.className = 'vlpn-field';
		codeWrap.textContent = t('code');
		var codeInput = document.createElement('input');
		codeInput.type = 'text';
		codeInput.inputMode = 'numeric';
		codeInput.maxLength = 6;
		codeInput.className = 'vlpn-code';
		codeWrap.appendChild(codeInput);
		box.appendChild(codeWrap);

		var verifyBtn = document.createElement('button');
		verifyBtn.type = 'button';
		verifyBtn.className = 'vlpn-verify';
		verifyBtn.textContent = t('verify');
		box.appendChild(verifyBtn);

		var status = document.createElement('p');
		status.className = 'vlpn-status';
		box.appendChild(status);

		function currentPhone() {
			if (lockedPhone) {
				return presetPhone;
			}
			return phoneInput.value;
		}

		sendBtn.addEventListener('click', function () {
			if (!cfg.loggedIn) {
				setStatus(box, t('login'), 'error');
				return;
			}
			sendBtn.disabled = true;
			api('phone-verify/send', 'POST', {
				phone: currentPhone(),
				purpose: purpose,
				listing_id: listingId || 0
			}).then(function () {
				setStatus(box, t('sent'), 'ok');
			}).catch(function (err) {
				setStatus(box, err.message, 'error');
			}).then(function () {
				sendBtn.disabled = false;
			});
		});

		verifyBtn.addEventListener('click', function () {
			verifyBtn.disabled = true;
			api('phone-verify/check', 'POST', {
				phone: currentPhone(),
				code: codeInput.value,
				purpose: purpose,
				listing_id: listingId || 0
			}).then(function (data) {
				tokens[purpose] = data.token || '';
				verifiedPhone[purpose] = data.phone || currentPhone();
				box.dataset.verified = '1';
				setStatus(box, t('verified'), 'ok');
			}).catch(function (err) {
				tokens[purpose] = '';
				box.dataset.verified = '0';
				setStatus(box, err.message, 'error');
			}).then(function () {
				verifyBtn.disabled = false;
			});
		});

		phoneInput.addEventListener('input', function () {
			tokens[purpose] = '';
			box.dataset.verified = '0';
			setStatus(box, '', '');
		});

		return box;
	}

	function attachSubmit(form) {
		if (!form || form.dataset.vlpnBound === '1' || !isSubmitForm(form)) {
			return;
		}
		var phoneInput = findPhoneInput(form);
		if (!phoneInput) {
			return;
		}
		form.dataset.vlpnBound = '1';
		var box = buildBox('submit', 0, phoneInput.value, false);
		phoneInput.insertAdjacentElement('afterend', box);
		phoneInput.addEventListener('input', function () {
			tokens.submit = '';
			box.dataset.verified = '0';
			var inner = box.querySelector('.vlpn-phone');
			if (inner) {
				inner.value = phoneInput.value;
			}
		});
		var innerPhone = box.querySelector('.vlpn-phone');
		if (innerPhone) {
			innerPhone.parentNode.hidden = true;
		}
	}

	function attachClaim(form) {
		if (!form || form.dataset.vlpnBound === '1' || !isClaimForm(form)) {
			return;
		}
		var proof = form.querySelector('[name="proof_text"]');
		if (!proof) {
			return;
		}
		form.dataset.vlpnBound = '1';
		var listingPhone = cfg.listingPhone || '';
		var locked = digits(listingPhone).length > 0;
		var box = buildBox('claim', cfg.listingId || 0, listingPhone, locked);
		proof.insertAdjacentElement('afterend', box);
	}

	function scan() {
		document.querySelectorAll('form.listora-submission__form, .listora-submission form, .wp-block-listora-listing-submission form').forEach(attachSubmit);
		document.querySelectorAll('form.listora-detail__claim-form, form').forEach(function (form) {
			if (isClaimForm(form)) {
				attachClaim(form);
			}
		});
	}

	function appendToken(body, purpose) {
		var token = tokens[purpose];
		if (!token || !body) {
			return body;
		}
		if (typeof FormData !== 'undefined' && body instanceof FormData) {
			body.set('cc_phone_verify_token', token);
			if (purpose === 'claim' && !digits(cfg.listingPhone || '')) {
				var claimBox = document.querySelector('.vlpn-box[data-purpose="claim"] .vlpn-phone');
				if (claimBox && claimBox.value) {
					body.set('phone', claimBox.value);
				}
			}
			return body;
		}
		if (typeof body === 'string') {
			try {
				var json = JSON.parse(body);
				json.cc_phone_verify_token = token;
				return JSON.stringify(json);
			} catch (e) {
				return body;
			}
		}
		return body;
	}

	function purposeForUrl(url) {
		url = String(url || '');
		if (url.indexOf('/listora/v1/claims') !== -1) {
			return 'claim';
		}
		if (url.indexOf('/listora/v1/submit') !== -1) {
			return 'submit';
		}
		return '';
	}

	if (window.fetch) {
		var originalFetch = window.fetch;
		window.fetch = function (input, init) {
			var url = typeof input === 'string' ? input : (input && input.url) || '';
			var purpose = purposeForUrl(url);
			if (purpose && init && init.body) {
				init = Object.assign({}, init, { body: appendToken(init.body, purpose) });
			}
			return originalFetch.call(this, input, init);
		};
	}

	var originalOpen = XMLHttpRequest.prototype.open;
	var originalSend = XMLHttpRequest.prototype.send;
	XMLHttpRequest.prototype.open = function (method, url) {
		this._vlpnUrl = url;
		return originalOpen.apply(this, arguments);
	};
	XMLHttpRequest.prototype.send = function (body) {
		var purpose = purposeForUrl(this._vlpnUrl);
		if (purpose) {
			body = appendToken(body, purpose);
		}
		return originalSend.call(this, body);
	};

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (!form || !form.querySelector) {
			return;
		}
		var isClaim = isClaimForm(form);
		var isSubmit = isSubmitForm(form) && !!findPhoneInput(form);
		if (!isClaim && !isSubmit) {
			return;
		}
		var purpose = isClaim ? 'claim' : 'submit';
		if (!tokens[purpose]) {
			event.preventDefault();
			event.stopPropagation();
			var box = form.querySelector('.vlpn-box[data-purpose="' + purpose + '"]');
			if (box) {
				setStatus(box, t('needVerify'), 'error');
			} else {
				window.alert(t('needVerify'));
			}
		}
	}, true);

	scan();
	var observer = new MutationObserver(scan);
	observer.observe(document.documentElement, { childList: true, subtree: true });
})();
