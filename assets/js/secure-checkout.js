/**
 * AWE CharityFlow Secure Checkout JavaScript Engine v3 (Hosted Checkout)
 *
 * Architecture:
 * - Off-site Hosted Checkout (Stripe Checkout & PayPal Portal)
 * - 100% immune to on-site card testing bot floods
 * - Fast-Fail Honeypot & Time-Gate Token Protection
 * - High-Performance REST API with AJAX fallback
 * - Official Tax Receipt Rendering
 */

(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', initCheckout);

	function initCheckout() {
		var d = window.aweCheckoutData;
		var root = document.getElementById('aweSecureCheckoutApp');
		if (!d || !root) return;

		// ── DOM References ──────────────────────────────────────────────────
		var amountInput      = document.getElementById('aweCheckoutAmount');
		var nameInput        = document.getElementById('aweCheckoutName');
		var emailInput       = document.getElementById('aweCheckoutEmail');
		var noteInput        = document.getElementById('aweCheckoutNote');
		var noticeBox        = document.getElementById('aweCheckoutNotice');
		var submitBtn        = document.getElementById('aweCheckoutSubmitBtn');
		var submitBtnText    = document.getElementById('aweSubmitBtnText');
		var formView         = document.getElementById('aweCheckoutFormView');
		var receiptView      = document.getElementById('aweCheckoutReceiptView');
		var presetBtnsWrap   = document.getElementById('awePresetButtons');
		var methodBtnsWrap   = document.getElementById('aweMethodSelector');
		var infoStripe       = document.getElementById('aweGatewayInfoStripe');
		var infoPayPal       = document.getElementById('aweGatewayInfoPayPal');
		var summaryRaised    = document.getElementById('aweSummaryRaised');
		var summaryProgress  = document.getElementById('aweSummaryProgressFill');
		var summaryPercent   = document.getElementById('aweSummaryPercent');
		var summarySupporters= document.getElementById('aweSummarySupporters');

		// ── State ────────────────────────────────────────────────────────────
		var selectedMethod = 'stripe';
		var isProcessing   = false;

		// ── Remove Redundant Theme Page Header ───────────────────────────────
		var themePageTitle = document.querySelector('.site-main > .page-header, .page-header, .entry-header');
		if (themePageTitle) {
			themePageTitle.style.display = 'none';
		}

		// ── Gateway Visibility ───────────────────────────────────────────────
		setupGatewayVisibility();

		function setupGatewayVisibility() {
			if (!methodBtnsWrap) return;

			var stripeBtn = methodBtnsWrap.querySelector('[data-method="stripe"]');
			var paypalBtn = methodBtnsWrap.querySelector('[data-method="paypal"]');

			var showStripe = d.mode === 'test' || d.stripeReady;
			var showPaypal = d.mode === 'test' || d.paypalReady;

			if (stripeBtn) stripeBtn.style.display = showStripe ? '' : 'none';
			if (paypalBtn) paypalBtn.style.display = showPaypal ? '' : 'none';

			// If only PayPal is available, switch default
			if (!showStripe && showPaypal) {
				selectedMethod = 'paypal';
				if (paypalBtn) paypalBtn.classList.add('active');
				if (stripeBtn) stripeBtn.classList.remove('active');
				if (infoStripe) infoStripe.style.display = 'none';
				if (infoPayPal) infoPayPal.style.display = 'flex';
			}

			// If only one method is available, hide selector bar
			if (showStripe !== showPaypal) {
				methodBtnsWrap.style.display = 'none';
			}

			updateSubmitBtnAmount();
		}

		// ── Prefill Values from URL Query Params & Session Storage ───────────
		handlePrefill();

		function handlePrefill() {
			var params = new URLSearchParams(window.location.search);
			var prefillAmt   = params.get('amount') || (d && d.prefillAmount) || sessionStorage.getItem('awe_prefill_amount');
			var prefillName  = params.get('donor_name') || (d && d.prefillName) || sessionStorage.getItem('awe_prefill_name');
			var prefillEmail = params.get('donor_email') || (d && d.prefillEmail) || sessionStorage.getItem('awe_prefill_email');
			var prefillNote  = params.get('donor_note') || params.get('donor_message') || (d && d.prefillNote) || sessionStorage.getItem('awe_prefill_note');

			if (prefillAmt && amountInput) {
				var pVal = parseFloat(prefillAmt);
				if (!isNaN(pVal) && pVal > 0) {
					amountInput.value = pVal;
					syncPresetButtons(pVal);
				}
			}

			if (prefillName && nameInput && !nameInput.value) {
				nameInput.value = prefillName;
			}
			if (prefillEmail && emailInput && !emailInput.value) {
				emailInput.value = prefillEmail;
			}
			if (prefillNote && noteInput && !noteInput.value) {
				noteInput.value = prefillNote;
			}

			updateSubmitBtnAmount();
		}

		function syncPresetButtons(val) {
			if (!presetBtnsWrap) return;
			var matched = false;
			presetBtnsWrap.querySelectorAll('.awe-amount-btn').forEach(function (btn) {
				var btnAmt = btn.getAttribute('data-amount');
				if (btnAmt !== 'custom') {
					var match = parseFloat(btnAmt) === parseFloat(val);
					btn.classList.toggle('active', match);
					if (match) matched = true;
				}
			});
			var customBtn = presetBtnsWrap.querySelector('.awe-custom-btn');
			if (customBtn) {
				customBtn.classList.toggle('active', !matched);
			}
		}

		// ── Amount Preset Buttons ────────────────────────────────────────────
		if (presetBtnsWrap) {
			presetBtnsWrap.querySelectorAll('.awe-amount-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					presetBtnsWrap.querySelectorAll('.awe-amount-btn').forEach(function (b) {
						b.classList.remove('active');
					});
					btn.classList.add('active');

					var val = btn.getAttribute('data-amount');
					if (val === 'custom') {
						if (amountInput) { amountInput.focus(); amountInput.select(); }
					} else {
						if (amountInput) { amountInput.value = val; updateSubmitBtnAmount(); }
					}
				});
			});
		}

		// ── Custom Amount Sync ────────────────────────────────────────────────
		if (amountInput) {
			amountInput.addEventListener('input', function () {
				var v = parseFloat(amountInput.value) || 0;
				syncPresetButtons(v);
				updateSubmitBtnAmount();
			});
		}

		function updateSubmitBtnAmount() {
			if (!submitBtnText || !amountInput) return;
			var v = parseFloat(amountInput.value) || 0;
			var formatted = '$' + v.toFixed(2);

			if (d.mode === 'test') {
				submitBtnText.textContent = 'Complete Test Donation (' + formatted + ')';
			} else if (selectedMethod === 'paypal') {
				submitBtnText.textContent = 'Proceed to PayPal (' + formatted + ')';
			} else {
				submitBtnText.textContent = 'Proceed to Stripe Payment (' + formatted + ')';
			}
		}

		// ── Payment Method Tab Switcher ───────────────────────────────────────
		if (methodBtnsWrap) {
			methodBtnsWrap.querySelectorAll('.awe-method-btn').forEach(function (btn) {
				btn.addEventListener('click', function () {
					selectedMethod = btn.getAttribute('data-method');
					methodBtnsWrap.querySelectorAll('.awe-method-btn').forEach(function (b) {
						b.classList.toggle('active', b === btn);
					});
					hideNotice();

					if (selectedMethod === 'paypal') {
						if (infoStripe) infoStripe.style.display = 'none';
						if (infoPayPal) infoPayPal.style.display = 'flex';
					} else {
						if (infoPayPal) infoPayPal.style.display = 'none';
						if (infoStripe) infoStripe.style.display = 'flex';
					}
					updateSubmitBtnAmount();
				});
			});
		}

		// ── Notice Helpers ────────────────────────────────────────────────────
		function showNotice(msg, isSuccess) {
			if (!noticeBox) return;
			noticeBox.className = 'awe-checkout-notice ' + (isSuccess ? 'success' : 'error');
			noticeBox.textContent = msg;
			noticeBox.style.display = 'block';
			noticeBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		}

		function hideNotice() {
			if (!noticeBox) return;
			noticeBox.style.display = 'none';
		}

		// ── Form Validation ───────────────────────────────────────────────────
		function getFormData() {
			var amt   = parseFloat(amountInput ? amountInput.value : '0');
			var name  = nameInput  ? nameInput.value.trim()  : '';
			var email = emailInput ? emailInput.value.trim() : '';
			var note  = noteInput  ? noteInput.value.trim()  : '';
			var hp    = document.getElementById('aweCheckoutFax');
			var tg    = document.getElementById('aweCheckoutTGate');

			if (isNaN(amt) || amt < 5) {
				showNotice('The minimum donation amount is $5.00 USD.');
				if (amountInput) amountInput.focus();
				return null;
			}
			if (!name) {
				showNotice('Please enter your full name for your 501(c)(3) tax receipt.');
				if (nameInput) nameInput.focus();
				return null;
			}
			if (!email || !/^\S+@\S+\.\S+$/.test(email)) {
				showNotice('Please enter a valid email address to receive your official tax receipt.');
				if (emailInput) emailInput.focus();
				return null;
			}

			return {
				campaign_id:  d.campaignId,
				amount:       amt.toFixed(2),
				donor_name:   name,
				donor_email:  email,
				donor_note:   note,
				gateway:      selectedMethod,
				awe_hp_fax:   hp ? hp.value : '',
				awe_tgate:    tg ? tg.value : (d.timeToken || '')
			};
		}

		// ── REST API / AJAX Communication Helper ─────────────────────────────
		var restEndpoints = {
			'awe_cf_create_stripe_intent':   'create-intent',
			'awe_cf_complete_stripe_payment':'complete-stripe',
			'awe_cf_create_paypal_order':    'create-paypal-order',
			'awe_cf_capture_paypal_order':   'capture-paypal-order',
			'awe_cf_record_test_donation':   'record-test'
		};

		function sendAjax(action, extra) {
			var base = {};
			if (action !== 'awe_cf_complete_stripe_payment') {
				base = getFormData();
				if (!base) return Promise.reject(new Error('validation'));
			} else {
				var hp = document.getElementById('aweCheckoutFax');
				var tg = document.getElementById('aweCheckoutTGate');
				base = {
					campaign_id: d.campaignId,
					awe_hp_fax:  hp ? hp.value : '',
					awe_tgate:   tg ? tg.value : (d.timeToken || '')
				};
			}

			var payload = Object.assign({}, base, extra || {});

			// 1. Preferred Route: High-Performance WordPress REST API
			if (d.restUrl && restEndpoints[action]) {
				return fetch(d.restUrl + restEndpoints[action], {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': d.restNonce || d.nonce
					},
					body: JSON.stringify(payload)
				})
				.then(function (r) {
					return r.json().then(function (json) {
						if (!r.ok || !json.success) {
							var msg = (json && json.data && json.data.message) ? json.data.message : ('Server responded with error status ' + r.status);
							throw new Error(msg);
						}
						return json.data;
					});
				})
				.catch(function (err) {
					if (err && err.message && (err.message.indexOf('404') !== -1 || err.message.indexOf('Failed to fetch') !== -1)) {
						return sendViaAjaxFallback(action, payload);
					}
					throw err;
				});
			}

			// 2. Fallback Route: admin-ajax.php
			return sendViaAjaxFallback(action, payload);
		}

		function sendViaAjaxFallback(action, payload) {
			var fd = new FormData();
			fd.append('action', action);
			fd.append('nonce', d.nonce);
			Object.keys(payload).forEach(function (k) {
				if (payload[k] !== undefined && payload[k] !== null) {
					fd.append(k, payload[k]);
				}
			});

			return fetch(d.ajaxUrl, { method: 'POST', body: fd })
				.then(function (r) { return r.json(); })
				.then(function (json) {
					if (!json.success) {
						var msg = (json.data && json.data.message) ? json.data.message : 'An unexpected error occurred.';
						throw new Error(msg);
					}
					return json.data;
				});
		}

		// ── Receipt Render (Test Mode / Client Side) ─────────────────────────
		function handlePaymentSuccess(data) {
			hideNotice();
			var rec = data.receipt || {};

			var el = function(id) { return document.getElementById(id); };
			if (el('aweRecNumber'))   el('aweRecNumber').textContent   = rec.receiptNo   || '';
			if (el('aweRecTaxId'))    el('aweRecTaxId').textContent    = rec.taxId       || d.taxId || '';
			if (el('aweRecCampaign')) el('aweRecCampaign').textContent = rec.targetTitle || d.campaignName || '';
			if (el('aweRecDonorName'))el('aweRecDonorName').textContent= rec.donorName   || (nameInput ? nameInput.value : '');
			if (el('aweRecAmount'))   el('aweRecAmount').textContent   = rec.amount      || (amountInput ? parseFloat(amountInput.value).toFixed(2) : '');
			if (el('aweRecDate'))     el('aweRecDate').textContent     = rec.date        || new Date().toLocaleDateString();

			// Update live stats on left panel
			if (data.newRaised   && summaryRaised)    summaryRaised.textContent    = data.newRaised;
			if (data.newPercent  && summaryProgress)  summaryProgress.style.width  = data.newPercent + '%';
			if (data.newPercent  && summaryPercent)   summaryPercent.textContent   = data.newPercent + '%';
			if (summarySupporters) {
				var cur = parseInt(summarySupporters.textContent, 10) || 0;
				summarySupporters.textContent = String(cur + 1);
			}

			if (formView)    formView.style.display    = 'none';
			if (receiptView) {
				receiptView.style.display = 'block';
				receiptView.scrollIntoView({ behavior: 'smooth' });
				triggerConfetti();
			}
		}

		// Trigger confetti on return from gateway if receipt is already visible
		if (receiptView && window.getComputedStyle(receiptView).display !== 'none') {
			setTimeout(triggerConfetti, 400);
		}

		// ── Pure Canvas Confetti Celebration ──────────────────────────────────
		function triggerConfetti() {
			var canvas = document.getElementById('aweConfettiCanvas');
			if (!canvas || !canvas.getContext) return;
			var ctx = canvas.getContext('2d');
			var width = canvas.width = (canvas.parentElement ? canvas.parentElement.offsetWidth : 400);
			var height = canvas.height = (canvas.parentElement ? canvas.parentElement.offsetHeight : 500);
			var pieces = [];
			var colors = ['#e11d48', '#38bdf8', '#fbbf24', '#34d399', '#a855f7', '#f43f5e'];

			for (var i = 0; i < 70; i++) {
				pieces.push({
					x: Math.random() * width,
					y: Math.random() * (height * 0.4),
					r: Math.random() * 6 + 4,
					d: Math.random() * 50,
					color: colors[Math.floor(Math.random() * colors.length)],
					tilt: Math.floor(Math.random() * 10) - 10,
					tiltAngleIncremental: (Math.random() * 0.07) + 0.05,
					tiltAngle: 0
				});
			}

			var animationId;
			var startTime = Date.now();

			function draw() {
				ctx.clearRect(0, 0, width, height);
				for (var j = 0; j < pieces.length; j++) {
					var p = pieces[j];
					ctx.beginPath();
					ctx.lineWidth = p.r / 2;
					ctx.strokeStyle = p.color;
					ctx.moveTo(p.x + p.tilt + (p.r / 4), p.y);
					ctx.lineTo(p.x + p.tilt, p.y + p.tilt + (p.r / 4));
					ctx.stroke();

					p.tiltAngle += p.tiltAngleIncremental;
					p.y += (Math.cos(p.d) + 3 + p.r / 2) / 2;
					p.tilt = Math.sin(p.tiltAngle - (j / 3)) * 15;
				}

				if (Date.now() - startTime < 3500) {
					animationId = requestAnimationFrame(draw);
				} else {
					ctx.clearRect(0, 0, width, height);
					cancelAnimationFrame(animationId);
				}
			}
			draw();
		}

		// ── Submit Button Handler ─────────────────────────────────────────────
		if (submitBtn) {
			submitBtn.addEventListener('click', function () {
				if (isProcessing) return;
				var formData = getFormData();
				if (!formData) return;
				hideNotice();

				// ① TEST MODE — Simulated Donation (any gateway)
				if (d.mode === 'test') {
					setProcessing(true, 'Recording Test Donation...');
					sendAjax('awe_cf_record_test_donation', { gateway: selectedMethod })
						.then(handlePaymentSuccess)
						.catch(function (err) {
							if (err.message !== 'validation') showNotice(err.message || 'Test donation failed. Please try again.');
						})
						.finally(function () { setProcessing(false); });
					return;
				}

				// ② LIVE MODE — Stripe Hosted Checkout Redirect
				if (selectedMethod === 'stripe') {
					if (!d.stripeReady) {
						showNotice('Stripe is not configured. Please enter your Stripe Secret Key in Settings.');
						return;
					}

					setProcessing(true, 'Redirecting to Stripe Checkout...');
					var reqId = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : ('req_' + Date.now());

					sendAjax('awe_cf_create_stripe_intent', { request_id: reqId })
						.then(function (res) {
							if (res && res.redirect_url) {
								window.location.href = res.redirect_url;
							} else {
								throw new Error('Could not obtain Stripe checkout URL.');
							}
						})
						.catch(function (err) {
							setProcessing(false);
							if (err.message !== 'validation') {
								showNotice(err.message || 'Could not start Stripe payment session.');
							}
						});
					return;
				}

				// ③ LIVE MODE — PayPal Hosted Portal Redirect
				if (selectedMethod === 'paypal') {
					if (!d.paypalReady) {
						showNotice('PayPal is not configured. Please enter your PayPal Client ID and Secret in Settings.');
						return;
					}

					setProcessing(true, 'Redirecting to PayPal Portal...');

					sendAjax('awe_cf_create_paypal_order')
						.then(function (res) {
							if (res && res.redirect_url) {
								window.location.href = res.redirect_url;
							} else {
								throw new Error('Could not obtain PayPal checkout URL.');
							}
						})
						.catch(function (err) {
							setProcessing(false);
							if (err.message !== 'validation') {
								showNotice(err.message || 'Could not start PayPal payment session.');
							}
						});
				}
			});
		}

		// ── Helper: Processing State ──────────────────────────────────────────
		function setProcessing(state, label) {
			isProcessing = state;
			if (!submitBtn) return;
			submitBtn.disabled = state;
			if (state && label) {
				submitBtn.innerHTML = '⏳ ' + label;
			} else {
				submitBtn.disabled = false;
				updateSubmitBtnAmount();
			}
		}
	}
})();
