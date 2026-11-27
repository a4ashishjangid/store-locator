/**
 * Store Locator - Full-Page Controller
 * Dual-Engine Map (Leaflet.js Default + Google Maps API)
 */
document.addEventListener('DOMContentLoaded', function() {
	if (typeof StoreLocatorPageData === 'undefined') return;

	const container = document.getElementById('sl-fullpage-locator');
	if (!container) return;

	const config = StoreLocatorPageData;
	const ajaxUrl = config.ajaxUrl;
	const nonce = config.nonce;
	const i18n = config.i18n || {};

	// DOM Elements
	const resultsEl     = document.getElementById('sl-fullpage-results');
	const searchInput   = document.getElementById('sl-fullpage-search-input');
	const locationBtn   = document.getElementById('sl-fullpage-use-location');
	const countrySelect = document.getElementById('sl-fullpage-country-select');
	const loadMoreWrap  = document.getElementById('sl-load-more-wrap');
	const loadMoreBtn   = document.getElementById('sl-fullpage-load-more');
	const counterTextEl = document.getElementById('sl-counter-text');
	const modalOverlay  = document.getElementById('sl-store-modal-overlay');
	const modalContent  = document.getElementById('sl-modal-content');
	const modalCloseBtn = document.getElementById('sl-modal-close');
	const mobileTabs    = document.querySelectorAll('.sl-mobile-tab');
	const sidebarEl     = document.getElementById('sl-fullpage-sidebar');
	const mapWrapEl     = document.getElementById('sl-fullpage-map-wrap');

	// State
	let currentPage = 1;
	let totalPages = 1;
	let totalPosts = 0;
	let currentStores = [];
	let searchTimeout = null;
	let isSearching = false;
	let activeStoreId = '';

	// Retrieve active store from localStorage/cookies
	try {
		const raw = localStorage.getItem('sl_selected_store');
		if (raw) {
			const parsed = JSON.parse(raw);
			if (parsed && parsed.id) activeStoreId = String(parsed.id);
		}
	} catch (e) {}

	// Custom Marker Pin SVG (Clean Red & White Pin matching screenshot)
	const redPinSvg = `
		<svg xmlns="http://www.w3.org/2000/svg" width="28" height="38" viewBox="0 0 28 38">
			<filter id="sl-shadow" x="-20%" y="-10%" width="140%" height="130%">
				<feDropShadow dx="0" dy="2" stdDeviation="2" flood-color="#000" flood-opacity="0.35"/>
			</filter>
			<path d="M14 0C6.268 0 0 6.268 0 14c0 10.5 14 24 14 24s14-13.5 14-24c0-7.732-6.268-14-14-14z" fill="#d32f2f" filter="url(#sl-shadow)"/>
			<circle cx="14" cy="14" r="5.5" fill="#ffffff"/>
		</svg>`;

	// -------------------------------------------------------------
	// MAP ADAPTERS (Leaflet & Google Maps)
	// -------------------------------------------------------------

	class LeafletMapAdapter {
		constructor(containerId) {
			this.containerId = containerId;
			this.map = null;
			this.markers = {};
			this.init();
		}

		init() {
			const mapEl = document.getElementById(this.containerId);
			if (!mapEl || typeof L === 'undefined') return;

			// Australia / NZ general default center
			this.map = L.map(this.containerId, {
				zoomControl: false,
				attributionControl: false
			}).setView([-25.2744, 133.7751], config.initialZoom || 4);

			// Add Zoom Control to Top Right
			L.control.zoom({ position: 'topright' }).addTo(this.map);

			// Standard OpenStreetMap Tile Layer
			L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: 19,
				attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
			}).addTo(this.map);

			// Update visible count on move
			this.map.on('moveend', () => {
				updateVisibleCounter();
			});
		}

		setMarkers(stores, append = false) {
			if (!this.map || typeof L === 'undefined') return;

			if (!append) {
				Object.values(this.markers).forEach(m => this.map.removeLayer(m));
				this.markers = {};
			}

			const bounds = [];

			stores.forEach(store => {
				const lat = parseFloat(store.lat);
				const lng = parseFloat(store.lng);
				if (isNaN(lat) || isNaN(lng)) return;

				if (this.markers[store.id]) return; // already placed

				const icon = L.divIcon({
					className: 'sl-leaflet-marker',
					html: redPinSvg,
					iconSize: [28, 38],
					iconAnchor: [14, 38],
					popupAnchor: [0, -36]
				});

				const marker = L.marker([lat, lng], { icon: icon }).addTo(this.map);

				const popupContent = `
					<div class="sl-map-popup">
						<h4 class="sl-popup-title">${escapeHtml(store.title)}</h4>
						<p class="sl-popup-address">${escapeHtml(store.full_address || '')}</p>
						${store.phone ? `<p class="sl-popup-phone">${escapeHtml(store.phone)}</p>` : ''}
						${store.directions_url ? `<a href="${store.directions_url}" target="_blank" rel="noopener noreferrer" class="sl-popup-link">${i18n.getDirections || 'Get Directions'} &rarr;</a>` : ''}
					</div>`;

				marker.bindPopup(popupContent, { maxWidth: 280, className: 'sl-custom-popup' });

				marker.on('click', () => {
					highlightCard(store.id);
				});

				this.markers[store.id] = marker;
				bounds.push([lat, lng]);
			});

			if (!append && bounds.length > 0) {
				this.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 13 });
			}
		}

		panTo(lat, lng, zoom = 14) {
			if (!this.map) return;
			this.map.setView([lat, lng], zoom, { animate: true });
		}

		openPopup(storeId) {
			const marker = this.markers[storeId];
			if (marker) {
				marker.openPopup();
			}
		}

		getVisibleCount() {
			if (!this.map) return 0;
			const mapBounds = this.map.getBounds();
			let visible = 0;
			Object.values(this.markers).forEach(marker => {
				if (mapBounds.contains(marker.getLatLng())) {
					visible++;
				}
			});
			return visible;
		}

		invalidateSize() {
			if (this.map) {
				setTimeout(() => this.map.invalidateSize(), 200);
			}
		}
	}

	class GoogleMapAdapter {
		constructor(containerId) {
			this.containerId = containerId;
			this.map = null;
			this.markers = {};
			this.infoWindow = null;
			this.init();
		}

		init() {
			const mapEl = document.getElementById(this.containerId);
			if (!mapEl || typeof google === 'undefined' || !google.maps) return;

			this.infoWindow = new google.maps.InfoWindow();

			const grayscaleStyle = [
				{ "featureType": "administrative", "elementType": "labels.text.fill", "stylers": [{ "color": "#444444" }] },
				{ "featureType": "landscape", "elementType": "all", "stylers": [{ "color": "#f2f2f2" }] },
				{ "featureType": "poi", "elementType": "all", "stylers": [{ "visibility": "off" }] },
				{ "featureType": "road", "elementType": "all", "stylers": [{ "saturation": -100 }, { "lightness": 45 }] },
				{ "featureType": "water", "elementType": "all", "stylers": [{ "color": "#e0e6ed" }, { "visibility": "on" }] }
			];

			this.map = new google.maps.Map(mapEl, {
				center: { lat: -25.2744, lng: 133.7751 },
				zoom: config.initialZoom || 4,
				styles: grayscaleStyle,
				mapTypeControl: false,
				streetViewControl: false,
				fullscreenControl: false,
				zoomControl: true,
				zoomControlOptions: { position: google.maps.ControlPosition.TOP_RIGHT }
			});

			this.map.addListener('idle', () => {
				updateVisibleCounter();
			});
		}

		setMarkers(stores, append = false) {
			if (!this.map || typeof google === 'undefined' || !google.maps) return;

			if (!append) {
				Object.values(this.markers).forEach(m => m.setMap(null));
				this.markers = {};
			}

			const bounds = new google.maps.LatLngBounds();
			let count = 0;

			const iconUrl = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(redPinSvg);

			stores.forEach(store => {
				const lat = parseFloat(store.lat);
				const lng = parseFloat(store.lng);
				if (isNaN(lat) || isNaN(lng)) return;

				if (this.markers[store.id]) return;

				const position = { lat: lat, lng: lng };
				const marker = new google.maps.Marker({
					position: position,
					map: this.map,
					title: store.title,
					icon: {
						url: iconUrl,
						scaledSize: new google.maps.Size(28, 38),
						anchor: new google.maps.Point(14, 38)
					}
				});

				const popupContent = `
					<div class="sl-map-popup">
						<h4 class="sl-popup-title">${escapeHtml(store.title)}</h4>
						<p class="sl-popup-address">${escapeHtml(store.full_address || '')}</p>
						${store.phone ? `<p class="sl-popup-phone">${escapeHtml(store.phone)}</p>` : ''}
						${store.directions_url ? `<a href="${store.directions_url}" target="_blank" rel="noopener noreferrer" class="sl-popup-link">${i18n.getDirections || 'Get Directions'} &rarr;</a>` : ''}
					</div>`;

				marker.addListener('click', () => {
					this.infoWindow.setContent(popupContent);
					this.infoWindow.open(this.map, marker);
					highlightCard(store.id);
				});

				this.markers[store.id] = marker;
				bounds.extend(position);
				count++;
			});

			if (!append && count > 0) {
				this.map.fitBounds(bounds);
			}
		}

		panTo(lat, lng, zoom = 14) {
			if (!this.map) return;
			this.map.setZoom(zoom);
			this.map.panTo({ lat: lat, lng: lng });
		}

		openPopup(storeId) {
			const marker = this.markers[storeId];
			if (marker && this.infoWindow) {
				const store = currentStores.find(s => String(s.id) === String(storeId));
				if (store) {
					const popupContent = `
						<div class="sl-map-popup">
							<h4 class="sl-popup-title">${escapeHtml(store.title)}</h4>
							<p class="sl-popup-address">${escapeHtml(store.full_address || '')}</p>
							${store.phone ? `<p class="sl-popup-phone">${escapeHtml(store.phone)}</p>` : ''}
							${store.directions_url ? `<a href="${store.directions_url}" target="_blank" rel="noopener noreferrer" class="sl-popup-link">${i18n.getDirections || 'Get Directions'} &rarr;</a>` : ''}
						</div>`;
					this.infoWindow.setContent(popupContent);
					this.infoWindow.open(this.map, marker);
				}
			}
		}

		getVisibleCount() {
			if (!this.map) return 0;
			const bounds = this.map.getBounds();
			if (!bounds) return 0;
			let visible = 0;
			Object.values(this.markers).forEach(marker => {
				if (bounds.contains(marker.getPosition())) {
					visible++;
				}
			});
			return visible;
		}

		invalidateSize() {
			if (this.map && typeof google !== 'undefined' && google.maps) {
				google.maps.event.trigger(this.map, 'resize');
			}
		}
	}

	// Initialize the chosen map engine
	let mapAdapter = null;
	if (config.mapEngine === 'google') {
		mapAdapter = new GoogleMapAdapter('sl-fullpage-map');
	} else {
		mapAdapter = new LeafletMapAdapter('sl-fullpage-map');
	}

	// -------------------------------------------------------------
	// CORE DATA FETCHING (Browse, Search, Geolocation)
	// -------------------------------------------------------------

	function getActiveCountry() {
		if (countrySelect && countrySelect.value) {
			return countrySelect.value;
		}
		return config.defaultCountry || '';
	}

	function updateVisibleCounter() {
		if (!counterTextEl || !mapAdapter) return;
		const visible = mapAdapter.getVisibleCount();
		const total = totalPosts > 0 ? totalPosts : currentStores.length;
		
		if (total > 0 && visible > 0) {
			counterTextEl.textContent = (i18n.showingInView || 'Showing %1$d of %2$d locations in view')
				.replace('%1$d', Math.min(visible, total))
				.replace('%2$d', total);
		} else if (total > 0) {
			counterTextEl.textContent = (i18n.showingLocations || 'Showing %1$d locations in view')
				.replace('%1$d', total);
		} else {
			counterTextEl.textContent = i18n.noStoresFound || 'No stores found';
		}
	}

	function fetchStores(page = 1, append = false) {
		if (!append) {
			resultsEl.innerHTML = `
				<div class="sl-fullpage-loading">
					<div class="sl-fullpage-spinner"></div>
					<p>${i18n.loading || 'Loading stores...'}</p>
				</div>`;
		} else if (loadMoreBtn) {
			loadMoreBtn.classList.add('loading');
			loadMoreBtn.textContent = i18n.loading || 'Loading...';
		}

		const formData = new FormData();
		formData.append('action', 'store_locator_browse');
		formData.append('page', page);
		formData.append('layout', 'fullpage');
		const country = getActiveCountry();
		if (country && country !== 'all') formData.append('country', country);
		if (nonce) formData.append('nonce', nonce);

		fetch(ajaxUrl, { method: 'POST', body: formData })
			.then(res => res.json())
			.then(response => {
				if (loadMoreBtn) {
					loadMoreBtn.classList.remove('loading');
					loadMoreBtn.textContent = 'Show More';
				}

				if (response.success) {
					currentPage = response.data.current_page || page;
					totalPages  = response.data.total_pages || 1;
					totalPosts  = response.data.total_posts || 0;

					if (append) {
						resultsEl.insertAdjacentHTML('beforeend', response.data.html);
						currentStores = currentStores.concat(response.data.stores || []);
					} else {
						resultsEl.innerHTML = response.data.html;
						currentStores = response.data.stores || [];
					}

					mapAdapter.setMarkers(response.data.stores || [], append);

					bindCardEvents();
					syncSelectedButtons();

					if (loadMoreWrap) {
						loadMoreWrap.style.display = (currentPage < totalPages) ? 'block' : 'none';
					}

					updateVisibleCounter();
				} else {
					if (!append) {
						resultsEl.innerHTML = `<div class="sl-empty-msg"><p>${response.data || i18n.noStoresFound || 'No stores found'}</p></div>`;
					}
				}
			})
			.catch(() => {
				if (!append) {
					resultsEl.innerHTML = `<div class="sl-empty-msg"><p>${i18n.networkError || 'Network error'}</p></div>`;
				}
			});
	}

	function searchStores(query) {
		if (!query || query.length < 2) {
			currentPage = 1;
			fetchStores(1, false);
			return;
		}

		resultsEl.innerHTML = `
			<div class="sl-fullpage-loading">
				<div class="sl-fullpage-spinner"></div>
				<p>${i18n.searching || 'Searching for stores...'}</p>
			</div>`;

		const formData = new FormData();
		formData.append('action', 'store_locator_search');
		formData.append('query', query);
		formData.append('layout', 'fullpage');
		const country = getActiveCountry();
		if (country && country !== 'all') formData.append('country', country);
		if (nonce) formData.append('nonce', nonce);

		fetch(ajaxUrl, { method: 'POST', body: formData })
			.then(res => res.json())
			.then(response => {
				if (response.success) {
					resultsEl.innerHTML = response.data.html;
					currentStores = response.data.stores || [];
					totalPosts = currentStores.length;
					totalPages = 1;

					mapAdapter.setMarkers(currentStores, false);

					if (response.data.coordinates && response.data.coordinates.lat) {
						mapAdapter.panTo(parseFloat(response.data.coordinates.lat), parseFloat(response.data.coordinates.lng), 11);
					}

					bindCardEvents();
					syncSelectedButtons();

					if (loadMoreWrap) loadMoreWrap.style.display = 'none';
					updateVisibleCounter();
				}
			});
	}

	function findNearbyStores(lat, lng) {
		resultsEl.innerHTML = `
			<div class="sl-fullpage-loading">
				<div class="sl-fullpage-spinner"></div>
				<p>${i18n.searching || 'Finding nearby stores...'}</p>
			</div>`;

		const formData = new FormData();
		formData.append('action', 'store_locator_nearest');
		formData.append('lat', lat);
		formData.append('lng', lng);
		formData.append('layout', 'fullpage');
		const country = getActiveCountry();
		if (country && country !== 'all') formData.append('country', country);
		if (nonce) formData.append('nonce', nonce);

		fetch(ajaxUrl, { method: 'POST', body: formData })
			.then(res => res.json())
			.then(response => {
				if (response.success) {
					resultsEl.innerHTML = response.data.html;
					currentStores = response.data.stores || [];
					totalPosts = currentStores.length;

					mapAdapter.setMarkers(currentStores, false);
					mapAdapter.panTo(lat, lng, 11);

					bindCardEvents();
					syncSelectedButtons();

					if (loadMoreWrap) loadMoreWrap.style.display = 'none';
					updateVisibleCounter();
				}
			});
	}

	// -------------------------------------------------------------
	// CARD INTERACTIONS (Map pan, Accordion, Select, Info Modal)
	// -------------------------------------------------------------

	function highlightCard(storeId) {
		document.querySelectorAll('.sl-fp-card').forEach(c => c.classList.remove('is-active'));
		const targetCard = document.querySelector(`.sl-fp-card[data-store-id="${storeId}"]`);
		if (targetCard) {
			targetCard.classList.add('is-active');
			targetCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		}
	}

	function syncSelectedButtons() {
		if (!activeStoreId) return;
		document.querySelectorAll('.sl-fp-btn-select').forEach(btn => {
			if (btn.getAttribute('data-store-id') === activeStoreId) {
				btn.classList.add('selected');
				btn.textContent = i18n.selectedStore || 'Selected Store';
				btn.setAttribute('disabled', 'disabled');
			} else {
				btn.classList.remove('selected');
				btn.textContent = i18n.chooseStore || 'Choose Store';
				btn.removeAttribute('disabled');
			}
		});
	}

	function bindCardEvents() {
		// Card Click -> Center Marker
		document.querySelectorAll('.sl-fp-card').forEach(card => {
			card.addEventListener('click', function(e) {
				// Avoid triggering map pan if user clicked an inner button or link
				if (e.target.closest('button') || e.target.closest('a')) return;

				const storeId = this.getAttribute('data-store-id');
				const lat = parseFloat(this.getAttribute('data-lat'));
				const lng = parseFloat(this.getAttribute('data-lng'));

				if (!isNaN(lat) && !isNaN(lng)) {
					mapAdapter.panTo(lat, lng, 14);
					mapAdapter.openPopup(storeId);
				}

				document.querySelectorAll('.sl-fp-card').forEach(c => c.classList.remove('is-active'));
				this.classList.add('is-active');
			});
		});

		// Hours Accordion Toggle
		document.querySelectorAll('.sl-fp-hours-toggle').forEach(btn => {
			btn.addEventListener('click', function(e) {
				e.stopPropagation();
				const wrap = this.closest('.sl-fp-hours-wrap');
				const dropdown = wrap.querySelector('.sl-fp-hours-dropdown');
				const isExpanded = this.getAttribute('aria-expanded') === 'true';

				if (isExpanded) {
					dropdown.style.display = 'none';
					this.setAttribute('aria-expanded', 'false');
					this.classList.remove('open');
				} else {
					dropdown.style.display = 'block';
					this.setAttribute('aria-expanded', 'true');
					this.classList.add('open');
				}
			});
		});

		// "Choose Store" Selection Button
		document.querySelectorAll('.sl-fp-btn-select').forEach(btn => {
			btn.addEventListener('click', function(e) {
				e.stopPropagation();
				const storeId = this.getAttribute('data-store-id');
				if (!storeId) return;

				const formData = new FormData();
				formData.append('action', 'store_locator_select');
				formData.append('store_id', storeId);
				if (nonce) formData.append('nonce', nonce);

				fetch(ajaxUrl, { method: 'POST', body: formData })
					.then(res => res.json())
					.then(response => {
						if (response.success) {
							activeStoreId = String(storeId);
							const storeName = response.data.store_name || '';
							const directionsUrl = response.data.directions_url || '';

							document.cookie = (config.cookieName || 'selected_store') + '=' + storeId + '; max-age=31536000; path=/; SameSite=Lax';

							try {
								localStorage.setItem('sl_selected_store', JSON.stringify({
									id: storeId,
									name: storeName,
									directions: directionsUrl
								}));
							} catch (err) {}

							syncSelectedButtons();

							// Update display selector if configured on page
							if (config.displaySelector) {
								document.querySelectorAll(config.displaySelector).forEach(el => {
									el.textContent = storeName;
								});
							}

							document.dispatchEvent(new CustomEvent('storeLocatorStoreSelected', {
								detail: { storeId: storeId, storeName: storeName }
							}));
						}
					});
			});
		});

		// "Store Info" Modal Button
		document.querySelectorAll('.sl-fp-btn-info').forEach(btn => {
			btn.addEventListener('click', function(e) {
				e.stopPropagation();
				const storeId = this.getAttribute('data-store-id');
				const store = currentStores.find(s => String(s.id) === String(storeId));
				if (!store || !modalContent || !modalOverlay) return;

				let hoursHtml = '';
				if (store.hours && typeof store.hours === 'object') {
					hoursHtml = `<table class="sl-modal-hours-table"><tbody>`;
					Object.values(store.hours).forEach(day => {
						hoursHtml += `<tr><td><strong>${escapeHtml(day.label)}</strong></td><td>${escapeHtml(day.formatted)}</td></tr>`;
					});
					hoursHtml += `</tbody></table>`;
				}

				modalContent.innerHTML = `
					<div class="sl-modal-header">
						<h2>${escapeHtml(store.title)}</h2>
					</div>
					<div class="sl-modal-body">
						${store.image ? `<div class="sl-modal-img"><img src="${escapeHtml(store.image)}" alt="${escapeHtml(store.title)}"/></div>` : ''}
						<div class="sl-modal-meta">
							<p><strong>Address:</strong> ${escapeHtml(store.full_address || '')}</p>
							${store.phone ? `<p><strong>Phone:</strong> <a href="tel:${escapeHtml(store.phone)}">${escapeHtml(store.phone)}</a></p>` : ''}
							${store.email ? `<p><strong>Email:</strong> <a href="mailto:${escapeHtml(store.email)}">${escapeHtml(store.email)}</a></p>` : ''}
						</div>
						<div class="sl-modal-hours-section">
							<h4>Operating Hours</h4>
							${hoursHtml}
						</div>
						<div class="sl-modal-actions">
							${store.directions_url ? `<a href="${store.directions_url}" target="_blank" rel="noopener noreferrer" class="sl-modal-btn-dir">${i18n.getDirections || 'Get Directions'}</a>` : ''}
							${store.website ? `<a href="${store.website}" target="_blank" rel="noopener noreferrer" class="sl-modal-btn-web">${i18n.visitWebsite || 'Visit Website'}</a>` : ''}
						</div>
					</div>
				`;

				modalOverlay.style.display = 'flex';
				modalOverlay.setAttribute('aria-hidden', 'false');
			});
		});
	}

	// -------------------------------------------------------------
	// EVENT LISTENERS (Search input, Load More, Geolocation, Mobile tabs)
	// -------------------------------------------------------------

	if (searchInput) {
		searchInput.addEventListener('input', function(e) {
			const query = e.target.value.trim();
			clearTimeout(searchTimeout);
			searchTimeout = setTimeout(() => {
				searchStores(query);
			}, 500);
		});

		searchInput.addEventListener('keydown', function(e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				clearTimeout(searchTimeout);
				searchStores(this.value.trim());
			}
		});
	}

	if (loadMoreBtn) {
		loadMoreBtn.addEventListener('click', function(e) {
			e.preventDefault();
			if (currentPage < totalPages) {
				fetchStores(currentPage + 1, true);
			}
		});
	}

	if (locationBtn) {
		locationBtn.addEventListener('click', function(e) {
			e.preventDefault();
			if (!navigator.geolocation) {
				alert(i18n.geoUnsupported || 'Geolocation is not supported by your browser.');
				return;
			}
			navigator.geolocation.getCurrentPosition(
				function(position) {
					findNearbyStores(position.coords.latitude, position.coords.longitude);
				},
				function() {
					alert(i18n.geoFailed || 'Unable to retrieve your location.');
				}
			);
		});
	}

	if (countrySelect) {
		countrySelect.addEventListener('change', function() {
			currentPage = 1;
			if (searchInput) searchInput.value = '';
			fetchStores(1, false);
		});
	}

	// Modal Close Events
	if (modalCloseBtn) {
		modalCloseBtn.addEventListener('click', () => {
			if (modalOverlay) {
				modalOverlay.style.display = 'none';
				modalOverlay.setAttribute('aria-hidden', 'true');
			}
		});
	}
	if (modalOverlay) {
		modalOverlay.addEventListener('click', (e) => {
			if (e.target === modalOverlay) {
				modalOverlay.style.display = 'none';
				modalOverlay.setAttribute('aria-hidden', 'true');
			}
		});
	}
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && modalOverlay && modalOverlay.style.display !== 'none') {
			modalOverlay.style.display = 'none';
			modalOverlay.setAttribute('aria-hidden', 'true');
		}
	});

	// Mobile View Switching (List vs Map)
	mobileTabs.forEach(tab => {
		tab.addEventListener('click', function() {
			mobileTabs.forEach(t => {
				t.classList.remove('active');
				t.setAttribute('aria-selected', 'false');
			});
			this.classList.add('active');
			this.setAttribute('aria-selected', 'true');

			const view = this.getAttribute('data-view');
			if (view === 'map') {
				sidebarEl.classList.add('sl-hide-mobile');
				mapWrapEl.classList.add('sl-show-mobile');
				mapAdapter.invalidateSize();
			} else {
				sidebarEl.classList.remove('sl-hide-mobile');
				mapWrapEl.classList.remove('sl-show-mobile');
			}
		});
	});

	function escapeHtml(str) {
		if (!str) return '';
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	// Initial Load
	fetchStores(1, false);
});
