/**
 * Store Locator Frontend JavaScript
 */
document.addEventListener('DOMContentLoaded', function() {
	if (typeof StoreLocatorData === 'undefined') return;

	let triggerSelector = StoreLocatorData.triggerClass;
	if (triggerSelector && !triggerSelector.startsWith('.') && !triggerSelector.startsWith('#')) {
		triggerSelector = '.' + triggerSelector;
	}
	
	let displaySelector = StoreLocatorData.displaySelector;
	if (displaySelector && !displaySelector.startsWith('.') && !displaySelector.startsWith('#')) {
		displaySelector = '.' + displaySelector;
	}

	const cookieName = StoreLocatorData.cookieName || 'selected_store';

	// Client-side state retrieval (supports page-caching plugins like W3 Total Cache & BunnyCDN)
	let savedStore = null;
	try {
		const raw = localStorage.getItem('sl_selected_store');
		if (raw) savedStore = JSON.parse(raw);
	} catch (e) {}

	let activeStoreId   = (savedStore && savedStore.id) ? String(savedStore.id) : String(StoreLocatorData.selectedStoreId || '');
	let activeStoreName = (savedStore && savedStore.name) ? savedStore.name : StoreLocatorData.selectedStoreName;
	let activeDirections = (savedStore && savedStore.directions) ? savedStore.directions : StoreLocatorData.selectedStoreDirections;

	// Helper to update target display elements
	function updateDisplayElements(storeName, directionsUrl) {
		if (!displaySelector || !storeName) return;
		document.querySelectorAll(displaySelector).forEach(el => {
			if (el.tagName.toLowerCase() === 'a') {
				el.textContent = storeName;
				if (directionsUrl) {
					el.setAttribute('href', directionsUrl);
					el.setAttribute('target', '_blank');
					el.setAttribute('rel', 'noopener noreferrer');
				} else {
					el.removeAttribute('href');
				}
			} else {
				if (directionsUrl) {
					el.innerHTML = '<a href="' + directionsUrl + '" target="_blank" rel="noopener noreferrer" style="color: inherit; text-decoration: inherit;">' + storeName + '</a>';
				} else {
					el.textContent = storeName;
				}
			}
		});
	}

	// Update display element on page load
	if (displaySelector && activeStoreName) {
		updateDisplayElements(activeStoreName, activeDirections);
	}

	const ajaxUrl = StoreLocatorData.ajaxUrl;
	const nonce   = StoreLocatorData.nonce || '';
	
	const triggers = document.querySelectorAll(triggerSelector);
	const drawer = document.getElementById('store-locator-drawer');
	const overlay = document.getElementById('store-locator-overlay');
	const closeBtn = document.querySelector('.store-locator-close');
	
	const searchInput = document.getElementById('store-locator-search-input');
	const useLocationBtn = document.getElementById('store-locator-use-location');
	const browseAllBtn = document.getElementById('store-locator-browse-all');
	const resultsContainer = document.getElementById('store-locator-results');

	let searchTimeout = null;
	let lastActiveElement = null;

	// Focus Trap Helper
	function trapFocus(e) {
		if (e.key !== 'Tab' || !drawer.classList.contains('active')) return;

		const focusableElements = drawer.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
		if (focusableElements.length === 0) return;

		const firstElement = focusableElements[0];
		const lastElement = focusableElements[focusableElements.length - 1];

		if (e.shiftKey) {
			if (document.activeElement === firstElement) {
				e.preventDefault();
				lastElement.focus();
			}
		} else {
			if (document.activeElement === lastElement) {
				e.preventDefault();
				firstElement.focus();
			}
		}
	}

	// Drawer Toggle Logic
	function openDrawer(e) {
		if (e) {
			e.preventDefault();
			lastActiveElement = e.currentTarget || document.activeElement;
		}
		if (drawer) drawer.classList.add('active');
		if (overlay) overlay.classList.add('active');
		if (drawer) drawer.setAttribute('aria-hidden', 'false');
		document.addEventListener('keydown', trapFocus);
		setTimeout(() => {
			if (searchInput) searchInput.focus();
		}, 100);
	}

	function closeDrawer() {
		if (drawer) drawer.classList.remove('active');
		if (overlay) overlay.classList.remove('active');
		if (drawer) drawer.setAttribute('aria-hidden', 'true');
		document.removeEventListener('keydown', trapFocus);
		if (lastActiveElement && typeof lastActiveElement.focus === 'function') {
			lastActiveElement.focus();
		}
	}

	triggers.forEach(trigger => {
		trigger.addEventListener('click', openDrawer);
	});

	if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
	if (overlay) overlay.addEventListener('click', closeDrawer);

	document.addEventListener('keydown', function(e) {
		if (e.key === 'Escape' && drawer && drawer.classList.contains('active')) {
			closeDrawer();
		}
	});

	// AJAX Functions
	function showLoading() {
		if (resultsContainer) {
			resultsContainer.innerHTML = '<div class="store-locator-loading"><div class="store-locator-spinner"></div><p>Searching for stores...</p></div>';
		}
	}

	function syncSelectedButtonState() {
		if (!activeStoreId) return;
		document.querySelectorAll('.store-locator-btn-select').forEach(button => {
			if (button.getAttribute('data-store-id') === activeStoreId) {
				button.classList.add('selected');
				button.textContent = 'Selected Store';
				button.setAttribute('disabled', 'disabled');
			}
		});
	}

	function renderResults(response) {
		if (!resultsContainer) return;
		if (response.success) {
			resultsContainer.innerHTML = response.data.html;
			bindSelectButtons();
			bindPaginationButtons();
			syncSelectedButtonState();
		} else {
			resultsContainer.innerHTML = '<div class="store-locator-empty"><p>' + (response.data || 'An error occurred. Please try again.') + '</p></div>';
		}
	}

	// Universal Country Selector Getter
	function getActiveCountry() {
		const searchContainer = document.querySelector('.store-locator-search-container');
		const mode = searchContainer ? searchContainer.getAttribute('data-country-mode') : (typeof StoreLocatorData !== 'undefined' ? StoreLocatorData.countrySelectorMode : '');
		if (mode === 'hidden') return '';

		const radioWrap = document.querySelector('.store-locator-country-selector');
		const dropWrap  = document.querySelector('.store-locator-country-dropdown-wrap');
		const radioVisible = radioWrap && window.getComputedStyle(radioWrap).display !== 'none';
		const dropVisible  = dropWrap && window.getComputedStyle(dropWrap).display !== 'none';

		// If neither radio nor dropdown is visible, treat as hidden / global search
		if (!radioVisible && !dropVisible && (radioWrap || dropWrap)) return '';

		if (dropVisible) {
			const select = document.getElementById('store-locator-country-select');
			if (select && select.value) return select.value;
		}
		if (radioVisible) {
			const radio = document.querySelector('input[name="store_locator_country"]:checked');
			if (radio && radio.value) return radio.value;
		}

		return '';
	}

	// Helper to select country in either dropdown or radio buttons
	function setCountryInUI(countryCode) {
		if (!countryCode) return;
		const select = document.getElementById('store-locator-country-select');
		if (select) {
			const opt = select.querySelector('option[value="' + countryCode + '"]');
			if (opt) select.value = countryCode;
		}

		const radio = document.querySelector('input[name="store_locator_country"][value="' + countryCode + '"]');
		if (radio) radio.checked = true;
	}

	// Auto-detect visitor country based on timezone and browser locale
	function detectVisitorCountry() {
		try {
			const tz = (Intl.DateTimeFormat().resolvedOptions().timeZone || '').toLowerCase();
			if (tz.includes('australia') || tz.includes('hobart') || tz.includes('lord_howe') || tz.includes('perth') || tz.includes('melbourne') || tz.includes('sydney') || tz.includes('brisbane')) return 'au';
			if (tz.includes('auckland') || tz.includes('chatham')) return 'nz';
			if (tz.includes('london') || tz.includes('belfast')) return 'gb';
			if (tz.includes('new_york') || tz.includes('chicago') || tz.includes('denver') || tz.includes('los_angeles') || tz.includes('phoenix') || tz.includes('detroit') || tz.includes('indiana')) return 'us';
			if (tz.includes('toronto') || tz.includes('vancouver') || tz.includes('edmonton') || tz.includes('winnipeg') || tz.includes('halifax')) return 'ca';
		} catch (e) {}

		try {
			const langs = navigator.languages || [navigator.language || ''];
			for (let i = 0; i < langs.length; i++) {
				const parts = langs[i].split('-');
				if (parts.length > 1) {
					return parts[1].toLowerCase();
				}
			}
		} catch (e) {}

		return '';
	}

	// Initialize Default & Detected Country
	try {
		const searchContainer = document.querySelector('.store-locator-search-container');
		const currentMode = searchContainer ? searchContainer.getAttribute('data-country-mode') : (typeof StoreLocatorData !== 'undefined' ? StoreLocatorData.countrySelectorMode : '');

		if (currentMode !== 'hidden') {
			const defaultCountrySetting = (searchContainer && searchContainer.getAttribute('data-default-country'))
				? searchContainer.getAttribute('data-default-country')
				: ((typeof StoreLocatorData !== 'undefined' && StoreLocatorData.defaultCountry) ? StoreLocatorData.defaultCountry : 'auto');

			const savedCountry = localStorage.getItem('sl_active_country');

			if (savedCountry) {
				setCountryInUI(savedCountry);
			} else if (defaultCountrySetting === 'auto') {
				const detected = detectVisitorCountry();
				if (detected) {
					setCountryInUI(detected);
				}
			} else if (defaultCountrySetting) {
				setCountryInUI(defaultCountrySetting);
			}
		}
	} catch (e) {}

	// Country Change Listener
	function onCountryChanged(newCountry) {
		try {
			localStorage.setItem('sl_active_country', newCountry);
		} catch (e) {}

		// Clear pending debounce search timer
		clearTimeout(searchTimeout);

		// Do not show results automatically on country change.
		// Clear previous results and input so user can search or use location.
		if (resultsContainer) {
			resultsContainer.innerHTML = '';
		}
		if (searchInput) {
			searchInput.value = '';
			searchInput.focus();
		}
	}

	const countrySelect = document.getElementById('store-locator-country-select');
	if (countrySelect) {
		countrySelect.addEventListener('change', function() {
			onCountryChanged(this.value);
		});
	}

	document.querySelectorAll('input[name="store_locator_country"]').forEach(radio => {
		radio.addEventListener('change', function() {
			if (this.checked) {
				onCountryChanged(this.value);
			}
		});
	});

	function executeSearch(query) {
		if (!query || query.length < 2) {
			if (resultsContainer) resultsContainer.innerHTML = '';
			return;
		}

		showLoading();
		const formData = new FormData();
		formData.append('action', 'store_locator_search');
		formData.append('query', query);
		const country = getActiveCountry();
		if (country) formData.append('country', country);
		if (nonce) formData.append('nonce', nonce);

		fetch(ajaxUrl, {
			method: 'POST',
			body: formData
		})
		.then(res => res.json())
		.then(renderResults)
		.catch(() => {
			if (resultsContainer) {
				resultsContainer.innerHTML = '<div class="store-locator-empty"><p>Network error. Please try again.</p></div>';
			}
		});
	}

	function browseStores(page = 1) {
		showLoading();
		
		const formData = new FormData();
		formData.append('action', 'store_locator_browse');
		formData.append('page', page);
		const country = getActiveCountry();
		if (country) formData.append('country', country);
		if (nonce) formData.append('nonce', nonce);

		fetch(ajaxUrl, {
			method: 'POST',
			body: formData
		})
		.then(res => res.json())
		.then(response => {
			renderResults(response);
			if (page > 1 && resultsContainer) {
				resultsContainer.scrollTo({ top: 0, behavior: 'smooth' });
			}
		})
		.catch(() => {
			if (resultsContainer) {
				resultsContainer.innerHTML = '<div class="store-locator-empty"><p>Network error. Please try again.</p></div>';
			}
		});
	}

	// Search input with debounce and Enter-key instant trigger
	if (searchInput) {
		searchInput.addEventListener('input', function(e) {
			const query = e.target.value.trim();
			clearTimeout(searchTimeout);
			if (query.length < 2) {
				if (query.length === 0 && resultsContainer) resultsContainer.innerHTML = '';
				return;
			}
			searchTimeout = setTimeout(() => {
				executeSearch(query);
			}, 600);
		});

		searchInput.addEventListener('keydown', function(e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				clearTimeout(searchTimeout);
				executeSearch(this.value.trim());
			}
		});
	}

	// Browse All
	if (browseAllBtn) {
		browseAllBtn.addEventListener('click', function(e) {
			e.preventDefault();
			browseStores(1);
		});
	}

	// Use My Location
	if (useLocationBtn) {
		useLocationBtn.addEventListener('click', function(e) {
			e.preventDefault();
			
			if (!navigator.geolocation) {
				alert('Geolocation is not supported by your browser');
				return;
			}

			showLoading();

			navigator.geolocation.getCurrentPosition(
				function(position) {
					const formData = new FormData();
					formData.append('action', 'store_locator_nearest');
					formData.append('lat', position.coords.latitude);
					formData.append('lng', position.coords.longitude);
					const country = getActiveCountry();
					if (country) formData.append('country', country);
					if (nonce) formData.append('nonce', nonce);

					fetch(ajaxUrl, {
						method: 'POST',
						body: formData
					})
					.then(res => res.json())
					.then(renderResults)
					.catch(() => {
						if (resultsContainer) {
							resultsContainer.innerHTML = '<div class="store-locator-empty"><p>Network error. Please try again.</p></div>';
						}
					});
				},
				function() {
					if (resultsContainer) {
						resultsContainer.innerHTML = '<div class="store-locator-empty"><p>Unable to retrieve your location.</p></div>';
					}
				}
			);
		});
	}

	// Bind Select Store buttons
	function bindSelectButtons() {
		const selectBtns = document.querySelectorAll('.store-locator-btn-select');
		selectBtns.forEach(btn => {
			btn.addEventListener('click', function(e) {
				e.preventDefault();
				const storeId = this.getAttribute('data-store-id');
				
				const formData = new FormData();
				formData.append('action', 'store_locator_select');
				formData.append('store_id', storeId);
				if (nonce) formData.append('nonce', nonce);

				fetch(ajaxUrl, {
					method: 'POST',
					body: formData
				})
				.then(res => res.json())
				.then(response => {
					if (response.success) {
						const storeName     = response.data.store_name || '';
						const directionsUrl = response.data.directions_url || '';
						activeStoreId       = String(storeId);
						activeStoreName     = storeName;
						activeDirections    = directionsUrl;

						// Set cookie with SameSite=Lax
						document.cookie = cookieName + '=' + storeId + '; max-age=31536000; path=/; SameSite=Lax';

						// Save to localStorage for full page cache compatibility
						try {
							localStorage.setItem('sl_selected_store', JSON.stringify({
								id: storeId,
								name: storeName,
								directions: directionsUrl
							}));
						} catch (e) {}

						updateDisplayElements(storeName, directionsUrl);

						// Update visual state of all select buttons
						document.querySelectorAll('.store-locator-btn-select').forEach(button => {
							const buttonStoreId = button.getAttribute('data-store-id');
							if (buttonStoreId === storeId) {
								button.classList.add('selected');
								button.textContent = 'Selected Store';
								button.setAttribute('disabled', 'disabled');
							} else {
								button.classList.remove('selected');
								button.textContent = 'Choose Store';
								button.removeAttribute('disabled');
							}
						});

						closeDrawer();
						const event = new CustomEvent('storeLocatorStoreSelected', { detail: { storeId: storeId, storeName: storeName } });
						document.dispatchEvent(event);
					}
				});
			});
		});
	}

	// Bind Pagination buttons
	function bindPaginationButtons() {
		const pageBtns = document.querySelectorAll('.store-locator-pagination a');
		pageBtns.forEach(btn => {
			btn.addEventListener('click', function(e) {
				e.preventDefault();
				const targetPage = this.getAttribute('data-page');
				browseStores(targetPage);
			});
		});
	}
});
