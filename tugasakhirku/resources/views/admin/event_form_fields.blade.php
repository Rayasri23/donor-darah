<div class="form-group">
  <label for="nama">Nama</label>
  <input type="text" name="nama" class="form-control" required>
</div>
<div class="form-group">
  <label for="penyelenggara">Penyelenggara</label>
  <input type="text" name="penyelenggara" class="form-control" required placeholder="Contoh: PMI Kota Kendari">
</div>
<div class="form-group">
  <label for="tanggal">Tanggal</label>
  <input type="date" name="tanggal" class="form-control" required>
</div>
<div class="form-group">
  <label for="waktu">Waktu</label>
  <input type="time" name="waktu" class="form-control" required>
</div>

{{-- Nama Lokasi dengan Search --}}
<div class="form-group lokasi-search-wrapper" style="position: relative;">
  <label for="lokasi">
    Nama Lokasi <small class="text-muted">(ketik untuk mencari di peta)</small>
  </label>
  <div class="lokasi-input-row">
    <input type="text" name="lokasi" 
           class="form-control" 
           required
           placeholder="Contoh: RSUD Kota Kendari"
           autocomplete="off"
           oninput="onLokasiInput(this)">
    <button type="button" 
            class="btn btn-danger lokasi-search-btn"
            onclick="searchLokasiNow()" 
            title="Cari lokasi">
      <i class="fas fa-search"></i>
    </button>
  </div>
  {{-- Dropdown hasil pencarian --}}
  <div class="lokasi-suggestions" style="display:none;"></div>
  <div class="lokasi-search-feedback" style="display:none;"></div>
</div>

<div class="form-group">
  <label>Koordinat Lokasi <small class="text-muted">(otomatis dari peta, atau isi manual)</small></label>
  <div class="row">
    <div class="col-md-6">
      <label for="latitude" class="small text-muted">Latitude</label>
      <input type="number" name="latitude" class="form-control" step="0.0000001" required
             placeholder="-3.9953000" min="-90" max="90" oninput="onCoordInput()">
    </div>
    <div class="col-md-6">
      <label for="longitude" class="small text-muted">Longitude</label>
      <input type="number" name="longitude" class="form-control" step="0.0000001" required
             placeholder="122.5129000" min="-180" max="180" oninput="onCoordInput()">
    </div>
  </div>
  <div class="koordinat-feedback mt-2" style="display:none;"></div>
</div>

{{-- Mini Map Picker --}}
<div class="form-group">
  <label>Pilih Lokasi di Peta <small class="text-muted">(klik untuk menandai titik event)</small></label>
  <div class="map-picker-container" style="height: 420px; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;"></div>
  <small class="text-muted mt-1 d-block">
    <i class="fas fa-info-circle"></i> Ketik nama lokasi di atas untuk mencari, atau klik langsung pada peta. Marker bisa di-drag untuk penyesuaian.
  </small>
</div>

{{-- Leaflet CSS & JS (gratis, tanpa API key) --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
  // State map disimpan per-formId
  const mapInstances = {}; // { formId: { map, marker } }
  let searchTimeout = null;
  let searchAbortController = null;

  // ========================
  // MAP INITIALIZATION
  // ========================

  // mapId: ID unik elemen div map (misal 'mapPickerAdd' atau 'mapPickerEdit')
  function initMapPicker(mapId) {
    // Hancurkan instance map lama di slot ini jika ada
    if (mapInstances[mapId] && mapInstances[mapId].map) {
      mapInstances[mapId].map.remove();
      delete mapInstances[mapId];
    }

    const mapEl = document.getElementById(mapId);
    if (!mapEl) return;

    // Pastikan ukuran div sudah terisi (tidak 0) sebelum init Leaflet
    if (mapEl.offsetWidth === 0 || mapEl.offsetHeight === 0) {
      // Coba lagi setelah browser selesai render
      setTimeout(function() { initMapPicker(mapId); }, 100);
      return;
    }

    // Default center: Kendari
    const defaultLat = -3.9953;
    const defaultLng = 122.5129;

    const map = L.map(mapId).setView([defaultLat, defaultLng], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap',
      maxZoom: 19
    }).addTo(map);

    mapInstances[mapId] = { map: map, marker: null };

    // Cek apakah sudah ada nilai lat/lng di form induk
    const form = mapEl.closest('form') || mapEl.closest('.form-container');
    if (form) {
      const latInput = form.querySelector('input[name="latitude"]');
      const lngInput = form.querySelector('input[name="longitude"]');
      if (latInput && lngInput && latInput.value && lngInput.value) {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (!isNaN(lat) && !isNaN(lng) && lat !== 0 && lng !== 0) {
          setPickerMarker(mapId, lat, lng);
          map.setView([lat, lng], 16);
        }
      }
    }

    // Klik peta → snap ke jalan terdekat, set marker, isi input, dan reverse geocode
    map.on('click', function(e) {
      const lat = e.latlng.lat;
      const lng = e.latlng.lng;
      // Tampilkan marker sementara di titik klik
      setPickerMarker(mapId, lat, lng);
      fillCoordInputs(lat, lng);
      // Snap ke jalan terdekat (async)
      snapToRoad(mapId, lat, lng);
    });

    // Fix rendering: invalidateSize bertahap karena form muncul dari display:none
    setTimeout(function() { map.invalidateSize(); }, 200);
    setTimeout(function() { map.invalidateSize(); }, 500);
    setTimeout(function() { map.invalidateSize(); }, 1000);
  }

  // Variabel global sementara (untuk backward-compat dengan getVisibleFormContainer)
  let mapPicker = null;
  let pickerMarker = null;

  function setPickerMarker(mapId, lat, lng) {
    if (!mapInstances[mapId]) return;
    const { map } = mapInstances[mapId];
    let marker = mapInstances[mapId].marker;

    if (marker) {
      marker.setLatLng([lat, lng]);
    } else {
      marker = L.marker([lat, lng], { draggable: true }).addTo(map);
      mapInstances[mapId].marker = marker;

      // Drag marker → snap ke jalan terdekat
      marker.on('dragend', function(e) {
        const pos = e.target.getLatLng();
        fillCoordInputs(pos.lat, pos.lng);
        snapToRoad(mapId, pos.lat, pos.lng);
      });
    }

    // Update global refs agar fungsi lama yang pakai pickerMarker tetap jalan
    mapPicker = map;
    pickerMarker = marker;

    marker.bindPopup(
      '<strong>Lokasi Event</strong><br>' +
      '<span style="font-size:12px;">' +
      'Lat: ' + lat.toFixed(7) + '<br>Lng: ' + lng.toFixed(7) +
      '</span>'
    ).openPopup();
  }

  // ========================
  // SNAP TO ROAD (auto-snap marker ke jalan terdekat)
  // ========================

  let snapTimeout = null;

  function snapToRoad(mapId, lat, lng) {
    clearTimeout(snapTimeout);
    snapTimeout = setTimeout(function() {
      doSnapToRoad(mapId, lat, lng);
    }, 200);
  }

  function doSnapToRoad(mapId, lat, lng) {
    const container = getVisibleFormContainer();
    const feedbackDiv = container ? container.querySelector('.koordinat-feedback') : null;

    // Tampilkan loading
    if (feedbackDiv) {
      feedbackDiv.style.display = 'block';
      feedbackDiv.innerHTML = '<div style="color:#2196F3; font-size:13px;">' +
        '<i class="fas fa-road"></i> Mencari jalan terdekat...' +
        '</div>';
    }

    const apiUrl = '{{ url("/api/nearest-road-node") }}?lat=' + lat.toFixed(7) + '&lng=' + lng.toFixed(7);

    fetch(apiUrl)
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.status && data.lat && data.lng) {
          const snappedLat = data.lat;
          const snappedLng = data.lng;
          const distM = data.distance_m;

          // Pindahkan marker ke posisi jalan terdekat
          setPickerMarker(mapId, snappedLat, snappedLng);
          fillCoordInputs(snappedLat, snappedLng);

          // Feedback sukses
          if (feedbackDiv) {
            feedbackDiv.innerHTML = '<div style="color:#4CAF50; font-size:13px;">' +
              '<i class="fas fa-check-circle"></i> ' +
              'Marker dipindahkan ke jalan terdekat (' + distM.toFixed(0) + 'm)' +
              '</div>';
            setTimeout(function() { feedbackDiv.style.display = 'none'; }, 4000);
          }

          // Reverse geocode di posisi baru (snapped)
          reverseGeocode(snappedLat, snappedLng);
        } else {
          // Tidak ada jalan terdekat — gunakan posisi asli
          if (feedbackDiv) {
            feedbackDiv.innerHTML = '<div style="color:#FF9800; font-size:13px;">' +
              '<i class="fas fa-exclamation-triangle"></i> ' +
              'Tidak ditemukan jalan terdekat, menggunakan posisi asli' +
              '</div>';
            setTimeout(function() { feedbackDiv.style.display = 'none'; }, 4000);
          }
          reverseGeocode(lat, lng);
        }
      })
      .catch(function(err) {
        console.warn('Snap to road failed:', err);
        // Fallback: tetap gunakan posisi asli
        reverseGeocode(lat, lng);
        if (feedbackDiv) {
          feedbackDiv.style.display = 'none';
        }
      });
  }

  // ========================
  // REVERSE GEOCODING (koordinat → nama lokasi)
  // ========================

  let reverseGeocodeTimeout = null;

  function reverseGeocode(lat, lng) {
    // Debounce reverse geocoding (hindari spam saat drag cepat)
    clearTimeout(reverseGeocodeTimeout);
    reverseGeocodeTimeout = setTimeout(function() {
      doReverseGeocode(lat, lng);
    }, 300);
  }

  function doReverseGeocode(lat, lng) {
    const container = getVisibleFormContainer();
    const lokasiInput = container.querySelector('input[name="lokasi"]');
    const feedbackDiv = container.querySelector('.lokasi-search-feedback');

    // Tampilkan loading di feedback
    if (feedbackDiv) {
      feedbackDiv.style.display = 'block';
      feedbackDiv.innerHTML = '<div class="lokasi-status checking">' +
        '<i class="fas fa-spinner fa-spin"></i> ' +
        '<span>Mencari nama lokasi dari koordinat...</span>' +
        '</div>';
    }

    const url = 'https://nominatim.openstreetmap.org/reverse?' + new URLSearchParams({
      lat: lat.toFixed(7),
      lon: lng.toFixed(7),
      format: 'json',
      addressdetails: '1',
      zoom: '18'
    });

    console.log('[ReverseGeocode] Request:', lat.toFixed(7), lng.toFixed(7));

    fetch(url, {
      headers: { 'Accept-Language': 'id' }
    })
    .then(response => {
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return response.json();
    })
    .then(result => {
      console.log('[ReverseGeocode] Result:', result);

      if (result && result.display_name) {
        // Buat nama singkat yang lebih user-friendly
        const shortName = buildShortName(result);
        const fullAddress = result.display_name;

        // Isi field Nama Lokasi
        if (lokasiInput) {
          lokasiInput.value = shortName;
        }

        // Update popup marker
        if (pickerMarker) {
          pickerMarker.bindPopup(
            '<strong>Lokasi Event</strong><br>' +
            '<span style="font-size:12px;">' + escapeHtml(shortName) + '</span><br>' +
            '<span style="font-size:11px;color:#666;">Lat: ' + lat.toFixed(7) + ', Lng: ' + lng.toFixed(7) + '</span>'
          ).openPopup();
        }

        // Feedback sukses
        if (feedbackDiv) {
          feedbackDiv.style.display = 'block';
          feedbackDiv.innerHTML = '<div class="lokasi-status valid">' +
            '<i class="fas fa-check-circle"></i> ' +
            '<span><strong>Lokasi ditemukan</strong> — ' + escapeHtml(shortName) + '</span>' +
            '</div>';
        }
      } else {
        // Tidak ditemukan, biarkan field kosong dan user isi manual
        if (feedbackDiv) {
          feedbackDiv.style.display = 'block';
          feedbackDiv.innerHTML = '<div class="lokasi-status checking">' +
            '<i class="fas fa-info-circle"></i> ' +
            '<span>Nama lokasi tidak ditemukan. Silakan isi nama lokasi secara manual.</span>' +
            '</div>';
        }
      }
    })
    .catch(error => {
      console.error('[ReverseGeocode] Error:', error);
      if (feedbackDiv) {
        feedbackDiv.style.display = 'block';
        feedbackDiv.innerHTML = '<div class="lokasi-status checking">' +
          '<i class="fas fa-info-circle"></i> ' +
          '<span>Tidak dapat mengambil nama lokasi. Silakan isi manual.</span>' +
          '</div>';
      }
    });
  }

  /**
   * Buat nama singkat dari hasil reverse geocode.
   * Prioritas: nama tempat > jalan > kelurahan > kecamatan
   */
  function buildShortName(result) {
    const addr = result.address || {};

    // Prioritas 1: nama spesifik (amenity, building, tourism, dll)
    const specificName = addr.amenity || addr.building || addr.tourism ||
                         addr.shop || addr.office || addr.leisure ||
                         addr.school || addr.university || addr.hospital;
    if (specificName && specificName !== 'yes') {
      // Tambahkan jalan jika ada
      if (addr.road) {
        return specificName + ', ' + addr.road;
      }
      return specificName;
    }

    // Prioritas 2: jalan + nomor
    if (addr.road) {
      let name = addr.road;
      if (addr.house_number) name = name + ' No. ' + addr.house_number;
      if (addr.suburb || addr.village) name = name + ', ' + (addr.suburb || addr.village);
      return name;
    }

    // Prioritas 3: kelurahan/desa
    if (addr.suburb || addr.village) {
      let name = addr.suburb || addr.village;
      if (addr.city_district || addr.county) name = name + ', ' + (addr.city_district || addr.county);
      return name;
    }

    // Fallback: ambil 2 komponen pertama dari display_name
    const parts = result.display_name.split(',');
    return parts.slice(0, 2).join(',').trim();
  }

  // ========================
  // GEOCODING SEARCH (Nominatim — gratis)
  // ========================

  function onLokasiInput(input) {
    const value = input.value.trim();

    if (!value || value.length < 3) {
      hideSuggestions();
      return;
    }

    // Debounce: tunggu 600ms setelah user berhenti mengetik
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
      searchLocation(value);
    }, 600);
  }

  function searchLokasiNow() {
    // Cari form visible
    const container = getVisibleFormContainer();
    const lokasiInput = container.querySelector('input[name="lokasi"]');
    if (!lokasiInput || !lokasiInput.value.trim()) return;
    searchLocation(lokasiInput.value.trim());
  }

  function searchLocation(query) {
    // Cancel request sebelumnya
    if (searchAbortController) {
      searchAbortController.abort();
    }
    searchAbortController = new AbortController();

    const container = getVisibleFormContainer();
    const feedbackDiv = container.querySelector('.lokasi-search-feedback');
    const suggestionsDiv = container.querySelector('.lokasi-suggestions');

    // Tampilkan loading
    if (feedbackDiv) {
      feedbackDiv.style.display = 'block';
      feedbackDiv.innerHTML = '<div class="lokasi-status checking">' +
        '<i class="fas fa-spinner fa-spin"></i> ' +
        '<span>Mencari lokasi "<strong>' + escapeHtml(query) + '</strong>"...</span>' +
        '</div>';
    }

    // Gunakan Nominatim (OpenStreetMap free geocoding)
    // Bias pencarian ke area Kendari, Sulawesi Tenggara
    const url = 'https://nominatim.openstreetmap.org/search?' + new URLSearchParams({
      q: query + ', Kendari, Sulawesi Tenggara',
      format: 'json',
      limit: '5',
      addressdetails: '1',
      countrycodes: 'id',
      viewbox: '122.3,-4.1,122.7,-3.8',
      bounded: '0'
    });

    console.log('[GeoSearch] Request URL:', url);

    fetch(url, {
      signal: searchAbortController.signal,
      headers: {
        'Accept-Language': 'id'
      }
    })
    .then(response => {
      console.log('[GeoSearch] Response status:', response.status);
      if (!response.ok) {
        throw new Error('HTTP ' + response.status + ': ' + response.statusText);
      }
      return response.json();
    })
    .then(results => {
      console.log('[GeoSearch] Results:', results.length, 'items');
      if (results.length === 0) {
        return retrySearchWithoutBias(query);
      }
      showSuggestions(results, container);
    })
    .catch(error => {
      if (error.name === 'AbortError') return;

      console.error('[GeoSearch] Error:', error);

      if (feedbackDiv) {
        feedbackDiv.style.display = 'block';
        feedbackDiv.innerHTML = '<div class="lokasi-status invalid">' +
          '<i class="fas fa-exclamation-triangle"></i> ' +
          '<span>Gagal mencari lokasi: ' + escapeHtml(error.message) + '</span>' +
          '</div>';
      }
    });
  }

  function retrySearchWithoutBias(query) {
    const container = getVisibleFormContainer();

    const url = 'https://nominatim.openstreetmap.org/search?' + new URLSearchParams({
      q: query,
      format: 'json',
      limit: '5',
      addressdetails: '1',
      countrycodes: 'id'
    });

    return fetch(url, {
      headers: {
        'Accept-Language': 'id'
      }
    })
    .then(response => {
      if (!response.ok) {
        throw new Error('HTTP ' + response.status);
      }
      return response.json();
    })
    .then(results => {
      console.log('[GeoSearch] Retry results:', results.length, 'items');
      showSuggestions(results, container);
    });
  }

  function showSuggestions(results, container) {
    const feedbackDiv = container.querySelector('.lokasi-search-feedback');
    const suggestionsDiv = container.querySelector('.lokasi-suggestions');

    if (!results || results.length === 0) {
      if (suggestionsDiv) suggestionsDiv.style.display = 'none';
      if (feedbackDiv) {
        feedbackDiv.style.display = 'block';
        feedbackDiv.innerHTML = '<div class="lokasi-status invalid">' +
          '<i class="fas fa-map-marker-alt"></i> ' +
          '<span>Lokasi tidak ditemukan. Coba kata kunci lain atau klik langsung pada peta.</span>' +
          '</div>';
      }
      return;
    }

    // Sembunyikan feedback, tampilkan suggestions
    if (feedbackDiv) feedbackDiv.style.display = 'none';

    if (suggestionsDiv) {
      let html = '<div class="suggestions-header">' +
        '<small class="text-muted"><i class="fas fa-map-marker-alt"></i> ' + results.length + ' lokasi ditemukan — pilih salah satu:</small>' +
        '</div>';

      results.forEach(function(result, index) {
        const lat = parseFloat(result.lat);
        const lng = parseFloat(result.lon);
        const displayName = result.display_name;
        const type = result.type || '';

        // Ikon berdasarkan tipe
        let icon = 'fa-map-marker-alt';
        if (type.includes('hospital') || type.includes('clinic')) icon = 'fa-hospital';
        else if (type.includes('school') || type.includes('university')) icon = 'fa-school';
        else if (type.includes('mosque') || type.includes('place_of_worship')) icon = 'fa-mosque';
        else if (type.includes('building')) icon = 'fa-building';

        html += '<div class="suggestion-item" onclick="selectSuggestion(' + lat + ', ' + lng + ', \'' + escapeJs(displayName) + '\')">' +
          '<div class="suggestion-icon"><i class="fas ' + icon + '"></i></div>' +
          '<div class="suggestion-text">' +
          '<div class="suggestion-name">' + escapeHtml(displayName.split(',')[0]) + '</div>' +
          '<div class="suggestion-address">' + escapeHtml(displayName) + '</div>' +
          '<div class="suggestion-coords">Lat: ' + lat.toFixed(7) + ', Lng: ' + lng.toFixed(7) + '</div>' +
          '</div>' +
          '</div>';
      });

      suggestionsDiv.innerHTML = html;
      suggestionsDiv.style.display = 'block';
    }

    // Auto-select hasil pertama: geser peta ke sana (tapi belum set koordinat final)
    if (results.length > 0) {
      const firstLat = parseFloat(results[0].lat);
      const firstLng = parseFloat(results[0].lon);
      if (mapPicker) {
        mapPicker.setView([firstLat, firstLng], 16);
      }
    }
  }

  function selectSuggestion(lat, lng, displayName) {
    // Set marker dan isi koordinat
    if (mapPicker) {
      setPickerMarker(lat, lng);
      mapPicker.setView([lat, lng], 17);
    }
    fillCoordInputs(lat, lng);

    // Update field Nama Lokasi dengan nama lokasi lengkap
    const container = getVisibleFormContainer();
    const lokasiInput = container.querySelector('input[name="lokasi"]');
    if (lokasiInput) {
      // Ambil nama singkat (2 komponen pertama) sebagai value input
      const shortName = displayName.split(',').slice(0, 2).join(',').trim();
      lokasiInput.value = shortName;
    }

    // Sembunyikan suggestions
    hideSuggestions();

    // Update feedback
    const feedbackDiv = container.querySelector('.lokasi-search-feedback');
    if (feedbackDiv) {
      feedbackDiv.style.display = 'block';
      feedbackDiv.innerHTML = '<div class="lokasi-status valid">' +
        '<i class="fas fa-check-circle"></i> ' +
        '<span><strong>Lokasi dipilih</strong> — ' + escapeHtml(displayName.split(',').slice(0, 2).join(',')) + '</span>' +
        '</div>';
    }

    // Update popup marker dengan nama lokasi
    if (pickerMarker) {
      pickerMarker.bindPopup(
        '<strong>Lokasi Event</strong><br>' +
        '<span style="font-size:12px;">' + escapeHtml(displayName.split(',')[0]) + '</span><br>' +
        '<span style="font-size:11px;color:#666;">Lat: ' + lat.toFixed(7) + ', Lng: ' + lng.toFixed(7) + '</span>'
      ).openPopup();
    }
  }

  function hideSuggestions() {
    document.querySelectorAll('.lokasi-suggestions').forEach(function(el) {
      el.style.display = 'none';
    });
  }

  // Tutup suggestions ketika klik di luar
  document.addEventListener('click', function(e) {
    if (!e.target.closest('.lokasi-suggestions') && !e.target.closest('input[name="lokasi"]')) {
      hideSuggestions();
    }
  });

  // ========================
  // COORDINATE INPUT HANDLERS
  // ========================

  function fillCoordInputs(lat, lng) {
    const container = getVisibleFormContainer();
    const latInput = container.querySelector('input[name="latitude"]');
    const lngInput = container.querySelector('input[name="longitude"]');

    if (latInput) latInput.value = lat.toFixed(7);
    if (lngInput) lngInput.value = lng.toFixed(7);

    updateCoordFeedback(lat, lng, container);
  }

  function onCoordInput() {
    const container = getVisibleFormContainer();
    const latInput = container.querySelector('input[name="latitude"]');
    const lngInput = container.querySelector('input[name="longitude"]');

    if (!latInput || !lngInput) return;

    const lat = parseFloat(latInput.value);
    const lng = parseFloat(lngInput.value);

    if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
      if (mapPicker) {
        setPickerMarker(lat, lng);
        mapPicker.setView([lat, lng], 16);
      }
      updateCoordFeedback(lat, lng, container);
    }
  }

  function updateCoordFeedback(lat, lng, container) {
    const feedbackDiv = container.querySelector('.koordinat-feedback');
    if (!feedbackDiv) return;

    if (lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
      feedbackDiv.style.display = 'block';
      feedbackDiv.innerHTML = '<div class="lokasi-status valid">' +
        '<i class="fas fa-check-circle"></i> ' +
        '<span><strong>Koordinat valid</strong> — Lat: ' + lat.toFixed(7) + ', Lng: ' + lng.toFixed(7) + '</span>' +
        '</div>';
    } else {
      feedbackDiv.style.display = 'block';
      feedbackDiv.innerHTML = '<div class="lokasi-status invalid">' +
        '<i class="fas fa-times-circle"></i> ' +
        '<span><strong>Koordinat tidak valid</strong> — Periksa kembali nilai latitude dan longitude</span>' +
        '</div>';
    }
  }

  // ========================
  // UTILITY FUNCTIONS
  // ========================

  function getVisibleFormContainer() {
    const forms = document.querySelectorAll('.form-popup');
    let visibleForm = null;
    forms.forEach(function(f) {
      if (f.style.display !== 'none') visibleForm = f;
    });
    return visibleForm || document;
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(text));
    return div.innerHTML;
  }

  function escapeJs(text) {
    return text.replace(/'/g, "\\'").replace(/"/g, '\\"');
  }

  // Auto-init map ketika form popup dibuka
  const originalShowAddForm = window.showAddForm;
  window.showAddForm = function() {
    if (typeof originalShowAddForm === 'function') originalShowAddForm();
    setTimeout(initMapPicker, 200);
  };
</script>

<style>
  .lokasi-status {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 13px;
  }
  .lokasi-status.valid {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
  }
  .lokasi-status.invalid {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
  }
  .lokasi-status.checking {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
  }

  /* ===========================
     Lokasi Search Input Row
     =========================== */
  .lokasi-input-row {
    display: flex;
    align-items: stretch;
    gap: 8px;
  }
  .lokasi-input-row .form-control {
    flex: 1;
    min-width: 0; /* prevent input from overflowing flex container */
  }
  .lokasi-search-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 44px !important;
    min-width: 44px !important;
    padding: 0 !important;
    border-radius: 10px !important;
    font-size: 15px !important;
    flex-shrink: 0;
  }

  /* ===========================
     Lokasi Search Wrapper
     =========================== */
  .lokasi-search-wrapper {
    position: relative;
    z-index: 10; /* lift above sibling form-groups */
  }

  /* ===========================
     Suggestions Dropdown
     =========================== */
  .lokasi-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 1060; /* above form-popup z-index 1050 */
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.18);
    max-height: 240px;
    overflow-y: auto;
    margin-top: 4px;
  }

  /* Custom scrollbar for suggestions */
  .lokasi-suggestions::-webkit-scrollbar {
    width: 6px;
  }
  .lokasi-suggestions::-webkit-scrollbar-track {
    background: #f8f9fa;
    border-radius: 0 8px 8px 0;
  }
  .lokasi-suggestions::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
  }
  .lokasi-suggestions::-webkit-scrollbar-thumb:hover {
    background: #aaa;
  }

  .suggestions-header {
    padding: 8px 12px;
    border-bottom: 1px solid #eee;
    background: #f8f9fa;
    border-radius: 8px 8px 0 0;
    position: sticky;
    top: 0;
    z-index: 1;
  }
  .suggestion-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 12px;
    cursor: pointer;
    border-bottom: 1px solid #f0f0f0;
    transition: background 0.15s;
  }
  .suggestion-item:hover {
    background: #e8f4fd;
  }
  .suggestion-item:last-child {
    border-bottom: none;
    border-radius: 0 0 8px 8px;
  }
  .suggestion-icon {
    color: #000000;
    font-size: 16px;
    margin-top: 2px;
    min-width: 20px;
    text-align: center;
    flex-shrink: 0;
  }
  .suggestion-text {
    flex: 1;
    min-width: 0;
    overflow: hidden;
  }
  .suggestion-name {
    font-weight: 600;
    font-size: 14px;
    color: #333;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .suggestion-address {
    font-size: 12px;
    color: #777;
    margin-top: 2px;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .suggestion-coords {
    font-size: 11px;
    color: #999;
    margin-top: 3px;
    font-family: monospace;
  }

  /* ===========================
     Feedback area spacing
     =========================== */
  .lokasi-search-feedback {
    margin-top: 8px;
  }

  /* ===========================
     Override form-popup overflow to allow dropdown to show
     =========================== */
  .form-popup .form-container {
    padding: 24px 28px;
    max-height: 85vh;
    overflow-y: auto;
    overflow-x: hidden;
  }
</style>
