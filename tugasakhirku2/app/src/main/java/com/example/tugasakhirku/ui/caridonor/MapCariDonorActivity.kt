package com.example.tugasakhirku.ui.caridonor

import android.Manifest
import android.animation.ValueAnimator
import android.annotation.SuppressLint
import android.content.pm.PackageManager
import android.os.Bundle
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.lifecycle.lifecycleScope
import com.example.tugasakhirku.R
import com.example.tugasakhirku.models.RouteCoordinate
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.routing.findNearestNodeCode
import com.google.android.gms.location.*
import com.google.android.gms.maps.*
import com.google.android.gms.maps.model.*
import kotlinx.coroutines.launch
import kotlin.math.*

class MapCariDonorActivity : AppCompatActivity(), OnMapReadyCallback {

    private lateinit var mapView: MapView
    private lateinit var googleMap: GoogleMap
    private lateinit var fusedLocationClient: FusedLocationProviderClient
    private lateinit var locationCallback: LocationCallback
    private var locationListener: android.location.LocationListener? = null

    private var donorMarker: Marker? = null
    private var routeCoords: List<RouteCoordinate> = emptyList()

    private var endNodeCode = "N0000001" // tujuan (RS / pasien) default
    private var requesterLat: Double? = null
    private var requesterLng: Double? = null

    // Route data
    private var alternativeRoutes: List<com.example.tugasakhirku.models.AlternativeRoute> = emptyList()
    private var currentRouteIndex = 0
    private var routePolylines: MutableList<Polyline> = mutableListOf()
    private var isRequesterMode: Boolean = true

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        val isRequester = intent.getBooleanExtra("is_requester", true)
        isRequesterMode = isRequester

        if (isRequester) {
            setContentView(R.layout.activity_mapcaridonor)
        } else {
            setContentView(R.layout.activity_mapcaridonor_donor)
        }

        mapView = findViewById(R.id.mapView)
        mapView.onCreate(savedInstanceState)
        mapView.getMapAsync(this)

        fusedLocationClient = LocationServices.getFusedLocationProviderClient(this)

        android.util.Log.d("MapCariDonor", "🔍 [Step 1] Reading Intent Extras")
        val reqLatDouble = intent.getDoubleExtra("requester_lat", 0.0)
        val reqLngDouble = intent.getDoubleExtra("requester_lng", 0.0)
        android.util.Log.d("MapCariDonor", "   -> Double Extra: lat=$reqLatDouble, lng=$reqLngDouble")
        
        if (reqLatDouble != 0.0 && reqLngDouble != 0.0) {
            requesterLat = reqLatDouble
            requesterLng = reqLngDouble
            android.util.Log.d("MapCariDonor", "   -> SUCCESS using Double Extras")
        } else {
            val latStr = intent.getStringExtra("latitude")
            val lngStr = intent.getStringExtra("longitude")
            android.util.Log.d("MapCariDonor", "   -> String Extra fallback: lat='$latStr', lng='$lngStr'")
            if (!latStr.isNullOrEmpty() && !lngStr.isNullOrEmpty()) {
                requesterLat = latStr.toDoubleOrNull()
                requesterLng = lngStr.toDoubleOrNull()
                android.util.Log.d("MapCariDonor", "   -> SUCCESS using String Extras parsed: lat=$requesterLat, lng=$requesterLng")
            } else {
                android.util.Log.w("MapCariDonor", "   -> FAILED! No valid coordinates found in Intent!")
            }
        }

        val requesterName = intent.getStringExtra("requester_name") ?: "Seseorang"
        val bloodType = intent.getStringExtra("blood_type") ?: "Tidak tersedia"
        val contact = intent.getStringExtra("contact") ?: "Tidak tersedia"
        val locationStr = intent.getStringExtra("location") ?: "-"

        if (isRequester) {
            // UI untuk Pemohon (activity_mapcaridonor.xml)
            val donorName = intent.getStringExtra("donor_name") ?: requesterName
            findViewById<TextView>(R.id.tv_donor_name)?.text = "Nama Pendonor : $donorName"
            findViewById<TextView>(R.id.tv_blood_type)?.text = "Gol Darah : $bloodType"
            findViewById<TextView>(R.id.tv_contact_number)?.text = "Nomor kontak : $contact"
        } else {
            // UI untuk Pendonor (activity_mapcaridonor_donor.xml)
            findViewById<TextView>(R.id.tv_requester_name)?.text = requesterName
            findViewById<TextView>(R.id.tv_location_info)?.text = "Lokasi: $locationStr"
            
            findViewById<android.view.View>(R.id.btn_cannot_donate)?.setOnClickListener {
                finish() // Tutup map jika tidak bisa
            }
            findViewById<android.view.View>(R.id.btn_finish_donate)?.setOnClickListener {
                finish() // Kembali jika sudah selesai
            }
            
            // Inisialisasi BottomSheetBehavior
            val bottomCard = findViewById<android.view.View>(R.id.donor_bottom_card)
            if (bottomCard != null) {
                try {
                    val behavior = com.google.android.material.bottomsheet.BottomSheetBehavior.from(bottomCard)
                    behavior.state = com.google.android.material.bottomsheet.BottomSheetBehavior.STATE_COLLAPSED
                } catch (e: Exception) {
                    android.util.Log.e("MapCariDonor", "Gagal inisialisasi BottomSheet: ${e.message}")
                }
            }
        }
    }

    // ================= MAP =================

    @SuppressLint("MissingPermission")
    override fun onMapReady(map: GoogleMap) {
        googleMap = map
        googleMap.uiSettings.isZoomControlsEnabled = true
        addDestinationMarkerIfNeeded()

        if (!hasLocationPermission()) {
            requestLocationPermission()
            return
        }

        val isEmulator = android.os.Build.FINGERPRINT.contains("generic") || android.os.Build.MODEL.contains("Emulator")
        if (isEmulator) {
            android.util.Log.d("MapCariDonor", "🔍 [Step 2] Requesting user location (EMULATOR BYPASS)")
            val locationManager = getSystemService(android.content.Context.LOCATION_SERVICE) as android.location.LocationManager
            if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.R) {
                locationManager.getCurrentLocation(
                    android.location.LocationManager.GPS_PROVIDER,
                    null,
                    androidx.core.content.ContextCompat.getMainExecutor(this)
                ) { loc ->
                    handleLocationFound(loc)
                }
            } else {
                val loc = locationManager.getLastKnownLocation(android.location.LocationManager.GPS_PROVIDER)
                handleLocationFound(loc)
            }
        } else {
            android.util.Log.d("MapCariDonor", "🔍 [Step 2] Requesting user location (getCurrentLocation High Accuracy)")
            fusedLocationClient.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, null).addOnSuccessListener { loc ->
                handleLocationFound(loc)
            }
        }
    }

    private fun handleLocationFound(loc: android.location.Location?) {
        if (loc == null) {
            android.util.Log.e("MapCariDonor", "❌ loc == null! GPS off or permission denied?")
            toast("Lokasi tidak ditemukan. Pastikan GPS aktif.")
            return
        }
        android.util.Log.d("MapCariDonor", "   -> SUCCESS User location found: lat=${loc.latitude}, lng=${loc.longitude}")

        if (isRequesterMode) {
            // Pemohon hanya memantau rute dan lokasi pendonor dari API
            startRequesterPolling()
        } else {
            // Pendonor mencari rute dan membagikan lokasinya
            if (requesterLat == null || requesterLng == null) {
                toast("Lokasi tujuan tidak valid")
                return
            }
            loadAlternativeRoutes(loc.latitude, loc.longitude)
            startRealtimeTracking()
        }
    }

    // ================= SINKRONISASI PEMOHON (REQUESTER) =================

    private var pollingJob: kotlinx.coroutines.Job? = null
    private var currentRoutePolyline: String? = null

    private fun startRequesterPolling() {
        val prefs = com.example.tugasakhirku.data.Prefs(this)
        val token = prefs.getToken() ?: return
        val reqId = intent.getIntExtra("request_id", -1)
        if (reqId == -1) return
        
        // Marker untuk lokasi donor
        if (donorMarker == null) {
            val initialDonorLat = intent.getDoubleExtra("donor_lat", 0.0)
            val initialDonorLng = intent.getDoubleExtra("donor_lng", 0.0)
            if (initialDonorLat != 0.0) {
                donorMarker = googleMap.addMarker(
                    MarkerOptions()
                        .position(LatLng(initialDonorLat, initialDonorLng))
                        .title("Pendonor")
                        .flat(true)
                        .icon(if (isRequesterMode) BitmapDescriptorFactory.defaultMarker(BitmapDescriptorFactory.HUE_RED) else createUserMarker())
                )
            }
        }
        
        // Marker untuk lokasi tujuan (pemohon)
        if (requesterLat != null && requesterLng != null) {
            googleMap.addMarker(
                MarkerOptions()
                    .position(LatLng(requesterLat!!, requesterLng!!))
                    .title("Tujuan")
                    .icon(createUserMarker())
            )
        }

        android.util.Log.d("RouteForensic", "[Requester] Memulai polling sinkronisasi rute. RequestID: $reqId")
        pollingJob = lifecycleScope.launch {
            while (true) {
                try {
                    val response = kotlinx.coroutines.withContext(kotlinx.coroutines.Dispatchers.IO) {
                        ApiClient.apiService.getDonationRequest(reqId, "Bearer $token").execute()
                    }
                    if (response.isSuccessful && response.body()?.status == true) {
                        val data = response.body()?.data
                        android.util.Log.d("RouteForensic", "[Requester] Data API masuk. donorRouteAvailable (polyline exists): ${!data?.route_polyline.isNullOrEmpty()}")
                        if (data?.donor_lat != null && data.donor_lng != null) {
                            val donorLatLng = LatLng(data.donor_lat, data.donor_lng)
                            if (donorMarker != null) {
                                animateMarkerSmooth(donorMarker!!, donorLatLng)
                            } else {
                                donorMarker = googleMap.addMarker(
                                    MarkerOptions()
                                        .position(donorLatLng)
                                        .title("Pendonor")
                                        .flat(true)
                                        .icon(BitmapDescriptorFactory.defaultMarker(BitmapDescriptorFactory.HUE_RED))
                                )
                            }
                            
                            // Render polyline jika berbeda dari sebelumnya
                            if (data.route_polyline != currentRoutePolyline) {
                                currentRoutePolyline = data.route_polyline
                                
                                // Bersihkan rute lama
                                routePolylines.forEach { it.remove() }
                                routePolylines.clear()
                                routeCoords = emptyList()
                                
                                if (!data.route_polyline.isNullOrEmpty()) {
                                    try {
                                        android.util.Log.d("RouteForensic", "[Requester] Parse polyline berukuran: ${data.route_polyline.length} chars")
                                        val gson = com.google.gson.Gson()
                                        val type = object : com.google.gson.reflect.TypeToken<List<RouteCoordinate>>() {}.type
                                        val coords: List<RouteCoordinate> = gson.fromJson(data.route_polyline, type)
                                        android.util.Log.d("RouteForensic", "[Requester] Parse sukses. polylinePointsCount = ${coords.size}")
                                        
                                        if (coords.isNotEmpty()) {
                                            val polyline = googleMap.addPolyline(
                                                PolylineOptions()
                                                    .addAll(coords.map { LatLng(it.lat, it.lng) })
                                                    .width(14f)
                                                    .color(android.graphics.Color.parseColor("#D32F2F"))
                                                    .geodesic(true)
                                                    .clickable(false)
                                            )
                                            routePolylines.add(polyline)
                                            routeCoords = coords
                                            zoomToFitRoute(donorLatLng.latitude, donorLatLng.longitude, requesterLat!!, requesterLng!!, coords)
                                        }
                                    } catch (e: Exception) {
                                        android.util.Log.e("MapCariDonor", "Gagal parse polyline pemohon: ${e.message}")
                                    }
                                } else {
                                    // Tunggu route donor tersedia
                                    findViewById<TextView>(R.id.tv_eta_requester)?.text = "Menunggu rute donor..."
                                }
                            }
                            
                            // Update jarak & waktu real-time
                            if (routeCoords.isNotEmpty()) {
                                updateEtaRealtime(donorLatLng)
                            }
                        }
                    }
                } catch (e: Exception) {
                    android.util.Log.e("MapCariDonor", "Polling error: ${e.message}")
                }
                kotlinx.coroutines.delay(5000)
            }
        }
    }

    // ================= ROUTE =================

    private fun loadAlternativeRoutes(userLat: Double, userLng: Double) {
        val destLat = requesterLat ?: return
        val destLng = requesterLng ?: return

        lifecycleScope.launch {
            try {
                // Tambahkan marker tujuan
                googleMap.addMarker(
                    MarkerOptions()
                        .position(LatLng(destLat, destLng))
                        .title("Tujuan")
                        .icon(BitmapDescriptorFactory.defaultMarker(BitmapDescriptorFactory.HUE_RED))
                )

                val straightLineDistance = com.example.tugasakhirku.routing.haversineMeters(
                    userLat, userLng, destLat, destLng
                )
                
                if (straightLineDistance < 15000) {
                    toast("Menghitung rute alternatif...")
                    try {
                        val response = ApiClient.apiService.getAlternativeRoutes(
                            startLat = userLat,
                            startLng = userLng,
                            endLat = destLat,
                            endLng = destLng,
                            count = 2
                        )

                        if (response.routes.isNotEmpty()) {
                            alternativeRoutes = response.routes
                            currentRouteIndex = 0
                            displayRoute(currentRouteIndex, userLat, userLng, destLat, destLng)

                            if (alternativeRoutes.size > 1) {
                                toast("Tap rute abu-abu di peta untuk ganti rute")
                            }
                            return@launch
                        }
                    } catch (altError: Exception) {
                        android.util.Log.w("MapCariDonor", "Alternative routes failed, falling back: ${altError.message}")
                    }
                } else {
                    toast("Menggunakan rute tunggal (jarak jauh)...")
                }

                // Fallback: single route API
                try {
                    val singleRoute = ApiClient.apiService.getRouteByCoordinates(
                        startLat = userLat,
                        startLng = userLng,
                        endLat = destLat,
                        endLng = destLng
                    )

                    if (singleRoute.coordinates.isNotEmpty()) {
                        alternativeRoutes = listOf(
                            com.example.tugasakhirku.models.AlternativeRoute(
                                route_index = 0,
                                distance_m = singleRoute.distance_m,
                                path = singleRoute.path,
                                coordinates = singleRoute.coordinates
                            )
                        )
                        currentRouteIndex = 0
                        displayRoute(currentRouteIndex, userLat, userLng, destLat, destLng)
                    } else {
                        drawFallbackRoute(userLat, userLng, destLat, destLng)
                    }
                } catch (e: Exception) {
                    android.util.Log.w("MapCariDonor", "Single route also failed: ${e.message}")
                    drawFallbackRoute(userLat, userLng, destLat, destLng)
                }

            } catch (e: Exception) {
                android.util.Log.e("MapCariDonor", "Failed to load routes", e)
                toast("Gagal memuat rute: ${e.message}")
                drawFallbackRoute(userLat, userLng, destLat, destLng)
            }
        }
    }

    private fun displayRoute(index: Int, userLat: Double, userLng: Double, destLat: Double, destLng: Double) {
        if (index >= alternativeRoutes.size) return
        if (!::googleMap.isInitialized) return

        val route = alternativeRoutes[index]
        
        routeCoords = route.coordinates // Simpan untuk tracking realtime
        routePolylines.forEach { it.remove() }
        routePolylines.clear()

        // Draw non-selected routes (behind)
        for (i in alternativeRoutes.indices) {
            if (i == index) continue
            val altRoute = alternativeRoutes[i]
            val polyline = googleMap.addPolyline(
                PolylineOptions()
                    .addAll(altRoute.coordinates.map { LatLng(it.lat, it.lng) })
                    .width(10f)
                    .color(android.graphics.Color.parseColor("#80999999"))
                    .geodesic(true)
                    .clickable(!isRequesterMode)
            )
            polyline.tag = i
            routePolylines.add(polyline)
        }

        // Draw selected route on top
        val color = when (index) {
            0 -> android.graphics.Color.parseColor("#D32F2F") // Merah untuk Donor Utama
            1 -> android.graphics.Color.parseColor("#2196F3") // Biru untuk alternatif
            2 -> android.graphics.Color.parseColor("#FF9800")
            else -> android.graphics.Color.GRAY
        }

        val points = route.coordinates.map { LatLng(it.lat, it.lng) }

        val shadowPolyline = googleMap.addPolyline(
            PolylineOptions()
                .addAll(points)
                .width(14f)
                .color(android.graphics.Color.parseColor("#44000000"))
                .geodesic(true)
                .startCap(com.google.android.gms.maps.model.RoundCap())
                .endCap(com.google.android.gms.maps.model.RoundCap())
                .jointType(com.google.android.gms.maps.model.JointType.ROUND)
                .clickable(false)
        )
        routePolylines.add(shadowPolyline)

        val whitePolyline = googleMap.addPolyline(
            PolylineOptions()
                .addAll(points)
                .width(12f)
                .color(android.graphics.Color.WHITE)
                .geodesic(true)
                .startCap(com.google.android.gms.maps.model.RoundCap())
                .endCap(com.google.android.gms.maps.model.RoundCap())
                .jointType(com.google.android.gms.maps.model.JointType.ROUND)
                .clickable(false)
        )
        routePolylines.add(whitePolyline)

        val selectedPolyline = googleMap.addPolyline(
            PolylineOptions()
                .addAll(points)
                .width(8f)
                .color(color)
                .geodesic(true)
                .startCap(com.google.android.gms.maps.model.RoundCap())
                .endCap(com.google.android.gms.maps.model.RoundCap())
                .jointType(com.google.android.gms.maps.model.JointType.ROUND)
                .clickable(!isRequesterMode)
        )
        selectedPolyline.tag = index
        routePolylines.add(selectedPolyline)

        if (!isRequesterMode) {
            googleMap.setOnPolylineClickListener { clickedPolyline ->
                val clickedIndex = clickedPolyline.tag as? Int ?: return@setOnPolylineClickListener
                if (clickedIndex != currentRouteIndex) {
                    currentRouteIndex = clickedIndex
                    displayRoute(currentRouteIndex, userLat, userLng, destLat, destLng)
                }
            }
            // Sinkronisasi rute pilihan ke backend
            android.util.Log.d("RouteForensic", "[Donor] Push rute. routeCountDonor: ${alternativeRoutes.size}, selectedRouteIndex: $index, polylinePointsCount: ${route.coordinates.size}")
            pushDonorLocation(userLat, userLng, route.coordinates)
        }

        // Hitung jarak final
        val startStitchDist = if (route.coordinates.isNotEmpty()) {
            com.example.tugasakhirku.routing.haversineMeters(userLat, userLng, route.coordinates.first().lat, route.coordinates.first().lng)
        } else 0.0
        
        val endStitchDist = if (route.coordinates.isNotEmpty()) {
            com.example.tugasakhirku.routing.haversineMeters(route.coordinates.last().lat, route.coordinates.last().lng, destLat, destLng)
        } else 0.0
        
        val totalDistanceM = route.distance_m + startStitchDist + endStitchDist
        val distanceKm = totalDistanceM / 1000.0
        val etaMinutes = calculateEtaMinutes(totalDistanceM)
        
        showRouteInfo(distanceKm, etaMinutes, index)
        zoomToFitRoute(userLat, userLng, destLat, destLng, route.coordinates, totalDistanceM)
    }

    private fun drawFallbackRoute(userLat: Double, userLng: Double, destLat: Double, destLng: Double) {
        googleMap.addPolyline(
            PolylineOptions()
                .add(LatLng(userLat, userLng), LatLng(destLat, destLng))
                .color(android.graphics.Color.RED)
                .width(8f)
                .geodesic(true)
                .startCap(com.google.android.gms.maps.model.RoundCap())
                .endCap(com.google.android.gms.maps.model.RoundCap())
                .jointType(com.google.android.gms.maps.model.JointType.ROUND)
        )

        val results = FloatArray(1)
        android.location.Location.distanceBetween(
            userLat, userLng, destLat, destLng, results
        )
        val distanceKm = results[0] / 1000.0
        val etaMinutes = calculateEtaMinutes(results[0].toDouble())
        showRouteInfo(distanceKm, etaMinutes, -1)
        
        zoomToFitRoute(userLat, userLng, destLat, destLng, emptyList(), results[0].toDouble())
    }

    private fun zoomToFitRoute(userLat: Double, userLng: Double, destLat: Double, destLng: Double, coords: List<RouteCoordinate>, distanceMeters: Double = 5000.0) {
        val builder = com.google.android.gms.maps.model.LatLngBounds.Builder()
        builder.include(LatLng(userLat, userLng))
        builder.include(LatLng(destLat, destLng))
        coords.forEach { builder.include(LatLng(it.lat, it.lng)) }
        
        val padding = if (distanceMeters < 1000) 100 else if (distanceMeters < 5000) 150 else 180
        
        try {
            googleMap.animateCamera(com.google.android.gms.maps.CameraUpdateFactory.newLatLngBounds(builder.build(), padding))
        } catch (e: Exception) {
            googleMap.animateCamera(com.google.android.gms.maps.CameraUpdateFactory.newLatLngZoom(LatLng(userLat, userLng), 15f))
        }
    }

    // ================= REALTIME GPS =================

    @SuppressLint("MissingPermission")
    private fun startRealtimeTracking() {
        val isEmulator = android.os.Build.FINGERPRINT.contains("generic") || android.os.Build.MODEL.contains("Emulator")

        if (isEmulator) {
            val locationManager = getSystemService(android.content.Context.LOCATION_SERVICE) as android.location.LocationManager
            
            locationListener = object : android.location.LocationListener {
                override fun onLocationChanged(loc: android.location.Location) {
                    handleRealtimeLocationUpdate(LatLng(loc.latitude, loc.longitude))
                }
                override fun onStatusChanged(provider: String?, status: Int, extras: Bundle?) {}
                override fun onProviderEnabled(provider: String) {}
                override fun onProviderDisabled(provider: String) {}
            }
            
            locationManager.requestLocationUpdates(
                android.location.LocationManager.GPS_PROVIDER,
                3000L,
                5f,
                locationListener!!
            )
        } else {
            val request = LocationRequest.Builder(
                Priority.PRIORITY_HIGH_ACCURACY,
                3000
            ).setMinUpdateDistanceMeters(5f).build()

            locationCallback = object : LocationCallback() {
                override fun onLocationResult(result: LocationResult) {
                    val loc = result.lastLocation ?: return
                    handleRealtimeLocationUpdate(LatLng(loc.latitude, loc.longitude))
                }
            }

            fusedLocationClient.requestLocationUpdates(
                request,
                locationCallback,
                mainLooper
            )
        }
    }

    private fun handleRealtimeLocationUpdate(newLatLng: LatLng) {
        if (donorMarker == null) {
            donorMarker = googleMap.addMarker(
                MarkerOptions()
                    .position(newLatLng)
                    .title("Pendonor")
                    .flat(true)
                    .icon(if (isRequesterMode) BitmapDescriptorFactory.defaultMarker(BitmapDescriptorFactory.HUE_RED) else createUserMarker())
            )
        } else {
            animateMarkerSmooth(donorMarker!!, newLatLng)
        }

        updateEtaRealtime(newLatLng)
        
        if (!isRequesterMode) {
            pushDonorLocation(newLatLng.latitude, newLatLng.longitude, null)
        }
    }

    private fun pushDonorLocation(lat: Double, lng: Double, newCoordinates: List<RouteCoordinate>?) {
        val prefs = com.example.tugasakhirku.data.Prefs(this)
        val token = prefs.getToken() ?: return
        val reqId = intent.getIntExtra("request_id", -1)
        if (reqId == -1) return
        
        val polylineStr = if (newCoordinates != null) {
            com.google.gson.Gson().toJson(newCoordinates)
        } else null
        
        android.util.Log.d("RouteForensic", "[Donor] API pushDonorLocation berjalan. route_polyline exist: ${polylineStr != null}, chars: ${polylineStr?.length ?: 0}")
        
        val req = com.example.tugasakhirku.network.UpdateLocationRequest(lat, lng, polylineStr)
        ApiClient.apiService.updateDonorLocation("Bearer $token", reqId, req)
            .enqueue(object : retrofit2.Callback<com.example.tugasakhirku.network.ApiResponse<Unit>> {
                override fun onResponse(
                    call: retrofit2.Call<com.example.tugasakhirku.network.ApiResponse<Unit>>,
                    response: retrofit2.Response<com.example.tugasakhirku.network.ApiResponse<Unit>>
                ) {}
                override fun onFailure(call: retrofit2.Call<com.example.tugasakhirku.network.ApiResponse<Unit>>, t: Throwable) {}
            })
    }

    // ================= ETA =================

    private fun updateEtaRealtime(current: LatLng) {
        if (routeCoords.isEmpty()) return

        val remaining = calculateRemainingDistance(current, routeCoords)
        val km = remaining / 1000.0
        val eta = calculateEtaMinutes(remaining)

        showRouteInfo(km, eta)
    }

    private fun calculateRemainingDistance(
        current: LatLng,
        coords: List<RouteCoordinate>
    ): Double {
        var distance = 0.0
        var prev = current

        coords.forEach {
            val next = LatLng(it.lat, it.lng)
            distance += haversineMeters(
                prev.latitude, prev.longitude,
                next.latitude, next.longitude
            )
            prev = next
        }
        return distance
    }

    private fun calculateEtaMinutes(distanceMeters: Double): Int {
        val speedKmPerHour = 30.0
        return ((distanceMeters / 1000) / speedKmPerHour * 60)
            .roundToInt()
            .coerceAtLeast(1)
    }

    private fun showRouteInfo(distanceKm: Double, etaMinutes: Int, routeIndex: Int = -1) {
        if (isRequesterMode) {
            val text = String.format(java.util.Locale.getDefault(), "%.1f km • %d menit", distanceKm, etaMinutes)
            findViewById<TextView>(R.id.tv_eta_requester)?.text = text
            findViewById<TextView>(R.id.tv_donor_status)?.text = "Sedang Menuju Lokasi"
        } else {
            val routeLabel = if (alternativeRoutes.size > 1 && routeIndex >= 0) {
                "Rute ${routeIndex + 1}/${alternativeRoutes.size} • "
            } else ""
            
            val etaText = String.format(java.util.Locale.getDefault(), "Estimasi tiba: %d menit", etaMinutes)
            val distText = String.format(java.util.Locale.getDefault(), "Jarak: %s%.1f km", routeLabel, distanceKm)
            
            findViewById<TextView>(R.id.tv_eta_donor)?.text = etaText
            findViewById<TextView>(R.id.tv_distance_donor)?.text = distText
        }
    }

    // ================= ANIMATION =================

    private fun animateMarkerSmooth(marker: Marker, to: LatLng) {
        val start = marker.position
        val bearing = calculateBearing(start, to)

        val animator = ValueAnimator.ofFloat(0f, 1f)
        animator.duration = 1200
        animator.addUpdateListener {
            val v = it.animatedFraction
            val lat = (to.latitude - start.latitude) * v + start.latitude
            val lng = (to.longitude - start.longitude) * v + start.longitude
            marker.position = LatLng(lat, lng)
            marker.rotation = bearing
        }
        animator.start()
    }

    private fun calculateBearing(from: LatLng, to: LatLng): Float {
        val lat1 = Math.toRadians(from.latitude)
        val lat2 = Math.toRadians(to.latitude)
        val dLon = Math.toRadians(to.longitude - from.longitude)

        val y = sin(dLon) * cos(lat2)
        val x = cos(lat1) * sin(lat2) -
                sin(lat1) * cos(lat2) * cos(dLon)

        return ((Math.toDegrees(atan2(y, x)) + 360) % 360).toFloat()
    }

    // ================= UTIL =================

    private fun haversineMeters(
        lat1: Double, lon1: Double,
        lat2: Double, lon2: Double
    ): Double {
        val R = 6371000.0
        val dLat = Math.toRadians(lat2 - lat1)
        val dLon = Math.toRadians(lon2 - lon1)
        val a = sin(dLat / 2).pow(2) +
                cos(Math.toRadians(lat1)) *
                cos(Math.toRadians(lat2)) *
                sin(dLon / 2).pow(2)
        return 2 * R * atan2(sqrt(a), sqrt(1 - a))
    }

    private fun toast(msg: String) {
        Toast.makeText(this, msg, Toast.LENGTH_SHORT).show()
    }

    private fun hasLocationPermission(): Boolean =
        ContextCompat.checkSelfPermission(
            this, Manifest.permission.ACCESS_FINE_LOCATION
        ) == PackageManager.PERMISSION_GRANTED

    private fun requestLocationPermission() {
        ActivityCompat.requestPermissions(
            this,
            arrayOf(Manifest.permission.ACCESS_FINE_LOCATION),
            1001
        )
    }

    // ================= MAPVIEW =================

    override fun onResume() { super.onResume(); mapView.onResume() }
    override fun onPause() { super.onPause(); mapView.onPause() }

    private fun addDestinationMarkerIfNeeded() {
        if (!isRequesterMode && requesterLat != null && requesterLng != null) {
            googleMap.addMarker(
                MarkerOptions()
                    .position(LatLng(requesterLat!!, requesterLng!!))
                    .title("Tujuan")
                    .icon(BitmapDescriptorFactory.defaultMarker(BitmapDescriptorFactory.HUE_VIOLET))
            )
        }
    }

    private fun createUserMarker(): com.google.android.gms.maps.model.BitmapDescriptor {
        val size = 60
        val bitmap = android.graphics.Bitmap.createBitmap(size, size, android.graphics.Bitmap.Config.ARGB_8888)
        val canvas = android.graphics.Canvas(bitmap)
        val paint = android.graphics.Paint(android.graphics.Paint.ANTI_ALIAS_FLAG)
        
        paint.color = android.graphics.Color.parseColor("#40000000")
        canvas.drawCircle(size / 2f, size / 2f, size / 2f, paint)
        
        paint.color = android.graphics.Color.WHITE
        canvas.drawCircle(size / 2f, size / 2f, (size / 2f) - 2f, paint)
        
        paint.color = android.graphics.Color.parseColor("#4285F4")
        canvas.drawCircle(size / 2f, size / 2f, (size / 2f) - 10f, paint)
        
        return com.google.android.gms.maps.model.BitmapDescriptorFactory.fromBitmap(bitmap)
    }

    override fun onDestroy() {
        pollingJob?.cancel()
        if (::locationCallback.isInitialized) {
            fusedLocationClient.removeLocationUpdates(locationCallback)
        }
        locationListener?.let {
            val locationManager = getSystemService(android.content.Context.LOCATION_SERVICE) as android.location.LocationManager
            locationManager.removeUpdates(it)
        }
        mapView.onDestroy()
        super.onDestroy()
    }
    override fun onLowMemory() { super.onLowMemory(); mapView.onLowMemory() }
}
