package com.example.tugasakhirku.ui.caridonor

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.location.Geocoder
import android.location.Location
import android.os.Bundle
import android.util.Log
import android.view.KeyEvent
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.view.inputmethod.EditorInfo
import android.widget.TextView
import android.widget.Toast
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.example.tugasakhirku.R
import com.example.tugasakhirku.adapters.LocationSuggestionAdapter
import com.example.tugasakhirku.data.Prefs
import com.example.tugasakhirku.databinding.FragmentCaridonorBinding
import com.example.tugasakhirku.models.DonorLocation
import com.example.tugasakhirku.models.DonorModel
import com.example.tugasakhirku.models.LocationSuggestion
import android.annotation.SuppressLint
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.ApiResponse
import com.google.android.gms.maps.model.BitmapDescriptorFactory
import com.google.android.gms.location.FusedLocationProviderClient
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import com.google.android.gms.maps.CameraUpdateFactory
import com.google.android.gms.maps.GoogleMap
import com.google.android.gms.maps.MapView
import com.google.android.gms.maps.OnMapReadyCallback
import com.google.android.gms.maps.model.LatLng
import com.google.android.gms.maps.model.MarkerOptions
import com.google.android.gms.maps.model.PolylineOptions
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response
import java.util.*
import kotlin.math.pow
import kotlin.math.sqrt

class CaridonorFragment : Fragment(), OnMapReadyCallback {

    private var _binding: FragmentCaridonorBinding? = null
    private val binding get() = _binding!!

    private lateinit var gMap: GoogleMap
    private var donorLocations: List<DonorLocation> = emptyList()
    private var lokasiTerpilih: String = "" // Menyimpan lokasi yang sudah dicari
    private var lokasiPengguna: LatLng? = null // Menyimpan lokasi pengguna saat ini
    private var alamatPengguna: String = "" // Menyimpan alamat pengguna
    private var lastSelectedSuggestionName: String = "" // Menyimpan nama suggestion lokasi terakhir yang dipilih secara eksplisit
    private var isProgrammaticChange: Boolean = false // Flag untuk menghindari trigger TextWatcher dari program

    // Koordinat lokasi tujuan (RS/tempat donor) yang dipilih user
    private var destinationLat: Double = 0.0
    private var destinationLng: Double = 0.0

    // FusedLocationProviderClient untuk mendapatkan lokasi pengguna
    private lateinit var fusedLocationClient: FusedLocationProviderClient

    // Adapter untuk suggestions
    private lateinit var suggestionAdapter: LocationSuggestionAdapter
    private var locationSuggestions: MutableList<LocationSuggestion> = mutableListOf()
    private var searchJob: Job? = null  // Job untuk cancel search sebelumnya

    companion object {
        private const val LOCATION_PERMISSION_REQUEST_CODE = 1000
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View {
        _binding = FragmentCaridonorBinding.inflate(inflater, container, false)
        val view = binding.root

        // Inisialisasi FusedLocationProviderClient
        fusedLocationClient = LocationServices.getFusedLocationProviderClient(requireActivity())

        // MapView lifecycle: onCreate
        binding.mapView.onCreate(savedInstanceState)
        binding.mapView.getMapAsync(this)

        // Setup RecyclerView untuk suggestions
        setupSuggestionsRecyclerView()

        // Listener untuk text change di EditText - dengan DEBOUNCE untuk menghindari race condition
        binding.etSearchLocation.addTextChangedListener(object : android.text.TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {}

            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
                if (isProgrammaticChange) return
                
                val query = s?.toString()?.trim()
                
                // Reset lastSelectedSuggestionName jika user mengetik sesuatu yang berbeda dari suggestion
                if (query != lastSelectedSuggestionName) {
                    lastSelectedSuggestionName = ""
                }
                
                // Cancel search sebelumnya
                searchJob?.cancel()
                
                if (!query.isNullOrEmpty()) {
                    // Debounce: tunggu 400ms sebelum search (agar user selesai mengetik dulu)
                    searchJob = lifecycleScope.launch {
                        delay(400)
                        searchLocationSuggestions(query)
                    }
                } else {
                    // Sembunyikan suggestions jika input kosong
                    hideSuggestions()
                }
            }

            override fun afterTextChanged(s: android.text.Editable?) {}
        })

        // Tombol cari ditekan - mencari lokasi seperti di Grab
        binding.ivSearchIcon.setOnClickListener {
            val lokasi = binding.etSearchLocation.text.toString().trim()
            if (lokasi.isNotEmpty()) {
                // Sembunyikan suggestions saat mencari
                hideSuggestions()

                // Disable icon saat mencari untuk feedback visual
                binding.ivSearchIcon.isEnabled = false
                binding.ivSearchIcon.alpha = 0.5f

                // Panggil fungsi pencarian lokasi
                cariLokasi(lokasi)
            } else {
                Toast.makeText(requireContext(), "Masukkan nama lokasi terlebih dahulu", Toast.LENGTH_SHORT).show()
                // Fokus ke EditText
                binding.etSearchLocation.requestFocus()
            }
        }

        // Tambahkan listener untuk Enter key di EditText
        binding.etSearchLocation.setOnEditorActionListener { _, _, _ ->
            val lokasi = binding.etSearchLocation.text.toString().trim()
            if (lokasi.isNotEmpty()) {
                binding.ivSearchIcon.performClick()
                true
            } else {
                false
            }
        }

        // Tombol Cari Donor ditekan - langsung mengarah ke DaftardonorActivity
        // DaftardonorActivity akan mengambil data pendonor dari table users di database
        binding.showBottomSheetButton.setOnClickListener {
            if (destinationLat == 0.0 || destinationLng == 0.0) {
                Toast.makeText(requireContext(), "Pilih lokasi tujuan terlebih dahulu", Toast.LENGTH_SHORT).show()
                return@setOnClickListener
            }

            // Navigasi langsung ke DaftardonorActivity
            // Activity akan mengambil data pendonor dari API (table users)
            val intent = Intent(requireContext(), DaftardonorActivity::class.java)
            intent.putExtra("location", lokasiTerpilih)
            intent.putExtra("destination_lat", destinationLat)
            intent.putExtra("destination_lng", destinationLng)
            startActivity(intent)
        }

        // Setup BottomSheetBehavior
        val bottomSheet = binding.bottomSheetContainer
        val behavior = com.google.android.material.bottomsheet.BottomSheetBehavior.from(bottomSheet)

        // Set state awal expanded
        behavior.state = com.google.android.material.bottomsheet.BottomSheetBehavior.STATE_EXPANDED

        // Handle klik pada drag handle untuk toggle state
        binding.dragHandle.setOnClickListener {
            if (behavior.state == com.google.android.material.bottomsheet.BottomSheetBehavior.STATE_EXPANDED) {
                behavior.state = com.google.android.material.bottomsheet.BottomSheetBehavior.STATE_COLLAPSED
            } else {
                behavior.state = com.google.android.material.bottomsheet.BottomSheetBehavior.STATE_EXPANDED
            }
        }

        // Handle klik pada bottom sheet itu sendiri agar expand jika collapsed
        bottomSheet.setOnClickListener {
            if (behavior.state == com.google.android.material.bottomsheet.BottomSheetBehavior.STATE_COLLAPSED) {
                behavior.state = com.google.android.material.bottomsheet.BottomSheetBehavior.STATE_EXPANDED
            }
        }

        // Tambahkan callback agar padding peta menyesuaikan posisi bottom sheet secara realtime
        behavior.addBottomSheetCallback(object : com.google.android.material.bottomsheet.BottomSheetBehavior.BottomSheetCallback() {
            override fun onStateChanged(bottomSheet: View, newState: Int) {
                updateMapPadding(bottomSheet)
            }

            override fun onSlide(bottomSheet: View, slideOffset: Float) {
                updateMapPadding(bottomSheet)
            }
        })

        return view
    }

    /**
     * Update padding Google Map agar elemen UI (My Location button, logo Google, dll)
     * tidak tertutup oleh Bottom Sheet yang sedang bergerak/expand.
     */
    private fun updateMapPadding(bottomSheet: View) {
        if (::gMap.isInitialized) {
            // Hitung tinggi bagian bottom sheet yang terlihat di layar
            val visibleHeight = binding.root.height - bottomSheet.top
            // Top padding 240px untuk search bar, bottom padding menyesuaikan sheet
            gMap.setPadding(0, 240, 0, visibleHeight)
        }
    }

    override fun onMapReady(googleMap: GoogleMap) {
        gMap = googleMap
        gMap.uiSettings.isZoomControlsEnabled = true
        gMap.uiSettings.isMyLocationButtonEnabled = true // Enable My Location button

        // Pindahkan tombol My Location ke bawah (tepat di atas zoom controls)
        try {
            val mapViewParent = binding.mapView.findViewById<View>(Integer.parseInt("1")).parent as View
            val locationButton = mapViewParent.findViewById<View>(Integer.parseInt("2"))
            if (locationButton != null) {
                val rlp = locationButton.layoutParams as android.widget.RelativeLayout.LayoutParams
                // Hapus posisi default (top-right)
                rlp.addRule(android.widget.RelativeLayout.ALIGN_PARENT_TOP, 0)
                // Pindahkan ke bottom-right
                rlp.addRule(android.widget.RelativeLayout.ALIGN_PARENT_BOTTOM, android.widget.RelativeLayout.TRUE)
                rlp.addRule(android.widget.RelativeLayout.ALIGN_PARENT_END, android.widget.RelativeLayout.TRUE)
                // Margin bottom agar posisinya tepat di atas zoom controls
                rlp.bottomMargin = 260
                rlp.marginEnd = 20
            }
        } catch (e: Exception) {
            Log.w("CariDonor", "Gagal reposisi tombol My Location: ${e.message}")
        }

        // Set padding awal berdasarkan posisi Bottom Sheet saat ini
        updateMapPadding(binding.bottomSheetContainer)

        // Enable My Location layer jika permission sudah diberikan
        if (ContextCompat.checkSelfPermission(
                requireContext(),
                Manifest.permission.ACCESS_FINE_LOCATION
            ) == PackageManager.PERMISSION_GRANTED
        ) {
            gMap.isMyLocationEnabled = true
            getCurrentLocation()
        } else {
            // Request location permission
            requestLocationPermission()
        }

        loadDonorLocations()
    }

    private fun loadDonorLocations() {
        ApiClient.apiService.getLokasiDonor().enqueue(object : Callback<com.example.tugasakhirku.network.ApiResponse<List<DonorLocation>>> {
            override fun onResponse(
                call: Call<com.example.tugasakhirku.network.ApiResponse<List<DonorLocation>>>,
                response: Response<com.example.tugasakhirku.network.ApiResponse<List<DonorLocation>>>
            ) {
                if (response.isSuccessful && response.body()?.status == true) {
                    donorLocations = response.body()!!.data
                    showMarkersAndRoute()
                } else {
                    Toast.makeText(requireContext(), "Gagal memuat lokasi donor", Toast.LENGTH_SHORT).show()
                }
            }

            override fun onFailure(
                call: Call<com.example.tugasakhirku.network.ApiResponse<List<DonorLocation>>>,
                t: Throwable
            ) {
                Toast.makeText(requireContext(), "Error: ${t.message}", Toast.LENGTH_SHORT).show()
            }
        })
    }

    private fun showMarkersAndRoute() {
        if (donorLocations.isEmpty()) return

        gMap.clear()
        
        if (lokasiPengguna != null) {
            gMap.addMarker(
                MarkerOptions()
                    .position(lokasiPengguna!!)
                    .title("Lokasi Saya")
                    .icon(BitmapDescriptorFactory.defaultMarker(BitmapDescriptorFactory.HUE_AZURE))
            )
        }

        donorLocations.forEach {
            val pos = LatLng(it.latitude, it.longitude)
            gMap.addMarker(MarkerOptions().position(pos).title(it.nama))
        }

        val startLocation = if (lokasiPengguna != null) {
            com.example.tugasakhirku.models.DonorLocation(id = 0, nama = "Lokasi Saya", latitude = lokasiPengguna!!.latitude, longitude = lokasiPengguna!!.longitude)
        } else {
            donorLocations.first()
        }

        val allLocationsForRoute = if (lokasiPengguna != null) {
            listOf(startLocation) + donorLocations
        } else {
            donorLocations
        }

        val path = dijkstra(startLocation, allLocationsForRoute)

        val latLngPath = path.map { LatLng(it.latitude, it.longitude) }
        drawRoute(latLngPath)

        gMap.moveCamera(CameraUpdateFactory.newLatLngZoom(LatLng(startLocation.latitude, startLocation.longitude), 13f))
    }

    private fun drawRoute(path: List<LatLng>) {
        if (path.size < 2) return
        val polyline = PolylineOptions()
            .addAll(path)
            .color(ContextCompat.getColor(requireContext(), R.color.red))
            .width(8f)
        gMap.addPolyline(polyline)
    }

    /**
     * Fungsi untuk mencari lokasi berdasarkan nama yang diketik user
     * Mirip dengan fitur pencarian lokasi di Grab
     */
    private fun cariLokasi(lokasi: String) {
        val cleanQuery = getCleanQuery(lokasi)
        
        // Logging nilai lokasi yang dikirim saat tombol panah ditekan
        Log.i("CariDonor", "========== EVENT TOMBOL PANAH PENCARIAN ==========")
        Log.i("CariDonor", "Input Lokasi Asli: '$lokasi'")
        Log.i("CariDonor", "Query Terbersih: '$cleanQuery'")
        Log.i("CariDonor", "Last Selected Suggestion: '$lastSelectedSuggestionName'")
        Log.i("CariDonor", "Koordinat Ter-cache: lat=$destinationLat, lng=$destinationLng")

        // 1. Validasi data kosong/null pada event tombol panah
        if (cleanQuery.isEmpty()) {
            Log.w("CariDonor", "Validasi lokasi gagal: Keyword pencarian kosong setelah dibersihkan.")
            Toast.makeText(requireContext(), "Masukkan nama lokasi terlebih dahulu", Toast.LENGTH_SHORT).show()
            binding.etSearchLocation.requestFocus()
            // Reset icon state
            binding.ivSearchIcon.isEnabled = true
            binding.ivSearchIcon.alpha = 1.0f
            return
        }

        // 2. Jika input sama dengan suggestion yang baru saja dipilih, tidak perlu geocoding ulang
        if (lokasi.trim().equals(lastSelectedSuggestionName, ignoreCase = true) && destinationLat != 0.0 && destinationLng != 0.0) {
            Log.i("CariDonor", "Cocok dengan saran terakhir. Langsung menggunakan koordinat ter-cache: lat=$destinationLat, lng=$destinationLng")
            
            // Arahkan peta langsung
            if (::gMap.isInitialized) {
                val latLng = LatLng(destinationLat, destinationLng)
                gMap.clear()
                gMap.addMarker(
                    MarkerOptions()
                        .position(latLng)
                        .title(lokasi.trim())
                        .snippet(lokasiTerpilih)
                )
                gMap.animateCamera(
                    CameraUpdateFactory.newLatLngZoom(latLng, 15f),
                    1000,
                    null
                )
            }
            
            Toast.makeText(requireContext(), "Lokasi dikonfirmasi: $lokasiTerpilih", Toast.LENGTH_SHORT).show()
            
            // Reset icon state
            binding.ivSearchIcon.isEnabled = true
            binding.ivSearchIcon.alpha = 1.0f
            return
        }

        // Tampilkan feedback bahwa sedang mencari
        binding.etSearchLocation.isEnabled = false
        binding.tvLocationName.text = "Mencari lokasi..."

        // 3. Jalankan pencarian 3-tier secara asynchronous menggunakan Coroutines
        lifecycleScope.launch(Dispatchers.IO) {
            try {
                Log.i("CariDonor", "Memulai pencarian database API untuk keyword: '$cleanQuery'")
                // TIER 1: Cari di custom database API (berisi POI lokal seperti RS, Apotek dll)
                val response = ApiClient.apiService.searchLocations(cleanQuery).execute()
                
                var databaseFound = false
                var itemFromDb: com.example.tugasakhirku.network.LocationSuggestionData? = null
                
                if (response.isSuccessful && response.body()?.status == true) {
                    val data = response.body()?.data ?: emptyList()
                    Log.i("CariDonor", "Data rekomendasi diterima dari API database: ${data.size} items")
                    data.forEach { item ->
                        Log.d("CariDonor", "Hasil API -> ID: ${item.id}, Nama: ${item.name}, Lat: ${item.latitude}, Lng: ${item.longitude}")
                    }
                    if (data.isNotEmpty()) {
                        itemFromDb = data[0]
                        databaseFound = true
                    }
                } else {
                    Log.w("CariDonor", "Response API lokasi gagal atau status false. Code: ${response.code()}")
                }
                
                if (databaseFound && itemFromDb != null) {
                    // Lakukan reverse geocoding asinkron untuk memperkaya informasi alamat DB lokal
                    var enrichedAddress = itemFromDb.address
                    var city = "Kendari"
                    var district = ""
                    try {
                        val geocoder = Geocoder(requireContext(), Locale.getDefault())
                        val addresses = geocoder.getFromLocation(itemFromDb.latitude, itemFromDb.longitude, 1)
                        if (!addresses.isNullOrEmpty()) {
                            val addr = addresses[0]
                            city = addr.locality ?: addr.subAdminArea ?: "Kendari"
                            district = addr.subLocality ?: ""
                            
                            val addressParts = mutableListOf<String>()
                            if (!addr.thoroughfare.isNullOrEmpty() && !addr.thoroughfare.equals(itemFromDb.name, ignoreCase = true)) {
                                addressParts.add(addr.thoroughfare)
                            }
                            if (!addr.subLocality.isNullOrEmpty()) {
                                addressParts.add(addr.subLocality)
                            }
                            if (!addr.locality.isNullOrEmpty()) {
                                addressParts.add(addr.locality)
                            }
                            enrichedAddress = if (addressParts.isEmpty()) itemFromDb.address else addressParts.joinToString(", ")
                        }
                    } catch (e: Exception) {
                        Log.w("CariDonor", "Gagal reverse geocode untuk hasil DB: ${e.message}")
                    }
                    
                    if (city.equals("Kendari", ignoreCase = true)) {
                        city = "Kota Kendari"
                    }
                    
                    val formattedName = if (district.isNotEmpty()) "${itemFromDb.name} — $city, $district" else "${itemFromDb.name} — $city"
                    
                    // Update UI di Main thread
                    withContext(Dispatchers.Main) {
                        val latLng = LatLng(itemFromDb.latitude, itemFromDb.longitude)
                        Log.i("CariDonor", "Hasil database ditemukan: '$formattedName', Koordinat: lat=${itemFromDb.latitude}, lng=${itemFromDb.longitude}")
                        
                        // Update maps
                        if (::gMap.isInitialized) {
                            gMap.clear()
                            gMap.addMarker(
                                MarkerOptions()
                                    .position(latLng)
                                    .title(formattedName)
                                    .snippet(enrichedAddress)
                            )
                            gMap.animateCamera(
                                CameraUpdateFactory.newLatLngZoom(latLng, 15f),
                                1000,
                                null
                            )
                        }
                        
                        // Simpan data
                        destinationLat = itemFromDb.latitude
                        destinationLng = itemFromDb.longitude
                        lokasiTerpilih = enrichedAddress
                        lastSelectedSuggestionName = formattedName
                        
                        binding.tvLocationName.text = enrichedAddress
                        isProgrammaticChange = true
                        binding.etSearchLocation.setText(formattedName)
                        isProgrammaticChange = false
                        
                        Toast.makeText(
                            requireContext(),
                            "Lokasi ditemukan: $formattedName",
                            Toast.LENGTH_SHORT
                        ).show()
                        
                        resetSearchIconState()
                    }
                    return@launch
                }
                
                // TIER 2: Fallback ke Geocoder jika database kosong atau gagal (tetap di Dispatchers.IO)
                Log.i("CariDonor", "Database kosong/gagal. Fallback ke Geocoder untuk keyword: '$cleanQuery'")
                
                val hasil = fetchGeocoderLocationsIO(cleanQuery)
                
                withContext(Dispatchers.Main) {
                    if (hasil.isNotEmpty()) {
                        val alamat = hasil[0]
                        val latLng = LatLng(alamat.latitude, alamat.longitude)
                        Log.i("CariDonor", "Geocoder sukses menemukan lokasi: '${alamat.name}', Koordinat: lat=${alamat.latitude}, lng=${alamat.longitude}")
                        
                        // Update maps
                        if (::gMap.isInitialized) {
                            gMap.clear()
                            gMap.addMarker(
                                MarkerOptions()
                                    .position(latLng)
                                    .title(alamat.name)
                                    .snippet(alamat.address)
                            )
                            gMap.animateCamera(
                                CameraUpdateFactory.newLatLngZoom(latLng, 15f),
                                1000,
                                null
                            )
                        }
                        
                        // Simpan data
                        destinationLat = alamat.latitude
                        destinationLng = alamat.longitude
                        lokasiTerpilih = alamat.address
                        lastSelectedSuggestionName = alamat.name
                        
                        binding.tvLocationName.text = alamat.address
                        isProgrammaticChange = true
                        binding.etSearchLocation.setText(alamat.name)
                        isProgrammaticChange = false
                        
                        Toast.makeText(
                            requireContext(),
                            "Lokasi ditemukan: ${alamat.name}",
                            Toast.LENGTH_SHORT
                        ).show()
                        
                        resetSearchIconState()
                    } else {
                        // TIER 3: Benar-benar tidak ditemukan
                        Log.w("CariDonor", "Validasi lokasi gagal: Geocoder tidak menemukan hasil untuk query: '$cleanQuery'")
                        Toast.makeText(
                            requireContext(),
                            "Lokasi tidak ditemukan. Coba cari dengan nama yang lebih spesifik.",
                            Toast.LENGTH_SHORT
                        ).show()
                        
                        binding.tvLocationName.text = "Lokasi tidak ditemukan"
                        lokasiTerpilih = ""
                        lastSelectedSuggestionName = ""
                        
                        resetSearchIconState()
                    }
                }
            } catch (e: Exception) {
                // Log error saat tombol panah ditekan
                Log.e("CariDonor", "Validasi lokasi gagal akibat exception: ${e.message}", e)
                withContext(Dispatchers.Main) {
                    Toast.makeText(
                        requireContext(),
                        "Error mencari lokasi: ${e.localizedMessage}. Pastikan koneksi internet aktif.",
                        Toast.LENGTH_SHORT
                    ).show()
                    
                    binding.tvLocationName.text = "Error mencari lokasi"
                    lokasiTerpilih = ""
                    lastSelectedSuggestionName = ""
                    
                    resetSearchIconState()
                }
            }
        }
    }

    private fun resetSearchIconState() {
        binding.ivSearchIcon.isEnabled = true
        binding.ivSearchIcon.alpha = 1.0f
        binding.etSearchLocation.isEnabled = true
    }

    // Dijkstra (sama prinsipnya, tapi pakai defensif sedikit)
    private fun dijkstra(start: DonorLocation, locations: List<DonorLocation>): List<DonorLocation> {
        if (locations.isEmpty()) return emptyList()
        val visited = mutableSetOf<DonorLocation>()
        val distance = mutableMapOf<DonorLocation, Double>()
        val previous = mutableMapOf<DonorLocation, DonorLocation?>()

        locations.forEach { distance[it] = Double.MAX_VALUE }
        distance[start] = 0.0

        while (visited.size < locations.size) {
            val current = distance
                .filter { (k, _) -> !visited.contains(k) }
                .minByOrNull { it.value }
                ?.key ?: break

            visited.add(current)

            for (neighbor in locations) {
                if (neighbor == current || visited.contains(neighbor)) continue
                val dist = calculateDistance(current, neighbor)
                val newDist = (distance[current] ?: Double.MAX_VALUE) + dist
                if (newDist < (distance[neighbor] ?: Double.MAX_VALUE)) {
                    distance[neighbor] = newDist
                    previous[neighbor] = current
                }
            }
        }

        // bangun path dari terakhir — jika ingin path dari start ke semua, bisa diubah
        val result = mutableListOf<DonorLocation>()
        var current: DonorLocation? = locations.lastOrNull()
        while (current != null) {
            result.add(0, current)
            current = previous[current]
        }
        return result
    }

    private fun calculateDistance(a: DonorLocation, b: DonorLocation): Double {
        val dx = a.latitude - b.latitude
        val dy = a.longitude - b.longitude
        return sqrt(dx.pow(2) + dy.pow(2))
    }

    /**
     * Fungsi untuk mencari donor terdekat berdasarkan lokasi yang dimasukkan
     * Setelah menemukan donor, akan menampilkan daftar pendonor di DaftardonorActivity
     */
    private fun cariDonorTerdekat() {

        val latLng = lokasiPengguna
        if (latLng == null) {
            Toast.makeText(requireContext(), "Lokasi pengguna belum tersedia", Toast.LENGTH_SHORT).show()
            return
        }

        binding.showBottomSheetButton.isEnabled = false
        binding.showBottomSheetButton.text = "Mencari..."

        ApiClient.apiService.getDonorsNearby(
            latLng.latitude,
            latLng.longitude
        ).enqueue(object : Callback<ApiResponse<List<DonorModel>>> {

            override fun onResponse(
                call: Call<ApiResponse<List<DonorModel>>>,
                response: Response<ApiResponse<List<DonorModel>>>
            ) {
                binding.showBottomSheetButton.isEnabled = true
                binding.showBottomSheetButton.text = "Cari Donor"

                if (response.isSuccessful && response.body()?.status == true) {
                    val donorList = response.body()!!.data
                    if (donorList.isNotEmpty()) {
                        val intent = Intent(requireContext(), DaftardonorActivity::class.java)
                        intent.putExtra("donorList", ArrayList(donorList))
                        startActivity(intent)
                    } else {
                        Toast.makeText(requireContext(), "Tidak ada donor terdekat", Toast.LENGTH_SHORT).show()
                    }
                }
            }

            override fun onFailure(call: Call<ApiResponse<List<DonorModel>>>, t: Throwable) {
                binding.showBottomSheetButton.isEnabled = true
                binding.showBottomSheetButton.text = "Cari Donor"
                Toast.makeText(requireContext(), t.message, Toast.LENGTH_SHORT).show()
            }
        })
    }

    // MapView lifecycle lengkap
    override fun onStart() {
        super.onStart()
        binding.mapView.onStart()
    }

    override fun onResume() {
        super.onResume()
        binding.mapView.onResume()
    }

    override fun onPause() {
        binding.mapView.onPause()
        super.onPause()
    }

    override fun onStop() {
        binding.mapView.onStop()
        super.onStop()
    }

    override fun onDestroyView() {
        binding.mapView.onDestroy()
        _binding = null
        super.onDestroyView()
    }

    override fun onLowMemory() {
        super.onLowMemory()
        binding.mapView.onLowMemory()
    }

    override fun onSaveInstanceState(outState: Bundle) {
        super.onSaveInstanceState(outState)
        binding.mapView.onSaveInstanceState(outState)
    }

    /**
     * Request permission untuk akses lokasi
     */
    private fun requestLocationPermission() {
        if (ActivityCompat.checkSelfPermission(
                requireContext(),
                Manifest.permission.ACCESS_FINE_LOCATION
            ) != PackageManager.PERMISSION_GRANTED
        ) {
            requestPermissions(
                arrayOf(Manifest.permission.ACCESS_FINE_LOCATION),
                LOCATION_PERMISSION_REQUEST_CODE
            )
        }
    }

    /**
     * Handler untuk hasil permission request
     */
    override fun onRequestPermissionsResult(
        requestCode: Int,
        permissions: Array<out String>,
        grantResults: IntArray
    ) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)
        if (requestCode == LOCATION_PERMISSION_REQUEST_CODE) {
            if (grantResults.isNotEmpty() && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                // Permission diberikan, aktifkan My Location
                if (::gMap.isInitialized) {
                    if (ActivityCompat.checkSelfPermission(
                            requireContext(),
                            Manifest.permission.ACCESS_FINE_LOCATION
                        ) == PackageManager.PERMISSION_GRANTED
                    ) {
                        gMap.isMyLocationEnabled = true
                        getCurrentLocation()
                    }
                }
            } else {
                Toast.makeText(
                    requireContext(),
                    "Izin lokasi diperlukan untuk mendapatkan lokasi Anda",
                    Toast.LENGTH_SHORT
                ).show()
            }
        }
    }

    /**
     * Mendapatkan lokasi pengguna saat ini menggunakan GPS
     */
    @SuppressLint("MissingPermission")
    private fun getCurrentLocation() {
        if (ActivityCompat.checkSelfPermission(
                requireContext(),
                Manifest.permission.ACCESS_FINE_LOCATION
            ) != PackageManager.PERMISSION_GRANTED &&
            ActivityCompat.checkSelfPermission(
                requireContext(),
                Manifest.permission.ACCESS_COARSE_LOCATION
            ) != PackageManager.PERMISSION_GRANTED
        ) {
            requestLocationPermission()
            return
        }

        val isEmulator = android.os.Build.FINGERPRINT.contains("generic") || android.os.Build.MODEL.contains("Emulator")

        if (isEmulator) {
            android.util.Log.d("CaridonorFragment", "Mencari lokasi terkini (EMULATOR BYPASS)...")
            val locationManager = requireContext().getSystemService(android.content.Context.LOCATION_SERVICE) as android.location.LocationManager
            
            if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.R) {
                locationManager.getCurrentLocation(
                    android.location.LocationManager.GPS_PROVIDER,
                    null,
                    ContextCompat.getMainExecutor(requireContext())
                ) { location ->
                    handleLocationFound(location)
                }
            } else {
                val loc = locationManager.getLastKnownLocation(android.location.LocationManager.GPS_PROVIDER)
                handleLocationFound(loc)
            }
        } else {
            android.util.Log.d("CaridonorFragment", "Mencari lokasi terkini (Priority High Accuracy)...")
            fusedLocationClient.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, null)
                .addOnSuccessListener { location: Location? ->
                    handleLocationFound(location)
                }.addOnFailureListener { e ->
                    android.util.Log.e("CaridonorFragment", "Gagal mengambil lokasi: ${e.message}")
                    Toast.makeText(
                        requireContext(),
                        "Error mendapatkan lokasi: ${e.message}",
                        Toast.LENGTH_SHORT
                    ).show()
                }
        }
    }

    private fun handleLocationFound(location: Location?) {
        location?.let {
            android.util.Log.d("CaridonorFragment", "Lokasi ditemukan: ${it.latitude}, ${it.longitude}")
            // Dapatkan koordinat lokasi pengguna
            lokasiPengguna = LatLng(it.latitude, it.longitude)

            // Reverse geocoding untuk mendapatkan nama kota/lokasi
            getAddressFromLocation(lokasiPengguna!!)

            // Sinkronisasi koordinat secara realtime ke server
            syncLocationToServer(lokasiPengguna!!)

            // Tampilkan lokasi pengguna di peta
            if (::gMap.isInitialized) {
                // Tambahkan marker untuk lokasi pengguna
                gMap.addMarker(
                    MarkerOptions()
                        .position(lokasiPengguna!!)
                        .title("Lokasi Saya")
                        .icon(BitmapDescriptorFactory.defaultMarker(BitmapDescriptorFactory.HUE_AZURE))
                )

                // Pindahkan camera ke lokasi pengguna dengan zoom yang pas
                gMap.moveCamera(CameraUpdateFactory.newLatLngZoom(lokasiPengguna!!, 15f))
            }
        } ?: run {
            android.util.Log.w("CaridonorFragment", "Lokasi null setelah getCurrentLocation. GPS mungkin mati.")
            Toast.makeText(
                requireContext(),
                "Tidak dapat mendapatkan lokasi terkini. Pastikan GPS aktif.",
                Toast.LENGTH_SHORT
            ).show()
        }
    }

    /**
     * Mengirimkan koordinat lokasi GPS aktif ke server.
     * Mencegah status "Jarak belum tersedia" di menu Cari Donor untuk akun baru.
     */
    private fun syncLocationToServer(latLng: LatLng) {
        val prefs = Prefs(requireContext())
        val token = prefs.getToken()

        if (token.isNullOrEmpty()) return

        ApiClient.apiService.saveUserLocation("Bearer $token", latLng.latitude, latLng.longitude)
            .enqueue(object : Callback<ApiResponse<Unit>> {
                override fun onResponse(
                    call: Call<ApiResponse<Unit>>,
                    response: Response<ApiResponse<Unit>>
                ) {
                    if (response.isSuccessful) {
                        Log.d("CaridonorFragment", "✅ Lokasi aktif berhasil disinkronkan ke server")
                    } else {
                        Log.e("CaridonorFragment", "❌ Gagal sinkronisasi lokasi: ${response.code()}")
                    }
                }

                override fun onFailure(call: Call<ApiResponse<Unit>>, t: Throwable) {
                    Log.e("CaridonorFragment", "❌ Error sinkronisasi lokasi: ${t.message}")
                }
            })
    }

    /**
     * Reverse geocoding: mendapatkan alamat dari koordinat GPS
     */
    private fun getAddressFromLocation(latLng: LatLng) {
        try {
            val geocoder = Geocoder(requireContext(), Locale.getDefault())
            val addresses = geocoder.getFromLocation(latLng.latitude, latLng.longitude, 1)

            addresses?.let {
                if (it.isNotEmpty()) {
                    val address = it[0]
                    // Ambil nama kota atau lokasi lengkap
                    val cityName = address.locality ?: address.subAdminArea ?: address.adminArea ?: "Lokasi Saat Ini"
                    alamatPengguna = address.getAddressLine(0) ?: cityName

                    // Update UI dengan lokasi pengguna
                    binding.tvLocationName.text = alamatPengguna

                    // Jika user belum memasukkan lokasi, gunakan lokasi pengguna sebagai default
                    if (binding.etSearchLocation.text.toString().trim().isEmpty()) {
                        binding.etSearchLocation.hint = "Lokasi Anda: $cityName"
                    }

                    Toast.makeText(
                        requireContext(),
                        "Lokasi Anda: $cityName",
                        Toast.LENGTH_SHORT
                    ).show()
                }
            }
        } catch (e: Exception) {
            e.printStackTrace()
            // Jika reverse geocoding gagal, tetap gunakan koordinat
            alamatPengguna = "${latLng.latitude}, ${latLng.longitude}"
        }
    }

    /**
     * Setup RecyclerView untuk menampilkan suggestions
     */
    private fun setupSuggestionsRecyclerView() {
        suggestionAdapter = LocationSuggestionAdapter(locationSuggestions) { suggestion ->
            // Ketika user memilih suggestion
            onSuggestionSelected(suggestion)
        }

        binding.recyclerViewSuggestions.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerViewSuggestions.adapter = suggestionAdapter
    }

    /**
     * 3-TIER AUTOCOMPLETE SEARCH STRATEGY dengan POI Intelligence
     * Popular locations dikosongkan, 100% rely on Geocoder untuk POI
     */
    private fun searchLocationSuggestions(query: String) {
        try {
            val cleanQuery = getCleanQuery(query)
            // Minimal 2 karakter
            if (cleanQuery.length < 2) {
                hideSuggestions()
                return
            }

            // DETEKSI POI KEYWORDS: Untuk query yang berisi keyword POI, prioritaskan Geocoder
            val poiKeywords = listOf(
                // Kesehatan
                "rumah sakit", "rs", "puskesmas", "klinik", "apotek", "hospital", "dr.", "dr ",
                // Belanja
                "mall", "plaza", "minimarket", "indomaret", "alfamart", "supermarket", "toko", "pasar",
                // Tempat Tinggal
                "kantor", "gedung", "hotel", "penginapan", "wisma", "losmen", "motel",
                // Ibadah
                "masjid", "musholla", "gereja", "pura", "vihara", "klenteng",
                // Pendidikan
                "sekolah", "universitas", "kampus", "sma", "smp", "sd", "tk", "paud",
                // Keuangan & Transportasi
                "bank", "atm", "stasiun", "terminal", "bandara", "pelabuhan",
                // Wisata & Rekreasi
                "taman", "pantai", "wisata", "museum", "cafe", "resto", "restoran"
            )
            
            val normalizedQuery = cleanQuery.lowercase().trim()
            
            // Deteksi POI dengan matching yang lebih pintar
            val isPOIQuery = poiKeywords.any { keyword ->
                when {
                    // Exact match atau match di awal kata
                    normalizedQuery.startsWith(keyword) -> true
                    // Match dengan space sebelumnya (word boundary)
                    normalizedQuery.contains(" $keyword") -> true
                    // Partial match untuk keyword panjang (>= 4 karakter)
                    keyword.length >= 4 && normalizedQuery.contains(keyword) -> true
                    else -> false
                }
            }

            // DEBUG LOGGING
            Log.d("CariDonor", "========== SEARCH SUGGESTION DEBUG ==========")
            Log.d("CariDonor", "Query Asli: '$query'")
            Log.d("CariDonor", "Query Bersih: '$cleanQuery'")
            Log.d("CariDonor", "isPOIQuery: $isPOIQuery")
            Log.d("CariDonor", "=============================================")

            // Search database (sekarang berisi POI + nama jalan)
            lifecycleScope.launch(Dispatchers.IO) {
                try {
                    val dbSuggestions = mutableListOf<LocationSuggestion>()
                    // TIER 1: Database search (berisi POI: RS, Bank, Hotel DAN nama jalan)
                    Log.i("CariDonor", "📊 Memulai pencarian database API untuk saran: '$cleanQuery'")
                    val response = ApiClient.apiService.searchLocations(cleanQuery).execute()
                    
                    if (response.isSuccessful && response.body()?.status == true) {
                        val data = response.body()?.data ?: emptyList()
                        Log.i("CariDonor", "Data rekomendasi diterima dari API database: ${data.size} items")
                        
                        val geocoder = Geocoder(requireContext(), Locale.getDefault())
                        data.forEach { item ->
                            Log.d("CariDonor", "Hasil API -> ID: ${item.id}, Nama: ${item.name}, Lat: ${item.latitude}, Lng: ${item.longitude}")
                            
                            // Melakukan reverse geocoding cepat di latar belakang (thread IO) untuk memperkaya kelurahan/kecamatan
                            var enrichedAddress = item.address
                            var city = "Kendari"
                            var district = ""
                            try {
                                val addresses = geocoder.getFromLocation(item.latitude, item.longitude, 1)
                                if (!addresses.isNullOrEmpty()) {
                                    val addr = addresses[0]
                                    city = addr.locality ?: addr.subAdminArea ?: "Kendari"
                                    district = addr.subLocality ?: ""
                                    
                                    val addressParts = mutableListOf<String>()
                                    if (!addr.thoroughfare.isNullOrEmpty() && !addr.thoroughfare.equals(item.name, ignoreCase = true)) {
                                        addressParts.add(addr.thoroughfare)
                                    }
                                    if (!addr.subLocality.isNullOrEmpty()) {
                                        addressParts.add(addr.subLocality)
                                    }
                                    if (!addr.locality.isNullOrEmpty()) {
                                        addressParts.add(addr.locality)
                                    }
                                    enrichedAddress = if (addressParts.isEmpty()) item.address else addressParts.joinToString(", ")
                                }
                            } catch (e: Exception) {
                                Log.w("CariDonor", "Gagal reverse geocode untuk item DB ${item.name}: ${e.message}")
                            }
                            
                            if (city.equals("Kendari", ignoreCase = true)) {
                                city = "Kota Kendari"
                            }
                            
                            val formattedName = if (district.isNotEmpty()) "${item.name} — $city, $district" else "${item.name} — $city"
                            
                            val isDuplicate = dbSuggestions.any { 
                                it.name.equals(formattedName, ignoreCase = true)
                            }
                            if (!isDuplicate) {
                                dbSuggestions.add(LocationSuggestion(
                                    name = formattedName,
                                    address = enrichedAddress,
                                    latitude = item.latitude,
                                    longitude = item.longitude
                                ))
                            }
                        }
                    } else {
                        val errorMsg = response.errorBody()?.string() ?: "Unknown error"
                        Log.e("CariDonor", "❌ Database search API failed! Code: ${response.code()}, Error: $errorMsg")
                    }
                    
                    val finalSuggestions = mutableListOf<LocationSuggestion>()
                    finalSuggestions.addAll(dbSuggestions)
                    
                    // TIER 2: Geocoder fallback jika database kurang hasil
                    if (finalSuggestions.size < 3) {
                        Log.i("CariDonor", "🌐 Geocoder fallback diaktifkan (baru ada ${finalSuggestions.size} hasil)")
                        val geocoderSuggestions = fetchGeocoderLocationsIO(cleanQuery)
                        
                        geocoderSuggestions.forEach { item ->
                            val isDuplicate = finalSuggestions.any { 
                                it.name.equals(item.name, ignoreCase = true)
                            }
                            if (!isDuplicate) {
                                finalSuggestions.add(item)
                            }
                        }
                    }
                    
                    // Limit total suggestions
                    if (finalSuggestions.size > 10) {
                        finalSuggestions.subList(10, finalSuggestions.size).clear()
                    }
                    
                    // Switch to Main thread to update UI safely
                    withContext(Dispatchers.Main) {
                        locationSuggestions.clear()
                        locationSuggestions.addAll(finalSuggestions)
                        
                        Log.i("CariDonor", "📋 Final Autocomplete Suggestions: ${finalSuggestions.size} items")
                        finalSuggestions.forEachIndexed { index, item ->
                            Log.d("CariDonor", "   [$index] -> ${item.name} (${item.latitude}, ${item.longitude})")
                        }
                        
                        if (locationSuggestions.isNotEmpty()) {
                            suggestionAdapter.notifyDataSetChanged()
                            showSuggestions()
                        } else {
                            hideSuggestions()
                        }
                    }
                } catch (e: Exception) {
                    Log.w("CariDonor", "Search error: ${e.message}")
                    // Fallback to Geocoder on error
                    val geocoderSuggestions = fetchGeocoderLocationsIO(cleanQuery)
                    withContext(Dispatchers.Main) {
                        locationSuggestions.clear()
                        geocoderSuggestions.forEach { item ->
                            val isDuplicate = locationSuggestions.any { 
                                it.name.equals(item.name, ignoreCase = true)
                            }
                            if (!isDuplicate) {
                                locationSuggestions.add(item)
                            }
                        }
                        if (locationSuggestions.isNotEmpty()) {
                            suggestionAdapter.notifyDataSetChanged()
                            showSuggestions()
                        } else {
                            hideSuggestions()
                        }
                    }
                }
            }
        } catch (e: Exception) {
            e.printStackTrace()
            hideSuggestions()
        }
    }
    
    /**
     * Helper: Fetch from Geocoder (OPTIMIZED untuk POI discovery) - RUNS ENTIRELY ON BACKGROUND THREAD (IO)
     */
    private fun fetchGeocoderLocationsIO(query: String): List<LocationSuggestion> {
        val resultList = mutableListOf<LocationSuggestion>()
        try {
            val geocoder = Geocoder(requireContext(), Locale.getDefault())
            
            // Ekstrak kata kunci pencarian yang signifikan untuk validasi relevansi (Significant Keyword Relevance Matcher)
            val stopWords = setOf("kendari", "kota", "jalan", "jl", "sultra", "sulawesi", "tenggara", "indonesia")
            val queryWords = query.lowercase(Locale.getDefault())
                .split(Regex("[\\s,.-]+"))
                .filter { it.isNotEmpty() && !stopWords.contains(it) }
            
            // Definisikan sinonim medis
            val medicalSynonyms = mapOf(
                "rs" to setOf("rs", "rsu", "rsud", "rumah", "sakit", "rumahsakit"),
                "rsu" to setOf("rs", "rsu", "rsud", "rumah", "sakit", "rumahsakit"),
                "rsud" to setOf("rs", "rsu", "rsud", "rumah", "sakit", "rumahsakit"),
                "rumah" to setOf("rs", "rsu", "rsud", "rumah", "sakit", "rumahsakit"),
                "sakit" to setOf("rs", "rsu", "rsud", "rumah", "sakit", "rumahsakit"),
                "rumahsakit" to setOf("rs", "rsu", "rsud", "rumah", "sakit", "rumahsakit"),
                "2" to setOf("2", "ii", "dua"),
                "ii" to setOf("2", "ii", "dua"),
                "dua" to setOf("2", "ii", "dua"),
                "1" to setOf("1", "i", "satu"),
                "i" to setOf("1", "i", "satu"),
                "satu" to setOf("1", "i", "satu")
            )
            
            val matchTerms = mutableSetOf<String>()
            queryWords.forEach { word ->
                matchTerms.add(word)
                medicalSynonyms[word]?.let { synonyms ->
                    matchTerms.addAll(synonyms)
                }
            }
            
            Log.i("CariDonor", "🔍 [Significant Keyword Matcher] Keywords extracted: $queryWords | Match terms: $matchTerms")
            
            // OPTIMIZED: Lebih banyak variasi query untuk coverage lebih baik
            val searchQueries = listOf(
                query,                                          // Query asli
                "$query, Kendari",                              // Dengan kota
                "$query, Kendari, Sulawesi Tenggara",          // Dengan provinsi
                "$query Kendari",                               // Tanpa koma
                "$query, Kota Kendari"                          // Dengan "Kota"
            )
            
            val allResults = mutableListOf<android.location.Address>()
            
            searchQueries.forEach { searchQuery ->
                try {
                    // OPTIMIZED: Increase dari 15 ke 50 untuk lebih banyak POI
                    val hasil = geocoder.getFromLocationName(searchQuery, 50)
                    if (hasil != null) {
                        allResults.addAll(hasil)
                    }
                } catch (e: Exception) {
                    // Continue with next query
                }
            }

            if (allResults.isNotEmpty()) {
                Log.d("CariDonor", "🌐 Geocoder raw results count: ${allResults.size}")
                // Process dan filter hasil
                allResults.forEach { address ->
                    // Filter: Prioritaskan lokasi di Indonesia
                    val countryName = address.countryName ?: ""
                    
                    val isIndonesia = countryName.contains("Indonesia", ignoreCase = true) || countryName.isEmpty()
                    
                    if (!isIndonesia) {
                        Log.d("CariDonor", "❌ Membuang hasil di luar Indonesia: '${address.getAddressLine(0)}'")
                        return@forEach
                    }
                    
                    // OPTIMIZED: PRIORITAS POI (feature name) di atas street name
                    val locationName = when {
                        // PRIORITAS 1: Feature Name (POI seperti "RS Bahteramas", "Apotek K24")
                        !address.featureName.isNullOrEmpty() &&
                        address.featureName.length > 2 &&
                        !address.featureName.matches(Regex("^\\d+$")) &&  // Bukan pure number
                        !address.featureName.matches(Regex("^[\\d\\s,.-]+$"))  // Bukan coordinate/address number
                        -> address.featureName
                        
                        // PRIORITAS 2: Premises (nama gedung/tempat)
                        !address.premises.isNullOrEmpty() &&
                        address.premises.length > 2 &&
                        !address.premises.matches(Regex("^\\d+$"))
                        -> address.premises
                        
                        // PRIORITAS 3: Jalan (untuk jika POI tidak ada)
                        !address.thoroughfare.isNullOrEmpty() && 
                        address.thoroughfare.contains("Jl", ignoreCase = true)
                        -> address.thoroughfare
                        
                        // PRIORITAS 4: SubLocality (kelurahan/kecamatan)
                        !address.subLocality.isNullOrEmpty()
                        -> address.subLocality
                        
                        // PRIORITAS 5: Locality (kota)
                        !address.locality.isNullOrEmpty()
                        -> address.locality
                        
                        else -> null
                    }
                    
                    if (locationName == null || locationName.length < 2) {
                        Log.d("CariDonor", "❌ Membuang hasil karena nama lokasi null/terlalu pendek: '${address.getAddressLine(0)}'")
                        return@forEach
                    }
                    
                    // 1. ELIMINASI PLUS CODE SECARA MUTLAK
                    if (locationName.contains("+") || (address.featureName != null && address.featureName.contains("+"))) {
                        Log.i("CariDonor", "❌ Membuang Plus Code: '$locationName' (Feature: ${address.featureName})")
                        return@forEach
                    }
                    
                    // 2. VALIDASI RELEVANSI KATA KUNCI (SIGNIFICANT KEYWORD RELEVANCE MATCHER)
                    if (queryWords.isNotEmpty()) {
                        val targetText = "${locationName.lowercase(Locale.getDefault())} ${address.getAddressLine(0)?.lowercase(Locale.getDefault()) ?: ""}"
                        val hasMatch = matchTerms.any { term ->
                            targetText.contains(term)
                        }
                        
                        if (!hasMatch) {
                            Log.i("CariDonor", "❌ Membuang hasil tidak relevan: '$locationName' | Alamat: '${address.getAddressLine(0)}' (Tidak cocok kata kunci: $matchTerms)")
                            return@forEach
                        }
                    }
                    
                    // Build alamat lengkap seperti Google Maps
                    val addressParts = mutableListOf<String>()
                    
                    // Tambahkan komponen alamat secara bertahap
                    if (!address.thoroughfare.isNullOrEmpty() && 
                        !address.thoroughfare.equals(locationName, ignoreCase = true)) {
                        addressParts.add(address.thoroughfare)
                    }
                    
                    if (!address.subLocality.isNullOrEmpty() && 
                        !address.subLocality.equals(locationName, ignoreCase = true)) {
                        addressParts.add(address.subLocality)
                    }
                    
                    // Selalu tambahkan Kendari jika belum ada
                    if (!addressParts.any { it.contains("Kendari", ignoreCase = true) }) {
                        addressParts.add("Kendari")
                    }
                    
                    val fullAddress = if (addressParts.isEmpty()) {
                        "$locationName, Kendari"
                    } else {
                        addressParts.joinToString(", ")
                    }
                    
                    var displayCity = address.locality ?: address.subAdminArea ?: "Kendari"
                    if (displayCity.equals("Kendari", ignoreCase = true)) {
                        displayCity = "Kota Kendari"
                    }
                    val displayDistrict = address.subLocality ?: ""
                    val formattedName = if (displayDistrict.isNotEmpty()) "$locationName — $displayCity, $displayDistrict" else "$locationName — $displayCity"
                    
                    // Skip duplikasi
                    val isDuplicate = resultList.any { 
                        it.name.equals(formattedName, ignoreCase = true)
                    }
                    if (isDuplicate) return@forEach
                    
                    val suggestion = LocationSuggestion(
                        name = formattedName,
                        address = fullAddress,
                        latitude = address.latitude,
                        longitude = address.longitude
                    )
                    
                    Log.i("CariDonor", "✅ Mempertahankan Geocoder fallback valid: '$formattedName' | Lat/Lng: ${address.latitude}/${address.longitude}")
                    resultList.add(suggestion)
                }
            }
        } catch (e: Exception) {
            Log.w("CariDonor", "Geocoder error: ${e.message}")
        }
        return resultList
    }

    /**
     * Tambahkan lokasi populer di Kendari yang match dengan query
     * NOTE: List dikosongkan agar 100% rely on Geocoder untuk POI discovery
     */
    private fun addPopularKendariLocations(query: String) {
        // Popular locations list dikosongkan
        // Semua POI (RS, Mall, Apotek, dll) akan dicari via Geocoder
        val popularLocations = listOf<LocationSuggestion>()

        // Filter berdasarkan query dengan partial matching yang lebih baik
        val filtered = if (query.isEmpty() || query.length < 2) {
            popularLocations.take(7) // Kosong
        } else {
            popularLocations.filter { location ->
                val normalizedQuery = query.lowercase().trim()
                val normalizedName = location.name.lowercase()
                val normalizedAddress = location.address.lowercase()
                
                val queryWords = normalizedQuery.split(" ").filter { it.isNotEmpty() }
                
                queryWords.all { word ->
                    normalizedName.contains(word) || normalizedAddress.contains(word)
                } || normalizedName.contains(normalizedQuery) || normalizedAddress.contains(normalizedQuery)
            }.take(7)
        }

        locationSuggestions.addAll(filtered)
    }

    /**
     * Menampilkan suggestions RecyclerView
     */
    private fun showSuggestions() {
        if (locationSuggestions.isNotEmpty()) {
            binding.cardSuggestions.visibility = View.VISIBLE
        }
    }

    /**
     * Menyembunyikan suggestions RecyclerView
     */
    private fun hideSuggestions() {
        binding.cardSuggestions.visibility = View.GONE
    }

    /**
     * Handler ketika user memilih salah satu suggestion
     */
    private fun onSuggestionSelected(suggestion: LocationSuggestion) {
        // Logging data latitude dan longitude lokasi terpilih
        Log.i("CariDonor", "========== REKOMENDASI TERPILIH ==========")
        Log.i("CariDonor", "Nama Saran Terpilih: '${suggestion.name}'")
        Log.i("CariDonor", "Koordinat Terpilih: latitude=${suggestion.latitude}, longitude=${suggestion.longitude}")
        Log.i("CariDonor", "Alamat Terpilih: '${suggestion.address}'")

        // Update EditText dengan nama lokasi yang dipilih
        isProgrammaticChange = true
        binding.etSearchLocation.setText(suggestion.name)
        isProgrammaticChange = false
        lastSelectedSuggestionName = suggestion.name

        // Sembunyikan suggestions
        hideSuggestions()

        // Clear keyboard
        val imm = requireContext().getSystemService(android.content.Context.INPUT_METHOD_SERVICE) as android.view.inputmethod.InputMethodManager
        imm.hideSoftInputFromWindow(binding.etSearchLocation.windowToken, 0)

        // Tampilkan lokasi di peta
        val latLng = LatLng(suggestion.latitude, suggestion.longitude)

        if (::gMap.isInitialized) {
            gMap.clear()
            gMap.addMarker(
                MarkerOptions()
                    .position(latLng)
                    .title(suggestion.name)
                    .snippet(suggestion.address)
            )
            gMap.animateCamera(
                CameraUpdateFactory.newLatLngZoom(latLng, 15f),
                1000,
                null
            )
        }

        // Update UI dengan lokasi yang dipilih
        binding.tvLocationName.text = suggestion.address
        lokasiTerpilih = suggestion.address

        // Simpan koordinat tujuan
        destinationLat = suggestion.latitude
        destinationLng = suggestion.longitude

        Toast.makeText(
            requireContext(),
            "Lokasi dipilih: ${suggestion.name}",
            Toast.LENGTH_SHORT
        ).show()
    }

    private fun getCleanQuery(query: String): String {
        return when {
            query.contains(" — ") -> query.split(" — ")[0].trim()
            query.contains(" - ") -> query.split(" - ")[0].trim()
            else -> query.trim()
        }
    }
}
