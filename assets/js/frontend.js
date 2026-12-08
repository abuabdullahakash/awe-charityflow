/**
 * AWE CharityFlow – Frontend Interactive Engine v4.0
 *
 * Handles:
 *   • Template 1 (Sidebar Box): Redirects to checkout
 *   • Social share copy-to-clipboard
 *   • Global toast notifications
 *
 * Zero jQuery dependency. Pure Vanilla JS.
 */

(function () {
  'use strict';

  /* ─── Configuration ──────────────────────────────────────────────── */
  var DATA       = (typeof aweCFData !== 'undefined') ? aweCFData : {};
  var COPIED_MSG = DATA.copied || 'Link copied to clipboard!';

  /* ─── Main Object ────────────────────────────────────────────────── */
  var aweCF = {

    activeCampaign: { id: 0, name: '' },

    init: function () {
      var self = this;
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { self.onReady(); });
      } else {
        self.onReady();
      }
    },

    onReady: function () {
      this.injectGlobalModals();
      this.bindEvents();
    },

    /* ══════════════════════════════════════════════════════════════════
     * INJECT GLOBAL TOAST
     * ══════════════════════════════════════════════════════════════════ */
    injectGlobalModals: function () {
      if (document.getElementById('aweGlobalToast')) return;
      if (!document.body) return;

      var container = document.createElement('div');
      container.id  = 'awe-global-modals';
      container.innerHTML = '<div id="aweGlobalToast" class="awe-global-toast">✓ <span id="aweGlobalToastText">Link copied!</span></div>';
      document.body.appendChild(container);
    },

    /* ══════════════════════════════════════════════════════════════════
     * CHIP & GATEWAY HELPERS
     * ══════════════════════════════════════════════════════════════════ */
    selectChip: function (chip) {
      if (!chip) return;
      var block = chip.closest('.awe-presets-block') || chip.closest('.awe-donation-sidebar-box') || chip.closest('.awe-donation-modal-card') || chip.parentElement;
      if (!block) return;
      block.querySelectorAll('.awe-chip').forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active');
      var amt = chip.getAttribute('data-amount');
      var input = block.querySelector('.awe-custom-amount-input');
      if (input) {
        if (amt === 'custom') { input.focus(); input.select(); }
        else { input.value = amt; }
      }
    },

    syncCustomAmount: function (input) {
      if (!input) return;
      var val = parseFloat(input.value);
      var block = input.closest('.awe-presets-block') || input.closest('.awe-donation-sidebar-box') || input.closest('.awe-donation-modal-card') || input.parentElement;
      if (!block) return;
      var matched = false;
      block.querySelectorAll('.awe-chip').forEach(function (c) {
        if (parseFloat(c.getAttribute('data-amount')) === val) { c.classList.add('active'); matched = true; }
        else { c.classList.remove('active'); }
      });
      if (!matched) {
        var customChip = block.querySelector('.awe-chip[data-amount="custom"], .awe-chip-custom');
        if (customChip) customChip.classList.add('active');
      }
    },

    /* ══════════════════════════════════════════════════════════════════
     * GLOBAL EVENT BINDING
     * ══════════════════════════════════════════════════════════════════ */
    bindEvents: function () {
      var self = this;

      /* Universal click handler */
      document.addEventListener('click', function (e) {
        var t = e.target;
        var chip      = t.closest ? t.closest('.awe-chip') : null;
        var copyBtn   = t.closest ? t.closest('.awe-copy-link-btn, .awe-copy-link') : null;

        if (chip)       self.selectChip(chip);
        else if (copyBtn) {
          var url = copyBtn.getAttribute('data-url') || window.location.href.split('#')[0];
          self.copyToClipboard(url);
        }
      }, false);

      /* Input sync */
      document.addEventListener('input', function (e) {
        if (e.target && e.target.classList.contains('awe-custom-amount-input')) {
          self.syncCustomAmount(e.target);
        }
      }, false);

      /* Single Campaign Donation Form Submit: Save to SessionStorage */
      document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form && form.classList.contains('awe-donation-sidebar-box')) {
          try {
            var amtInput   = form.querySelector('[name="amount"], .awe-custom-amount-input');
            var nameInput  = form.querySelector('[name="donor_name"]');
            var emailInput = form.querySelector('[name="donor_email"]');
            var noteInput  = form.querySelector('[name="donor_message"], [name="donor_note"]');

            if (amtInput && amtInput.value) {
              sessionStorage.setItem('awe_prefill_amount', amtInput.value);
            }
            if (nameInput && nameInput.value) {
              sessionStorage.setItem('awe_prefill_name', nameInput.value);
            }
            if (emailInput && emailInput.value) {
              sessionStorage.setItem('awe_prefill_email', emailInput.value);
            }
            if (noteInput && noteInput.value) {
              sessionStorage.setItem('awe_prefill_note', noteInput.value);
            }
          } catch (err) {}
        }
      }, true);

      /* Trip Destination Select Change: Auto-populate Recommended Target Goal & Info Preview */
      function syncVolunteerTrip(sel) {
        if (!sel || !sel.options) return;
        var opt = sel.options[sel.selectedIndex];
        var infoCard = document.getElementById('awe_vol_trip_info_card');
        if (!opt || !opt.value) {
          if (infoCard) infoCard.style.display = 'none';
          return;
        }

        var goal  = opt.getAttribute('data-goal');
        var badge = opt.getAttribute('data-badge');
        var dates = opt.getAttribute('data-dates');
        var about = opt.getAttribute('data-about');

        var goalInput = document.getElementById('awe_vol_goal_input') || document.querySelector('[name="vol_goal"]');
        if (goal && goalInput) {
          goalInput.value = goal;
        }

        if (infoCard) {
          infoCard.style.display = 'block';
        }

        var badgeEl = document.getElementById('awe_vol_preview_badge');
        if (badgeEl) {
          badgeEl.textContent = badge ? ('📍 ' + badge) : '📍 Global Impact';
        }

        var datesEl = document.getElementById('awe_vol_preview_dates');
        if (datesEl) {
          datesEl.textContent = dates ? ('📅 ' + dates) : '';
        }

        var aboutEl = document.getElementById('awe_vol_preview_about');
        if (aboutEl) {
          aboutEl.innerText = about || '';
        }
      }

      var tripSelect = document.getElementById('awe_vol_trip_select');
      if (tripSelect) {
        syncVolunteerTrip(tripSelect);
      }

      document.addEventListener('change', function (e) {
        if (e.target && (e.target.id === 'awe_vol_trip_select' || e.target.name === 'vol_trip')) {
          syncVolunteerTrip(e.target);
        }
      }, false);

      /* Volunteer Form: Image Upload & Preview Handler */
      function setupImageUpload(boxId, inputId, placeholderId, previewId, imgId, nameId, changeBtnId, removeBtnId) {
        var box         = document.getElementById(boxId);
        var input       = document.getElementById(inputId);
        var placeholder = document.getElementById(placeholderId);
        var preview     = document.getElementById(previewId);
        var img         = document.getElementById(imgId);
        var nameEl      = document.getElementById(nameId);
        var changeBtn   = document.getElementById(changeBtnId);
        var removeBtn   = document.getElementById(removeBtnId);

        if (!box || !input) return;

        // Ensure clean default state on page load
        box.classList.remove('has-file');

        if (placeholder) {
          placeholder.addEventListener('click', function (e) {
            e.preventDefault();
            input.click();
          });
        }

        if (changeBtn) {
          changeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            input.click();
          });
        }

        if (removeBtn) {
          removeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            input.value = '';
            box.classList.remove('has-file');
            if (img) img.src = '';
            if (nameEl) nameEl.textContent = '';
          });
        }

        input.addEventListener('change', function () {
          if (input.files && input.files[0]) {
            var file = input.files[0];
            if (nameEl) nameEl.textContent = file.name;

            var reader = new FileReader();
            reader.onload = function (ev) {
              if (img) img.src = ev.target.result;
              box.classList.add('has-file');
            };
            reader.readAsDataURL(file);
          } else {
            box.classList.remove('has-file');
            if (img) img.src = '';
            if (nameEl) nameEl.textContent = '';
          }
        });
      }

      setupImageUpload(
        'awe_avatar_upload_box',
        'awe_vol_avatar_input',
        'awe_avatar_placeholder',
        'awe_avatar_preview',
        'awe_avatar_preview_img',
        'awe_avatar_filename',
        'awe_avatar_change_btn',
        'awe_avatar_remove_btn'
      );

      setupImageUpload(
        'awe_banner_upload_box',
        'awe_vol_banner_input',
        'awe_banner_placeholder',
        'awe_banner_preview',
        'awe_banner_preview_img',
        'awe_banner_filename',
        'awe_banner_change_btn',
        'awe_banner_remove_btn'
      );

      /* Volunteer Campaign Form AJAX Handler */
      var volForm = document.getElementById('aweVolunteerCampaignForm');
      if (volForm) {
        volForm.addEventListener('submit', function (e) {
          e.preventDefault();
          var submitBtn = volForm.querySelector('button[type="submit"]');
          var feedback  = volForm.querySelector('.awe-form-feedback');
          var origText  = submitBtn ? submitBtn.innerHTML : '';

          if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '⏳ Submitting Campaign...';
          }
          if (feedback) {
            feedback.style.display = 'none';
          }

          var fd = new FormData(volForm);
          fd.append('action', 'awe_submit_volunteer_campaign');
          if (!fd.get('nonce')) {
            fd.append('nonce', DATA.nonce || fd.get('awe_form_nonce') || '');
          }

          fetch(DATA.ajaxUrl || '/wp-admin/admin-ajax.php', {
            method: 'POST',
            body: fd
          })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.innerHTML = origText;
            }
            if (res.success && res.data) {
              volForm.reset();
              if (document.getElementById('awe_avatar_remove_btn')) document.getElementById('awe_avatar_remove_btn').click();
              if (document.getElementById('awe_banner_remove_btn')) document.getElementById('awe_banner_remove_btn').click();
              if (document.getElementById('awe_vol_trip_info_card')) document.getElementById('awe_vol_trip_info_card').style.display = 'none';
              if (window.turnstile && typeof window.turnstile.reset === 'function') {
                try { window.turnstile.reset(); } catch (te) {}
              }
              if (res.data.isPending) {
                // Show Pending Review Modal
                var pendingModal = document.getElementById('aweCampaignPendingModal');
                var emailDisplay = document.getElementById('awePendingEmailDisplay');
                if (emailDisplay && res.data.email) {
                  emailDisplay.innerText = res.data.email;
                }
                if (pendingModal) {
                  pendingModal.style.display = 'flex';
                }
              } else {
                // Show Celebratory Congratulations Modal
                var successModal = document.getElementById('aweCampaignSuccessModal');
                if (document.getElementById('aweSuccessVolName')) document.getElementById('aweSuccessVolName').innerText = res.data.name || '';
                if (document.getElementById('aweSuccessTripName')) document.getElementById('aweSuccessTripName').innerText = res.data.trip || '';
                if (document.getElementById('aweSuccessGoalVal')) document.getElementById('aweSuccessGoalVal').innerText = res.data.goal || '';
                if (document.getElementById('aweSuccessShareUrl')) document.getElementById('aweSuccessShareUrl').value = res.data.campaignUrl || '';
                if (document.getElementById('aweSocialWhatsApp')) document.getElementById('aweSocialWhatsApp').href = res.data.whatsappUrl || '#';
                if (document.getElementById('aweSocialFacebook')) document.getElementById('aweSocialFacebook').href = res.data.facebookUrl || '#';
                if (document.getElementById('aweSocialTwitter')) document.getElementById('aweSocialTwitter').href = res.data.twitterUrl || '#';
                if (document.getElementById('aweSocialLinkedIn')) document.getElementById('aweSocialLinkedIn').href = res.data.linkedinUrl || '#';
                if (document.getElementById('aweModalViewCampaignBtn')) document.getElementById('aweModalViewCampaignBtn').href = res.data.campaignUrl || '#';

                if (successModal) {
                  successModal.style.display = 'flex';
                }
              }
            } else {
              throw new Error(res.data && res.data.message ? res.data.message : 'Submission failed. Please try again.');
            }
          })
          .catch(function (err) {
            if (window.turnstile && typeof window.turnstile.reset === 'function') {
              try { window.turnstile.reset(); } catch (te) {}
            }
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.innerHTML = origText;
            }
            if (feedback) {
              feedback.style.display = 'block';
              feedback.style.color = '#b91c1c';
              feedback.style.background = '#fef2f2';
              feedback.style.border = '1px solid #fecaca';
              feedback.style.padding = '12px 16px';
              feedback.style.borderRadius = '8px';
              feedback.textContent = '✕ ' + err.message;
            }
          });
        });
      }

      /* Modal Close & Copy Link Listeners */
      document.addEventListener('click', function (e) {
        var t = e.target;
        // Close modal buttons
        if (t.classList.contains('awe-modal-close-btn') || t.classList.contains('awe-modal-dismiss-btn') || t.classList.contains('awe-modal-overlay')) {
          var openModals = document.querySelectorAll('.awe-modal-overlay');
          openModals.forEach(function (m) { m.style.display = 'none'; });
        }

        // Modal Copy Link Button
        if (t.id === 'aweModalCopyLinkBtn' || (t.closest && t.closest('#aweModalCopyLinkBtn'))) {
          var input = document.getElementById('aweSuccessShareUrl');
          var toast = document.getElementById('aweModalCopiedToast');
          if (input && input.value) {
            self.copyToClipboard(input.value);
            if (toast) {
              toast.style.display = 'block';
              setTimeout(function () { toast.style.display = 'none'; }, 3000);
            }
          }
        }
      });

      // Escape key to close modals
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
          var openModals = document.querySelectorAll('.awe-modal-overlay');
          openModals.forEach(function (m) { m.style.display = 'none'; });
        }
      });
    },

    /* ══════════════════════════════════════════════════════════════════
     * UTILITIES
     * ══════════════════════════════════════════════════════════════════ */
    showToast: function (msg) {
      var toast = document.getElementById('aweGlobalToast');
      var span  = document.getElementById('aweGlobalToastText');
      if (toast && span) {
        span.innerText = msg;
        toast.classList.add('show');
        setTimeout(function () { toast.classList.remove('show'); }, 3500);
      }
    },

    copyToClipboard: function (text) {
      var self = this;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text)
          .then(function () { self.showToast('✓ ' + COPIED_MSG); })
          .catch(function () { prompt('Copy this link:', text); });
      } else {
        prompt('Copy this link:', text);
      }
    }
  };

  /* ── Expose globally ──────────────────────────────────────────── */
  window.aweCF          = aweCF;
  window.aweCharityFlow = aweCF;

  /* ── Boot ─────────────────────────────────────────────────────── */
  aweCF.init();

})();
