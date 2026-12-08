/**
 * AWE CharityFlow Admin JavaScript
 */

(function($) {
  'use strict';

  $(document).ready(function() {
    // Media Uploader Handler for Admin Meta Boxes
    $(document).on('click', '.awe-media-upload-btn', function(e) {
      e.preventDefault();
      const $btn = $(this);
      const targetSelector = $btn.data('target');
      const $input = $(targetSelector);

      const frame = wp.media({
        title: 'Select or Upload Media File',
        button: {
          text: 'Use This File'
        },
        multiple: false
      });

      frame.on('select', function() {
        const attachment = frame.state().get('selection').first().toJSON();
        $input.val(attachment.url).trigger('change');
      });

      frame.open();
    });
    // ==========================================
    // Multi-Image Gallery Picker Handler (Campaign Gallery)
    // ==========================================
    let galleryFrame;
    $(document).on('click', '.awe-gallery-upload-btn', function(e) {
      e.preventDefault();
      const $hiddenInput = $('#awe_campaign_gallery_ids');
      const $previewWrap = $('#awe-gallery-preview-wrap');

      if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
        alert('WordPress Media Library is not loaded. Please refresh the page or check admin scripts.');
        return;
      }

      // If the media frame already exists, reopen it
      if (galleryFrame) {
        galleryFrame.open();
        return;
      }

      // Create new multi-image media frame with additive selection mode (multiple: 'add')
      // This enables selecting unlimited multiple images with single clicks (checkbox style)
      galleryFrame = wp.media({
        title: 'Select or Upload Campaign Gallery Images',
        button: { text: 'Add Selected Images to Gallery' },
        states: [
          new wp.media.controller.Library({
            title: 'Select Campaign Gallery Images (Click to Select Multiple)',
            filterable: 'all',
            multiple: 'add',
            library: wp.media.query({ type: 'image' })
          })
        ]
      });

      // Clear previous modal selection on open so each open is clean
      galleryFrame.on('open', function() {
        const selection = galleryFrame.state().get('selection');
        if (selection) {
          selection.reset();
        }
      });

      // Handle multi-image selection callback
      galleryFrame.on('select', function() {
        const selection = galleryFrame.state().get('selection');
        if (!selection || !selection.length) {
          return;
        }

        let currentIds = $hiddenInput.val() ? $hiddenInput.val().split(',').map(Number).filter(Boolean) : [];
        $previewWrap.find('.awe-gallery-empty-hint').remove();

        selection.each(function(attachment) {
          const item = attachment.toJSON();
          const imgId = item.id;

          if (currentIds.indexOf(imgId) === -1) {
            currentIds.push(imgId);
            const thumbUrl = (item.sizes && item.sizes.thumbnail) ? item.sizes.thumbnail.url : item.url;
            const itemHtml = '<div class="awe-gallery-item" data-id="' + imgId + '" style="position:relative; width:90px; height:90px; border-radius:4px; overflow:hidden; border:1px solid #cbd5e1; box-shadow:0 1px 2px rgba(0,0,0,0.05); cursor:grab;">' +
              '<img src="' + thumbUrl + '" style="width:100%; height:100%; object-fit:cover;" />' +
              '<button type="button" class="awe-gallery-remove-item" title="Remove image" style="position:absolute; top:3px; right:3px; background:#ef4444; color:#fff; border:none; border-radius:50%; width:20px; height:20px; font-size:12px; line-height:1; cursor:pointer; display:flex; align-items:center; justify-content:center;">&times;</button>' +
              '</div>';
            $previewWrap.append(itemHtml);
          }
        });

        $hiddenInput.val(currentIds.join(',')).trigger('change');
      });

      galleryFrame.open();
    });

    // Make gallery preview sortable by drag & drop
    if ($.fn && $.fn.sortable) {
      $('#awe-gallery-preview-wrap').sortable({
        items: '.awe-gallery-item',
        cursor: 'grabbing',
        opacity: 0.75,
        update: function() {
          const ids = [];
          $('#awe-gallery-preview-wrap .awe-gallery-item').each(function() {
            ids.push($(this).data('id'));
          });
          $('#awe_campaign_gallery_ids').val(ids.filter(Boolean).join(',')).trigger('change');
        }
      });
    }

    // Remove single image from gallery
    $(document).on('click', '.awe-gallery-remove-item', function(e) {
      e.preventDefault();
      const $item = $(this).closest('.awe-gallery-item');
      const imgId = Number($item.data('id'));
      const $hiddenInput = $('#awe_campaign_gallery_ids');
      const $previewWrap = $('#awe-gallery-preview-wrap');

      let currentIds = $hiddenInput.val() ? $hiddenInput.val().split(',').map(Number).filter(Boolean) : [];
      currentIds = currentIds.filter(function(id) { return id !== imgId; });
      $hiddenInput.val(currentIds.join(',')).trigger('change');

      $item.fadeOut(150, function() {
        $(this).remove();
        if (currentIds.length === 0) {
          $previewWrap.html('<span class="awe-gallery-empty-hint" style="grid-column: 1 / -1; color:#94a3b8; font-size:12px; text-align:center; padding:10px;">No gallery images selected yet. Click "Add Images to Gallery" to choose photos.</span>');
        }
      });
    });

    // Clear all gallery images
    $(document).on('click', '.awe-gallery-clear-btn', function(e) {
      e.preventDefault();
      if (confirm('Are you sure you want to remove all gallery images?')) {
        $('#awe_campaign_gallery_ids').val('').trigger('change');
        $('#awe-gallery-preview-wrap').html('<span class="awe-gallery-empty-hint" style="grid-column: 1 / -1; color:#94a3b8; font-size:12px; text-align:center; padding:10px;">No gallery images selected yet. Click "Add Images to Gallery" to choose photos.</span>');
      }
    });

    // ==========================================
    // SMTP Mailer Interactive Controls
    // ==========================================

    const $providerSelect = $('#awe_cf_smtp_provider');
    const $hostInput      = $('#awe_cf_smtp_host');
    const $portInput      = $('#awe_cf_smtp_port');
    const $encSelect      = $('#awe_cf_smtp_encryption');
    const $appLink        = $('#awe-app-password-link');
    const $appText        = $('#awe-app-password-text');
    const $appDesc        = $('#awe-app-password-desc');
    const $appHelp        = $('#awe-app-password-help');
    const $advTable       = $('#awe-advanced-smtp-table');

    function updateSmtpProviderUI(provider, isManualChange) {
      if (provider === 'gmail') {
        if (isManualChange) {
          $hostInput.val('smtp.gmail.com');
          $portInput.val('587');
          $encSelect.val('tls');
        }
        $appLink.attr('href', 'https://myaccount.google.com/apppasswords');
        $appText.text('Click here to generate Google App Password');
        $appDesc.text('Google requires 2-Step Verification turned ON, then generate a 16-character App Password to paste here.');
        $appHelp.show();
      } else if (provider === 'office365') {
        if (isManualChange) {
          $hostInput.val('smtp.office365.com');
          $portInput.val('587');
          $encSelect.val('tls');
        }
        $appLink.attr('href', 'https://mysignins.microsoft.com/security-info');
        $appText.text('Click here for Microsoft Security & App Password');
        $appDesc.text('Ensure SMTP Client Authentication is enabled in Microsoft 365 Admin, and use an App Password.');
        $appHelp.show();
      } else {
        $appHelp.hide();
        if (isManualChange) {
          $advTable.slideDown(200);
        }
      }
    }

    // Bind provider dropdown change
    $providerSelect.on('change', function() {
      updateSmtpProviderUI($(this).val(), true);
    });

    // Toggle Advanced Parameters Visibility
    $('#awe-toggle-advanced-smtp').on('click', function() {
      $advTable.slideToggle(200);
    });

    // Toggle Password Visibility
    $('#awe-toggle-password-btn').on('click', function(e) {
      e.preventDefault();
      const $pwdInput = $('#awe_cf_smtp_password');
      const currentType = $pwdInput.attr('type');
      if (currentType === 'password') {
        $pwdInput.attr('type', 'text');
        $(this).text('🔒');
      } else {
        $pwdInput.attr('type', 'password');
        $(this).text('👁️');
      }
    });

    // AJAX Test Email Dispatcher
    $(document).on('click', '#awe-cf-send-test-email-btn, #awe-send-test-email-btn', function(e) {
      e.preventDefault();
      const $btn = $(this);
      const $spinner = $('#awe-test-spinner');
      const $result = $('#awe-test-email-result, #awe-test-email-feedback');
      const recipient = $('#awe-test-email-recipient').val().trim();

      if (!recipient) {
        $result.css({
          'background': '#fef2f2',
          'border': '1px solid #fca5a5',
          'color': '#991b1b',
          'display': 'block',
          'padding': '10px 14px',
          'border-radius': '6px',
          'margin-top': '10px'
        }).html('⚠️ Please enter a recipient email address.');
        return;
      }

      $btn.prop('disabled', true);
      $spinner.addClass('is-active');
      $result.hide();

      $.ajax({
        url: (typeof aweCFAdmin !== 'undefined') ? aweCFAdmin.ajaxUrl : ajaxurl,
        type: 'POST',
        data: {
          action: 'awe_cf_send_test_email',
          nonce: (typeof aweCFAdmin !== 'undefined') ? aweCFAdmin.testEmailNonce : '',
          test_email: recipient
        },
        success: function(response) {
          $spinner.removeClass('is-active');
          $btn.prop('disabled', false);
          $result.show();

          if (response && response.success) {
            $result.css({
              'background': '#f0fdf4',
              'border': '1px solid #86efac',
              'color': '#166534'
            }).text('🎉 ' + response.data.message);
          } else {
            const msg = (response && response.data && response.data.message) ? response.data.message : 'Unknown error sending test email.';
            $result.css({
              'background': '#fef2f2',
              'border': '1px solid #fca5a5',
              'color': '#991b1b'
            }).empty().append('❌ ', $('<strong>').text('Error: '), document.createTextNode(msg));
          }
        },
        error: function(xhr, status, error) {
          $spinner.removeClass('is-active');
          $btn.prop('disabled', false);
          $result.show().css({
            'background': '#fef2f2',
            'border': '1px solid #fca5a5',
            'color': '#991b1b'
          }).empty().append('❌ ', $('<strong>').text('Network / Server Error: '), document.createTextNode(String(error || '')));
        }
      });
    });

    // ==========================================
    // Copy Shortcode Button
    // ==========================================
    $(document).on('click', '.awe-copy-btn', function(e) {
      e.preventDefault();
      const text = $(this).data('text');
      const $btn = $(this);
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function() {
          const orig = $btn.html();
          $btn.html('✅ Copied!');
          setTimeout(function() { $btn.html(orig); }, 2000);
        });
      } else {
        const $temp = $('<input>').val(text).appendTo('body').select();
        document.execCommand('copy');
        $temp.remove();
        const orig = $btn.html();
        $btn.html('✅ Copied!');
        setTimeout(function() { $btn.html(orig); }, 2000);
      }
    });

    // ==========================================
    // Volunteer Form Builder & Dynamic Live Preview
    // ==========================================
    function updateFormPreviewTrips() {
      const $select = $('#awe-preview-trip-select');
      if (!$select.length) return;

      const currentVal = $select.val();
      $select.empty();
      $('.awe-trip-card').each(function() {
        const title = $(this).find('.awe-trip-input-title').val() || 'Untitled Trip';
        const dates = $(this).find('.awe-trip-input-dates').val();
        const goal  = $(this).find('.awe-trip-input-goal').val() || '2000';
        const label = dates ? title + ' (' + dates + ')' : title;
        const $opt  = $('<option>', { value: title, text: label }).attr('data-goal', goal);
        $select.append($opt);
      });

      if (currentVal && $select.find(`option[value="${currentVal}"]`).length) {
        $select.val(currentVal);
      }
      
      const selGoal = $select.find(':selected').attr('data-goal');
      if (selGoal) {
        $('#awe-preview-goal-input').val(selGoal);
      }
    }

    // Bind real-time input changes to Live Preview
    $(document).on('change', '#awe-preview-trip-select', function() {
      const goal = $(this).find(':selected').attr('data-goal') || '2000';
      $('#awe-preview-goal-input').val(goal);
    });

    // Sync Color Picker to Text Input & Live Preview
    $(document).on('input change', '.awe-color-picker-sync', function() {
      const targetSelector = $(this).data('target');
      const colorVal = $(this).val();
      if (targetSelector) {
        $(targetSelector).val(colorVal);
      }
      updateFormVisualPreview();
    });

    $(document).on('input change', '.awe-style-live-input', function() {
      const inputId = $(this).attr('id');
      const val = $(this).val();
      const $colorPicker = $(`[data-target="#${inputId}"]`);
      if ($colorPicker.length && /^#[0-9A-F]{6}$/i.test(val)) {
        $colorPicker.val(val);
      }
      updateFormVisualPreview();
    });

    function updateFormVisualPreview() {
      const labelColor = $('#awe_input_label_color').val() || '#1e293b';
      const placeholderColor = $('#awe_input_placeholder_color').val() || '#94a3b8';
      const radius = parseInt($('#awe_builder_border_radius').val(), 10) || 0;
      const btnBg = $('#awe_input_btn_bg').val() || '#cb4154';
      const btnHoverBg = $('#awe_input_btn_hover').val() || '#b91c1c';
      const btnTextColor = $('#awe_input_btn_text').val() || '#ffffff';

      // Update Preview Elements
      $('#awe-form-live-preview-card').css('border-radius', radius + 'px');
      $('.awe-preview-label').css('color', labelColor);
      $('.awe-preview-control').css('border-radius', radius + 'px');

      const $btn = $('#awe-preview-submit-btn');
      $btn.css({
        'background': btnBg,
        'border-color': btnHoverBg,
        'color': btnTextColor,
        'border-radius': radius + 'px'
      });

      const $prefix = $('.awe-preview-prefix');
      $prefix.css({
        'background': btnBg,
        'border-color': btnBg,
        'color': btnTextColor,
        'border-radius': radius + 'px 0 0 ' + radius + 'px'
      });

      const focusColor = $('#awe_input_focus_color').val() || '#cb4154';

      // Convert hex to rgb for soft glow shadow
      let r = 203, g = 65, b = 84;
      const cleanHex = focusColor.replace('#', '');
      if (cleanHex.length === 6) {
        r = parseInt(cleanHex.substring(0, 2), 16);
        g = parseInt(cleanHex.substring(2, 4), 16);
        b = parseInt(cleanHex.substring(4, 6), 16);
      } else if (cleanHex.length === 3) {
        r = parseInt(cleanHex.substring(0, 1) + cleanHex.substring(0, 1), 16);
        g = parseInt(cleanHex.substring(1, 2) + cleanHex.substring(1, 2), 16);
        b = parseInt(cleanHex.substring(2, 3) + cleanHex.substring(2, 3), 16);
      }
      const focusGlow = `rgba(${r}, ${g}, ${b}, 0.18)`;

      // Inject or update dynamic style for placeholder, hover, and active focus glow in preview
      let $style = $('#awe-preview-dynamic-style');
      if (!$style.length) {
        $style = $('<style id="awe-preview-dynamic-style"></style>').appendTo('head');
      }
      $style.html(`
        #awe-form-live-preview-card .awe-preview-control::placeholder {
          color: ${placeholderColor} !important;
        }
        #awe-form-live-preview-card .awe-preview-control:focus,
        #awe-form-live-preview-card input:focus,
        #awe-form-live-preview-card select:focus,
        #awe-form-live-preview-card textarea:focus {
          border-color: ${focusColor} !important;
          outline: none !important;
          box-shadow: 0 0 0 3px ${focusGlow} !important;
        }
        #awe-preview-submit-btn:hover {
          background: ${btnHoverBg} !important;
          border-color: ${btnHoverBg} !important;
        }
      `);
    }

    $(document).on('input', '#awe_builder_btn_text', function() {
      const val = $(this).val() || '🚀 Publish My Fundraising Page';
      $('#awe-preview-submit-btn').text(val);
    });

    // Sync TinyMCE content to textarea before form submission
    $('form').on('submit', function() {
      if (typeof tinyMCE !== 'undefined') {
        tinyMCE.triggerSave();
      }
    });

    // ==========================================
    // Accordion Toggle for Trip Destination Cards
    // ==========================================
    $(document).on('click', '.awe-trip-accordion-header', function(e) {
      if ($(e.target).closest('.awe-remove-trip-btn').length) {
        return; // Do not toggle when clicking remove button
      }
      const $card = $(this).closest('.awe-trip-accordion-item');
      const $body = $card.find('.awe-trip-accordion-body');
      const $toggleText = $card.find('.awe-trip-accordion-toggle-text');

      if ($card.hasClass('is-open')) {
        $body.slideUp(200, function() {
          $card.removeClass('is-open');
          $toggleText.text('Expand');
        });
      } else {
        $body.slideDown(200, function() {
          $card.addClass('is-open');
          $toggleText.text('Collapse');
        });
      }
    });

    // Expand All Trips
    $(document).on('click', '.awe-expand-all-trips-btn', function(e) {
      e.preventDefault();
      $('.awe-trip-accordion-item').each(function() {
        $(this).addClass('is-open');
        $(this).find('.awe-trip-accordion-body').slideDown(200);
        $(this).find('.awe-trip-accordion-toggle-text').text('Collapse');
      });
    });

    // Collapse All Trips
    $(document).on('click', '.awe-collapse-all-trips-btn', function(e) {
      e.preventDefault();
      $('.awe-trip-accordion-item').each(function() {
        $(this).removeClass('is-open');
        $(this).find('.awe-trip-accordion-body').slideUp(200);
        $(this).find('.awe-trip-accordion-toggle-text').text('Expand');
      });
    });

    // Real-time updates to Accordion Header & Live Form Preview
    $(document).on('input', '.awe-trip-input-title, .awe-trip-input-dates, .awe-trip-input-badge, .awe-trip-input-goal', function() {
      const $card = $(this).closest('.awe-trip-card');
      const title = $card.find('.awe-trip-input-title').val();
      const dates = $card.find('.awe-trip-input-dates').val();
      const badge = $card.find('.awe-trip-input-badge').val();

      $card.find('.awe-trip-card-title').text(title || 'New Trip Destination');

      const $datesPreview = $card.find('.awe-trip-card-dates-preview');
      if (dates) {
        $datesPreview.text('(' + dates + ')').show();
      } else {
        $datesPreview.hide();
      }

      const $badgePreview = $card.find('.awe-trip-card-badge-preview');
      if (badge) {
        $badgePreview.text(badge).show();
      } else {
        $badgePreview.hide();
      }

      updateFormPreviewTrips();
    });

    // Add New Trip Accordion Card with Dynamic WP Editor
    $('#awe-add-trip-btn').on('click', function(e) {
      e.preventDefault();
      const $container = $('#awe-trips-repeater-container');
      const newIndex = $container.find('.awe-trip-card').length;
      const uniqueId = Date.now();
      const editorId = 'awe_trip_about_' + newIndex + '_' + uniqueId;

      const tripHtml = `
        <div class="awe-trip-card awe-trip-accordion-item is-open" data-index="${newIndex}">
          <div class="awe-trip-accordion-header">
            <div class="awe-trip-accordion-header-left">
              <span class="dashicons dashicons-arrow-down-alt2 awe-trip-accordion-arrow"></span>
              <span class="dashicons dashicons-location awe-trip-icon"></span>
              <div class="awe-trip-header-info">
                <strong class="awe-trip-card-title">New Trip Destination</strong>
                <span class="awe-trip-card-dates-preview" style="display:none;"></span>
                <span class="awe-trip-card-badge-preview" style="display:none;"></span>
              </div>
            </div>
            <div class="awe-trip-accordion-header-right">
              <span class="awe-trip-accordion-toggle-text">Collapse</span>
              <button type="button" class="button button-link-delete awe-remove-trip-btn" title="Remove this Trip">
                ✕ Remove
              </button>
            </div>
          </div>
          <div class="awe-trip-accordion-body" style="display:block;">
            <input type="hidden" name="awe_cf_volunteer_trips[${newIndex}][id]" value="trip_${uniqueId}">
            <div style="display:grid; grid-template-columns: 1.2fr 1fr; gap:12px; margin-bottom:12px;">
              <div>
                <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">Trip Destination Title *</label>
                <input type="text" class="awe-trip-input-title" name="awe_cf_volunteer_trips[${newIndex}][title]" value="" placeholder="e.g. Guatemala Health & Community Build" style="width:100%; padding:6px 9px;" required>
              </div>
              <div>
                <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">Trip Dates (Optional)</label>
                <input type="text" class="awe-trip-input-dates" name="awe_cf_volunteer_trips[${newIndex}][dates]" value="" placeholder="e.g. Nov 14 - 22, 2026" style="width:100%; padding:6px 9px;">
              </div>
            </div>
            <div style="margin-bottom:12px;">
              <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">Location / Country Badge Text *</label>
              <input type="text" class="awe-trip-input-badge" name="awe_cf_volunteer_trips[${newIndex}][badge]" value="" placeholder="e.g. Antigua, Guatemala" style="width:100%; padding:6px 9px;" required>
              <small style="color:#64748b; font-size:11px;">Appears as the badge on cards & single campaign pages.</small>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:14px;">
              <div>
                <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">Suggested Target Goal ($ USD) *</label>
                <input type="number" class="awe-trip-input-goal" name="awe_cf_volunteer_trips[${newIndex}][default_goal]" value="2000" style="width:100%; padding:6px 9px;" placeholder="2000">
                <small style="color:#64748b; font-size:11px;">Auto-fills in form when this trip is selected.</small>
              </div>
              <div>
                <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px; color:#475569;">Default Cover Banner Image URL</label>
                <div style="display:flex; gap:6px;">
                  <input type="url" id="awe_trip_banner_${newIndex}" class="awe-trip-input-banner" name="awe_cf_volunteer_trips[${newIndex}][default_banner]" value="" placeholder="https://.../banner.jpg" style="flex:1; padding:6px 9px;">
                  <button type="button" class="button button-secondary awe-media-upload-btn" data-target="#awe_trip_banner_${newIndex}" title="Choose from Media Library">
                    📷
                  </button>
                </div>
                <small style="color:#64748b; font-size:11px;">Fallback if volunteer does not upload a banner.</small>
              </div>
            </div>
            <div style="margin-top:10px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                <label style="font-weight:600; font-size:12px; color:#1e293b; margin:0;">
                  🏠 Default "About the Build Trip / Charity Mission Overview" (Project Description) *
                </label>
                <span style="font-size:11px; color:#2563eb; font-weight:600;">
                  ✍️ Visual / WYSIWYG Editor
                </span>
              </div>
              <div class="awe-trip-editor-wrapper">
                <textarea id="${editorId}" class="awe-trip-input-about wp-editor-area" name="awe_cf_volunteer_trips[${newIndex}][default_about]" rows="6" style="width:100%; padding:10px; border:none;"></textarea>
              </div>
              <small style="color:#64748b; font-size:11.5px; display:block; margin-top:5px;">
                💡 This official rich text will automatically be inserted as the campaign's main content description when a volunteer submits this trip.
              </small>
            </div>
          </div>
        </div>
      `;
      $container.append(tripHtml);

      // Dynamically initialize WordPress WYSIWYG Editor on the new textarea
      if (typeof wp !== 'undefined' && wp.editor) {
        wp.editor.initialize(editorId, {
          tinymce: {
            wpautop: true,
            plugins: 'charmap colorpicker hr lists paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpgallery wplink wptextpattern wpview',
            toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo'
          },
          quicktags: true,
          mediaButtons: true
        });
      }

      updateFormPreviewTrips();
    });

    // Remove Trip Card & Cleanup Editor Instance
    $(document).on('click', '.awe-remove-trip-btn', function(e) {
      e.preventDefault();
      e.stopPropagation();

      if ($('.awe-trip-card').length <= 1) {
        alert('You must have at least one trip destination configured.');
        return;
      }
      if (confirm('Are you sure you want to remove this trip destination?')) {
        const $card = $(this).closest('.awe-trip-card');
        const editorId = $card.find('.wp-editor-area, .awe-trip-input-about').attr('id');

        // Destroy dynamic TinyMCE instance before removing DOM
        if (editorId && typeof wp !== 'undefined' && wp.editor) {
          try {
            wp.editor.remove(editorId);
          } catch (err) {
            console.warn('Could not remove editor instance:', err);
          }
        }

        $card.fadeOut(200, function() {
          $(this).remove();
          // Re-index remaining trip cards
          $('.awe-trip-card').each(function(idx) {
            $(this).attr('data-index', idx);
            $(this).find('input, textarea').each(function() {
              const name = $(this).attr('name');
              if (name) {
                $(this).attr('name', name.replace(/\[\d+\]/, '[' + idx + ']'));
              }
            });
          });
          updateFormPreviewTrips();
        });
      }
    });

    // ==========================================
    // 1-Click Campaign Quick Approve Handler (All Campaigns List)
    // ==========================================
    $(document).on('click', '.awe-quick-approve-btn', function(e) {
      const $btn = $(this);
      const postId = $btn.data('post-id');
      if (!postId) return; // Allow standard link navigation if no data-post-id

      e.preventDefault();
      const origHtml = $btn.html();
      $btn.html('⏳ Approving...').css('pointer-events', 'none');

      $.ajax({
        url: (typeof aweCFAdmin !== 'undefined') ? aweCFAdmin.ajaxUrl : ajaxurl,
        type: 'POST',
        data: {
          action: 'awe_approve_campaign',
          nonce: (typeof aweCFAdmin !== 'undefined') ? aweCFAdmin.adminNonce : '',
          post_id: postId
        },
        success: function(response) {
          if (response && response.success) {
            const $container = $btn.closest('td');
            if ($container.length) {
              $container.html('<span style="background:#dcfce7; color:#15803d; border:1px solid #86efac; padding:4px 10px; border-radius:12px; font-weight:700; font-size:11.5px; display:inline-flex; align-items:center; gap:4px;">✅ Live / Active</span>');
            } else {
              $btn.replaceWith('<span style="color:#16a34a; font-weight:700;">✅ Live / Active</span>');
            }
          } else {
            alert((response && response.data && response.data.message) ? response.data.message : 'Error approving campaign.');
            $btn.html(origHtml).css('pointer-events', 'auto');
          }
        },
        error: function() {
          alert('Network error approving campaign.');
          $btn.html(origHtml).css('pointer-events', 'auto');
        }
      });
    });

  });

})(jQuery);
