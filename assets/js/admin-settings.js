/**
 * Store Locator Admin Settings Scripts
 */
jQuery(document).ready(function($) {

	// 1. Location Provider: Toggle Google API Key visibility
	var providerSelect = document.getElementById('store_locator_location_provider');
	var apiKeyGroup    = document.getElementById('sl-google-api-key-group');
	if (providerSelect && apiKeyGroup) {
		function toggleApiKey() {
			apiKeyGroup.style.display = (providerSelect.value === 'google') ? 'block' : 'none';
		}
		toggleApiKey();
		providerSelect.addEventListener('change', toggleApiKey);
	}

	// Password Toggle for Google API Key
	$('.sl-toggle-password').on('click', function() {
		var $input = $('#google_api_key');
		if ($input.length) {
			$input.attr('type', ($input.attr('type') === 'password') ? 'text' : 'password');
		}
	});

	// 2. Country Selector Mode: Toggle adaptive threshold note
	var modeSelect = document.getElementById('store_locator_country_selector_mode');
	if (modeSelect) {
		modeSelect.addEventListener('change', function() {
			var note = document.getElementById('sl_adaptive_note');
			if (note) {
				note.style.display = (this.value === 'adaptive') ? 'block' : 'none';
			}
		});
	}

	// 3. Drawer Position Segmented Control
	$('#sl-drawer-position-group').on('click', '.sl-segment', function(e) {
		var $radio = $(this).find('input[type="radio"]');
		if (!$radio.prop('checked')) {
			$radio.prop('checked', true).trigger('change');
		}
		$('#sl-drawer-position-group .sl-segment').removeClass('active');
		$(this).addClass('active');
	});

	$('#sl-drawer-position-group input[type="radio"]').on('change', function() {
		$('#sl-drawer-position-group .sl-segment').removeClass('active');
		$(this).closest('.sl-segment').addClass('active');
		if (typeof window.syncAdminSettingsToDrawer === 'function') {
			window.syncAdminSettingsToDrawer();
		}
	});

	// 4. Premium Badge Image Uploader (Media Modal)
	$('.store-locator-upload-badge').on('click', function(e) {
		e.preventDefault();
		if (typeof wp === 'undefined' || !wp.media) {
			return;
		}
		var titleText = (typeof slSettingsData !== 'undefined' && slSettingsData.uploadBadgeTitle) ? slSettingsData.uploadBadgeTitle : 'Select Premium Badge';
		var btnText   = (typeof slSettingsData !== 'undefined' && slSettingsData.uploadBadgeBtn) ? slSettingsData.uploadBadgeBtn : 'Use this image';

		var custom_uploader = wp.media({
			title: titleText,
			library: { type: 'image' },
			button: { text: btnText },
			multiple: false
		}).on('select', function() {
			var attachment = custom_uploader.state().get('selection').first().toJSON();
			$('#premium_badge_url').val(attachment.url);
			// Update preview if present
			var $preview = $('.sl-badge-preview img');
			if ($preview.length) {
				$preview.attr('src', attachment.url);
			}
		}).open();
	});

	// 5. Live Playground Sync: Apply unsaved form settings to drawer
	function syncAdminSettingsToDrawer() {
		// A. Country Selector Display Mode
		var mode = $('#store_locator_country_selector_mode').val() || 'adaptive';
		var $radioWrap = $('.store-locator-country-selector');
		var $dropWrap  = $('.store-locator-country-dropdown-wrap');
		var totalCountries = $radioWrap.find('input[type="radio"]').length || 0;

		$('.store-locator-search-container').attr('data-country-mode', mode);
		if (typeof StoreLocatorData !== 'undefined') {
			StoreLocatorData.countrySelectorMode = mode;
		}

		if (mode === 'hidden') {
			$radioWrap.hide();
			$dropWrap.hide();
		} else if (mode === 'radio' || (mode === 'adaptive' && totalCountries <= 2)) {
			$radioWrap.css('display', 'flex');
			$dropWrap.hide();
		} else {
			$radioWrap.hide();
			$dropWrap.show();
		}

		// B. Default Country Selection
		var defCountry = $('#store_locator_default_country').val() || 'auto';
		var targetCode = defCountry;
		if (targetCode === 'auto') {
			try {
				var tz = (Intl.DateTimeFormat().resolvedOptions().timeZone || '').toLowerCase();
				if (tz.includes('australia') || tz.includes('hobart') || tz.includes('lord_howe') || tz.includes('perth') || tz.includes('melbourne') || tz.includes('sydney') || tz.includes('brisbane')) {
					targetCode = 'au';
				} else if (tz.includes('auckland') || tz.includes('chatham')) {
					targetCode = 'nz';
				} else if (tz.includes('london') || tz.includes('belfast')) {
					targetCode = 'gb';
				} else if (tz.includes('new_york') || tz.includes('chicago') || tz.includes('los_angeles')) {
					targetCode = 'us';
				} else {
					targetCode = 'au';
				}
			} catch(e) {
				targetCode = 'au';
			}
		}

		// Clear local storage for admin live preview consistency
		try {
			localStorage.removeItem('sl_active_country');
		} catch(e) {}

		var $targetRadio = $('input[name="store_locator_country"][value="' + targetCode + '"]');
		if ($targetRadio.length) {
			$targetRadio.prop('checked', true);
		}

		var $targetSelect = $('#store-locator-country-select');
		if ($targetSelect.length) {
			$targetSelect.val(targetCode);
		}

		// C. Drawer Width & Position
		var width = parseInt($('#drawer_width').val(), 10) || 420;
		var mobileWidth = parseInt($('#drawer_mobile_width').val(), 10) || 100;
		var pos = $('input[name="store_locator_settings[drawer_position]"]:checked').val() || 'right';
		var opposite = (pos === 'left') ? 'right' : 'left';
		var shadow = (pos === 'left') ? '2px 0 10px rgba(0,0,0,0.15)' : '-2px 0 10px rgba(0,0,0,0.15)';

		var $drawer = $('#store-locator-drawer');
		var wasActive = $drawer.hasClass('active');

		if (!wasActive) {
			$drawer.css('transition', 'none');
		}

		$drawer.css({ 'left': '', 'right': '', 'width': '' });

		var $style = $('#sl-live-preview-styles');
		if (!$style.length) {
			$style = $('<style id="sl-live-preview-styles"></style>').appendTo('head');
		}
		$style.text(
			':root {' +
			'  --sl-drawer-width: ' + width + 'px !important;' +
			'  --sl-drawer-mobile-width: ' + mobileWidth + '% !important;' +
			'}' +
			'.store-locator-drawer {' +
			'  width: ' + width + 'px !important;' +
			'  max-width: 100% !important;' +
			'  box-shadow: ' + shadow + ' !important;' +
			'  ' + pos + ': -' + width + 'px !important;' +
			'  ' + opposite + ': auto !important;' +
			'}' +
			'.store-locator-drawer.active {' +
			'  ' + pos + ': 0 !important;' +
			'  ' + opposite + ': auto !important;' +
			'}' +
			'@media (max-width: 768px) {' +
			'  .store-locator-drawer {' +
			'    width: ' + mobileWidth + '% !important;' +
			'    ' + pos + ': -' + mobileWidth + '% !important;' +
			'    ' + opposite + ': auto !important;' +
			'  }' +
			'}'
		);

		$drawer.removeClass('store-locator-position-left store-locator-position-right')
		       .addClass('store-locator-position-' + pos);

		if (!wasActive && $drawer.length) {
			// Force DOM reflow and restore transition
			$drawer[0].offsetHeight;
			$drawer.css('transition', '');
		}

		// D. Reset results & search field
		$('#store-locator-results').empty();
		$('#store-locator-search-input').val('');
	}
	window.syncAdminSettingsToDrawer = syncAdminSettingsToDrawer;

	// 6. Frontend View Trigger
	$('.sl-frontend-view-trigger').on('click', function(e) {
		e.preventDefault();
		syncAdminSettingsToDrawer();
		var $drawer = $('#store-locator-drawer');
		var $overlay = $('#store-locator-overlay');
		$drawer.addClass('active').attr('aria-hidden', 'false');
		$overlay.addClass('active');
		setTimeout(function() {
			$('#store-locator-search-input').focus();
		}, 100);
	});

	// 7. Clear Cache AJAX Action
	$('.sl-clear-cache-trigger').on('click', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var originalHtml = $btn.html();
		var clearingText = (typeof slSettingsData !== 'undefined' && slSettingsData.clearingText) ? slSettingsData.clearingText : 'Clearing...';
		var clearedText  = (typeof slSettingsData !== 'undefined' && slSettingsData.cacheClearedText) ? slSettingsData.cacheClearedText : 'Cache Cleared!';
		var failedText   = (typeof slSettingsData !== 'undefined' && slSettingsData.failedClearText) ? slSettingsData.failedClearText : 'Failed to clear cache.';
		var serverErrorText = (typeof slSettingsData !== 'undefined' && slSettingsData.serverErrorText) ? slSettingsData.serverErrorText : 'Server error while clearing cache.';
		var ajaxUrl      = (typeof slSettingsData !== 'undefined' && slSettingsData.ajaxUrl) ? slSettingsData.ajaxUrl : (typeof ajaxurl !== 'undefined' ? ajaxurl : '');
		var nonce        = (typeof slSettingsData !== 'undefined' && slSettingsData.clearCacheNonce) ? slSettingsData.clearCacheNonce : '';

		$btn.prop('disabled', true).html('<span class="dashicons dashicons-update" style="font-size: 16px; width: 16px; height: 16px; line-height: 16px; animation: slSpin 1s infinite linear;"></span> ' + clearingText);

		try {
			localStorage.removeItem('sl_selected_store');
		} catch(err) {}

		$.post(ajaxUrl, {
			action: 'store_locator_clear_cache',
			nonce: nonce
		}, function(response) {
			if (response.success) {
				$btn.html('<span class="dashicons dashicons-yes" style="font-size: 16px; width: 16px; height: 16px; line-height: 16px; color: #007017;"></span> ' + clearedText);

				var $notice = $('<div class="notice notice-success is-dismissible" style="margin: 15px 0 0 0;"><p>' + response.data.message + '</p></div>');
				$('.sl-admin-header').after($notice);
				setTimeout(function() {
					$notice.fadeOut(400, function() { $(this).remove(); });
				}, 5000);
			} else {
				alert(response.data || failedText);
			}
		}).fail(function() {
			alert(serverErrorText);
		}).always(function() {
			setTimeout(function() {
				$btn.prop('disabled', false).html(originalHtml);
			}, 2500);
		});
	});

	// 8. Unsaved Changes Warning on Navigation / Leave
	var $settingsForm = $('#sl-settings-form');
	if ($settingsForm.length) {
		var initialSettingsData = $settingsForm.serialize();
		var isSettingsSubmitting = false;

		$settingsForm.on('submit', function() {
			isSettingsSubmitting = true;
		});

		window.addEventListener('beforeunload', function(e) {
			if (isSettingsSubmitting) {
				return;
			}
			if ($settingsForm.serialize() !== initialSettingsData) {
				var warnText = (typeof slSettingsData !== 'undefined' && slSettingsData.unsavedChangesText) ? slSettingsData.unsavedChangesText : 'You have unsaved changes. Are you sure you want to leave this page?';
				e.preventDefault();
				e.returnValue = warnText;
				return e.returnValue;
			}
		});
	}
});
