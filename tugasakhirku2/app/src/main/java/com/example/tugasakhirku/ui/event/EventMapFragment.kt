package com.example.tugasakhirku.ui.event

import android.Manifest
import android.app.Dialog
import android.content.ActivityNotFoundException
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Color
import android.location.Geocoder
import android.location.Location
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.util.Log
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.view.WindowManager
import android.widget.Toast
import androidx.activity.result.contract.ActivityResultContracts
import androidx.core.content.ContextCompat
import androidx.fragment.app.DialogFragment
import com.example.tugasakhirku.R
import com.example.tugasakhirku.databinding.FragmentEventMapBinding
import com.example.tugasakhirku.models.AlternativeRoute
import com.example.tugasakhirku.models.Event
import com.example.tugasakhirku.network.ApiClient
import com.google.android.gms.location.FusedLocationProviderClient
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import com.google.android.gms.maps.CameraUpdateFactory
import com.google.android.gms.maps.GoogleMap
import com.google.android.gms.maps.MapView
import com.google.android.gms.maps.OnMapReadyCallback
import com.google.android.gms.maps.model.BitmapDescriptorFactory
import com.google.android.gms.maps.model.LatLng
import com.google.android.gms.maps.model.LatLngBounds
import com.google.android.gms.maps.model.MarkerOptions
import com.google.android.gms.maps.model.Polyline
import com.google.android.gms.maps.model.PolylineOptions
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.util.Locale
import kotlin.math.atan2
import kotlin.math.cos
import kotlin.math.roundToInt
import kotlin.math.sin
import kotlin.math.sqrt

class EventMapFragment : DialogFragment(), OnMapReadyCallback {

    private var _binding: FragmentEventMapBinding? = null
    private val binding get() = _binding!!

    private lateinit var mapView: MapView
    private lateinit var gMap: GoogleMap
    private lateinit var fusedLocationClient: FusedLocationProviderClient

    private var event: Event? = null
    private var eventLatLng: LatLng? = null
    private var userLatLng: LatLng? = null

    // Route data
    private var alternativeRoutes: List<AlternativeRoute> = emptyList()
    private var currentRouteIndex = 0
    private var routePolylines: MutableList<Polyline> = mutableListOf()
    private var destinationMarker: com.google.android.gms.maps.model.Marker? = null

    // ================= PERMISSION (Activity Result API) =================

    private val locationPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { isGranted ->
        if (isGranted) {
            if (ContextCompat.checkSelfPermission(
                    requireContext(),
                    Manifest.permission.ACCESS_FINE_LOCATION
                ) == PackageManager.PERMISSION_GRANTED
            ) {
                gMap.isMyLocationEnabled = true
                getCurrentLocation()
            }
        } else {
            toast("Izin lokasi ditolak")
        }
    }

    companion object {
        private const val ARG_EVENT = "event"
        private const val TAG = "EventMapFragment"

        fun newInstance(event: Event): EventMapFragment {
            return EventMapFragment().apply {
                arguments = Bundle().apply {
                    putSerializable(ARG_EVENT, event)
                }
            }
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setStyle(STYLE_NORMAL, R.style.FullScreenDialogStyle)

        // Fix: gunakan cara modern getSerializable yang kompatibel dengan API 26+
        event = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            arguments?.getSerializable(ARG_EVENT, Event::class.java)
        } else {
            @Suppress("DEPRECATION")
            arguments?.getSerializable(ARG_EVENT) as? Event
        }

        fusedLocationClient = LocationServices.getFusedLocationProviderClient(requireActivity())
    }

    override fun onCreateDialog(savedInstanceState: Bundle?): Dialog {
        val dialog = super.onCreateDialog(savedInstanceState)
        dialog.window?.setLayout(
            WindowManager.LayoutParams.MATCH_PARENT,
            WindowManager.LayoutParams.MATCH_PARENT
        )
        return dialog
    }

    override fun onCreateView(
        inflater: LayoutInflater,
        container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View {
        _binding = FragmentEventMapBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        mapView = binding.mapView
        mapView.onCreate(savedInstanceState)
        mapView.getMapAsync(this)

        event?.let { evt ->
            binding.tvEventName.text = evt.nama
            // Fix: gunakan resource string dengan placeholder, bukan konkatenasi
            binding.tvEventDate.text = getString(R.string.event_date_time, evt.tanggal, evt.waktu)
            binding.tvEventLocation.text = evt.lokasi_nama ?: getString(R.string.lokasi_tidak_tersedia)
        }

        binding.btnBack.setOnClickListener { dismiss() }
        binding.btnOpenGoogleMaps.setOnClickListener { openInGoogleMaps() }

    }

    override fun onMapReady(googleMap: GoogleMap) {
        gMap = googleMap
        gMap.uiSettings.isZoomControlsEnabled = true
        gMap.uiSettings.isMyLocationButtonEnabled = true

        // Setup BottomSheetBehavior
        val behavior = com.google.android.material.bottomsheet.BottomSheetBehavior
            .from(binding.bottomSheetContainer)
        behavior.addBottomSheetCallback(object :
            com.google.android.material.bottomsheet.BottomSheetBehavior.BottomSheetCallback() {
            override fun onStateChanged(bottomSheet: View, newState: Int) {
                updateMapPadding(bottomSheet)
            }
            override fun onSlide(bottomSheet: View, slideOffset: Float) {
                updateMapPadding(bottomSheet)
            }
        })
        updateMapPadding(binding.bottomSheetContainer)

        if (ContextCompat.checkSelfPermission(
                requireContext(),
                Manifest.permission.ACCESS_FINE_LOCATION
            ) == PackageManager.PERMISSION_GRANTED
        ) {
            gMap.isMyLocationEnabled = true
            getCurrentLocation()
        } else {
            requestLocationPermission()
        }

        event?.let { parseAndDisplayEventLocation(it) }
    }

    /**
     * Update padding agar My Location button tidak tertutup Bottom Sheet
     */
    private fun updateMapPadding(bottomSheet: View) {
        if (::gMap.isInitialized) {
            val visibleHeight = binding.root.height - bottomSheet.top
            gMap.setPadding(0, 240, 0, visibleHeight)
        }
    }

    // Fix: ganti requestPermissions + onRequestPermissionsResult dengan Activity Result API
    private fun requestLocationPermission() {
        locationPermissionLauncher.launch(Manifest.permission.ACCESS_FINE_LOCATION)
    }

    private fun getCurrentLocation() {
        if (ContextCompat.checkSelfPermission(
                requireContext(),
                Manifest.permission.ACCESS_FINE_LOCATION
            ) != PackageManager.PERMISSION_GRANTED
        ) return

        Log.d("EventMapFragment", "Mencari lokasi terkini (Priority High Accuracy) untuk event...")
        fusedLocationClient.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, null).addOnSuccessListener { location: Location? ->
            if (location != null) {
                userLatLng = LatLng(location.latitude, location.longitude)
                if (eventLatLng != null) {
                    loadDijkstraRoute()
                }
            }
        }
    }

    // ================= LOCATION PARSING =================

    private fun parseAndDisplayEventLocation(event: Event) {
        // PRIORITAS 1: Gunakan latitude/longitude numerik
        if (event.latitude != null && event.longitude != null &&
            event.latitude != 0.0 && event.longitude != 0.0
        ) {
            val latLng = LatLng(event.latitude, event.longitude)
            Log.d(TAG, "Using numeric coordinates: ${event.latitude}, ${event.longitude}")

            eventLatLng = latLng
            addEventMarker(latLng, event.nama)

            if (userLatLng != null) {
                loadDijkstraRoute()
            } else {
                gMap.animateCamera(CameraUpdateFactory.newLatLngZoom(latLng, 15f))
            }
            return
        }

        // PRIORITAS 2: Fallback parse dari field lokasi (text)
        val lokasi = event.lokasi
        if (lokasi.isNullOrEmpty()) {
            Toast.makeText(requireContext(), "Lokasi event tidak tersedia", Toast.LENGTH_SHORT).show()
            return
        }

        Log.d(TAG, "Fallback: parsing lokasi text: '$lokasi'")

        CoroutineScope(Dispatchers.IO).launch {
            try {
                val latLng = when {
                    isCoordinateFormat(lokasi) -> parseCoordinates(lokasi)
                    isGoogleMapsLink(lokasi) -> parseGoogleMapsLink(lokasi)
                    else -> geocodeAddress(lokasi)
                        ?: geocodeAddress("$lokasi, Kendari")
                        ?: geocodeAddress("$lokasi, Kendari, Sulawesi Tenggara")
                }

                withContext(Dispatchers.Main) {
                    if (latLng != null) {
                        eventLatLng = latLng
                        addEventMarker(latLng, event.nama)
                        if (userLatLng != null) {
                            loadDijkstraRoute()
                        } else {
                            gMap.animateCamera(CameraUpdateFactory.newLatLngZoom(latLng, 15f))
                        }
                    } else {
                        Toast.makeText(
                            requireContext(),
                            "Tidak dapat menemukan lokasi event",
                            Toast.LENGTH_SHORT
                        ).show()
                    }
                }
            } catch (e: Exception) {
                Log.e(TAG, "Error parsing location", e)
                withContext(Dispatchers.Main) {
                    Toast.makeText(requireContext(), "Error: ${e.message}", Toast.LENGTH_SHORT).show()
                }
            }
        }
    }

    private fun isCoordinateFormat(location: String): Boolean {
        val pattern = Regex("^-?\\d+\\.?\\d*\\s*,\\s*-?\\d+\\.?\\d*$")
        return pattern.matches(location.trim())
    }

    private fun parseCoordinates(location: String): LatLng? {
        return try {
            val parts = location.trim().split(",")
            if (parts.size == 2) {
                LatLng(parts[0].trim().toDouble(), parts[1].trim().toDouble())
            } else null
        } catch (e: Exception) {
            Log.e(TAG, "Error parsing coordinates", e)
            null
        }
    }

    private fun isGoogleMapsLink(location: String): Boolean {
        return location.contains("google.com/maps", ignoreCase = true) ||
                location.contains("maps.app.goo.gl", ignoreCase = true) ||
                location.contains("goo.gl/maps", ignoreCase = true)
    }

    private fun parseGoogleMapsLink(location: String): LatLng? {
        return try {
            val qPattern = Regex("q=(-?\\d+\\.?\\d*),(-?\\d+\\.?\\d*)")
            var matcher = qPattern.find(location)
            if (matcher != null) {
                return LatLng(
                    matcher.groupValues[1].toDouble(),
                    matcher.groupValues[2].toDouble()
                )
            }
            val atPattern = Regex("@(-?\\d+\\.?\\d*),(-?\\d+\\.?\\d*)")
            matcher = atPattern.find(location)
            if (matcher != null) {
                return LatLng(
                    matcher.groupValues[1].toDouble(),
                    matcher.groupValues[2].toDouble()
                )
            }
            null
        } catch (e: Exception) {
            Log.e(TAG, "Error parsing Google Maps link", e)
            null
        }
    }

    /**
     * Geocode menggunakan Geocoder — kompatibel dengan API 26+ dan API 33+
     * Fix: ganti getFromLocationName deprecated (API 33+) dengan versi listener-based
     */
    private suspend fun geocodeAddress(address: String): LatLng? = withContext(Dispatchers.IO) {
        return@withContext try {
            val geocoder = Geocoder(requireContext(), Locale.getDefault())

            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                // API 33+ — gunakan versi async dengan GeocodeListener
                var result: LatLng? = null
                val latch = java.util.concurrent.CountDownLatch(1)
                geocoder.getFromLocationName(address, 1) { addresses ->
                    if (addresses.isNotEmpty()) {
                        result = LatLng(addresses[0].latitude, addresses[0].longitude)
                    }
                    latch.countDown()
                }
                latch.await(5, java.util.concurrent.TimeUnit.SECONDS)
                result
            } else {
                // API 26–32 — gunakan versi sinkron (dengan suppress deprecation)
                @Suppress("DEPRECATION")
                val addresses = geocoder.getFromLocationName(address, 1)
                if (!addresses.isNullOrEmpty()) {
                    LatLng(addresses[0].latitude, addresses[0].longitude)
                } else null
            }
        } catch (e: Exception) {
            Log.e(TAG, "Geocoding failed for '$address'", e)
            null
        }
    }

    // ================= DIJKSTRA ROUTE =================

    private fun loadDijkstraRoute() {
        val user = userLatLng ?: return
        val dest = eventLatLng ?: return

        CoroutineScope(Dispatchers.Main).launch {
            try {
                gMap.addMarker(
                    MarkerOptions()
                        .position(user)
                        .title("Lokasi Anda")
                        .icon(createUserMarker())
                )

                val straightLineDistance = calculateDistance(
                    user.latitude, user.longitude,
                    dest.latitude, dest.longitude
                )
                Log.d(TAG, "Straight-line distance: ${straightLineDistance}m")

                if (straightLineDistance < 15000) {
                    toast("Menghitung rute...")

                    try {
                        val response = withContext(Dispatchers.IO) {
                            ApiClient.apiService.getAlternativeRoutes(
                                startLat = user.latitude,
                                startLng = user.longitude,
                                endLat = dest.latitude,
                                endLng = dest.longitude,
                                count = 2
                            )
                        }

                        Log.d(TAG, "Alternative routes response: ${response.count} routes found")

                        if (response.routes.isNotEmpty()) {
                            alternativeRoutes = response.routes
                            currentRouteIndex = 0
                            displayRoute(currentRouteIndex)

                            if (alternativeRoutes.size > 1) {
                                toast("Tap rute abu-abu di peta untuk ganti rute")
                            }

                            zoomToFitRoute(alternativeRoutes[0].distance_m)
                            return@launch
                        }
                    } catch (altError: Exception) {
                        Log.w(TAG, "Alternative routes failed, falling back: ${altError.message}")
                    }
                } else {
                    toast("Menggunakan rute tunggal (jarak jauh)...")
                }

                // Fallback: single route API
                try {
                    val singleRoute = withContext(Dispatchers.IO) {
                        ApiClient.apiService.getRouteByCoordinates(
                            startLat = user.latitude,
                            startLng = user.longitude,
                            endLat = dest.latitude,
                            endLng = dest.longitude
                        )
                    }

                    if (singleRoute.coordinates.isNotEmpty()) {
                        alternativeRoutes = listOf(
                            AlternativeRoute(
                                route_index = 0,
                                distance_m = singleRoute.distance_m,
                                path = singleRoute.path,
                                coordinates = singleRoute.coordinates
                            )
                        )
                        currentRouteIndex = 0
                        displayRoute(currentRouteIndex)
                        zoomToFitRoute(singleRoute.distance_m)
                    } else {
                        drawFallbackRoute()
                    }
                } catch (e: Exception) {
                    Log.w(TAG, "Single route also failed: ${e.message}")
                    drawFallbackRoute()
                }

            } catch (e: Exception) {
                Log.e(TAG, "Failed to load routes", e)
                toast("Gagal memuat rute: ${e.message}")
                drawFallbackRoute()
            }
        }
    }

    private fun displayRoute(index: Int) {
        if (index >= alternativeRoutes.size) return

        val route = alternativeRoutes[index]
        Log.d(TAG, "Displaying route $index: ${route.distance_m}m, ${route.coordinates.size} points")

        routePolylines.forEach { it.remove() }
        routePolylines.clear()

        // Draw non-selected routes (behind)
        for (i in alternativeRoutes.indices) {
            if (i == index) continue
            val altRoute = alternativeRoutes[i]
            val polyline = gMap.addPolyline(
                PolylineOptions()
                    .addAll(altRoute.coordinates.map { LatLng(it.lat, it.lng) })
                    .width(10f)
                    .color(Color.parseColor("#80999999"))
                    .geodesic(true)
                    .clickable(true)
            )
            polyline.tag = i
            routePolylines.add(polyline)
        }

        // Draw selected route on top
        val color = when (index) {
            0 -> Color.parseColor("#4CAF50")
            1 -> Color.parseColor("#2196F3")
            2 -> Color.parseColor("#FF9800")
            else -> Color.GRAY
        }

        val points = route.coordinates.map { LatLng(it.lat, it.lng) }
        
        val shadowPolyline = gMap.addPolyline(
            PolylineOptions()
                .addAll(points)
                .width(14f)
                .color(Color.parseColor("#44000000"))
                .geodesic(true)
                .startCap(com.google.android.gms.maps.model.RoundCap())
                .endCap(com.google.android.gms.maps.model.RoundCap())
                .jointType(com.google.android.gms.maps.model.JointType.ROUND)
                .clickable(false)
        )
        routePolylines.add(shadowPolyline)
        
        val whitePolyline = gMap.addPolyline(
            PolylineOptions()
                .addAll(points)
                .width(12f)
                .color(Color.WHITE)
                .geodesic(true)
                .startCap(com.google.android.gms.maps.model.RoundCap())
                .endCap(com.google.android.gms.maps.model.RoundCap())
                .jointType(com.google.android.gms.maps.model.JointType.ROUND)
                .clickable(false)
        )
        routePolylines.add(whitePolyline)
        
        val selectedPolyline = gMap.addPolyline(
            PolylineOptions()
                .addAll(points)
                .width(8f)
                .color(color)
                .geodesic(true)
                .startCap(com.google.android.gms.maps.model.RoundCap())
                .endCap(com.google.android.gms.maps.model.RoundCap())
                .jointType(com.google.android.gms.maps.model.JointType.ROUND)
                .clickable(true)
        )
        selectedPolyline.tag = index
        routePolylines.add(selectedPolyline)

        gMap.setOnPolylineClickListener { clickedPolyline ->
            val clickedIndex = clickedPolyline.tag as? Int ?: return@setOnPolylineClickListener
            if (clickedIndex != currentRouteIndex) {
                currentRouteIndex = clickedIndex
                displayRoute(currentRouteIndex)
            }
        }

        val distanceKm = route.distance_m / 1000.0
        val etaMinutes = calculateEtaMinutes(route.distance_m)
        showRouteInfo(distanceKm, etaMinutes, index)

        // Pindahkan marker event ke titik akhir rute (node jalan yang sudah snap)
        // agar marker tidak terlihat di tengah bangunan
        if (route.coordinates.isNotEmpty()) {
            val lastCoord = route.coordinates.last()
            val snappedLatLng = LatLng(lastCoord.lat, lastCoord.lng)
            destinationMarker?.position = snappedLatLng
            eventLatLng = snappedLatLng
            Log.d(TAG, "Marker moved to snapped road: ${lastCoord.lat}, ${lastCoord.lng}")
        }

        // Fix: gunakan Locale.getDefault() di String.format
        toast("Rute ${index + 1}/${alternativeRoutes.size}: ${String.format(Locale.getDefault(), "%.1f", distanceKm)} km")
    }

    private fun drawFallbackRoute() {
        val user = userLatLng ?: return
        val dest = eventLatLng ?: return

        try {
            gMap.addPolyline(
                PolylineOptions()
                    .add(user, dest)
                    .color(Color.RED)
                    .width(8f)
                    .geodesic(true)
                    .startCap(com.google.android.gms.maps.model.RoundCap())
                    .endCap(com.google.android.gms.maps.model.RoundCap())
                    .jointType(com.google.android.gms.maps.model.JointType.ROUND)
            )

            val results = FloatArray(1)
            Location.distanceBetween(
                user.latitude, user.longitude,
                dest.latitude, dest.longitude,
                results
            )
            val distanceKm = results[0] / 1000.0
            val etaMinutes = calculateEtaMinutes(results[0].toDouble())
            showRouteInfo(distanceKm, etaMinutes, -1)
            zoomToFitRoute(results[0].toDouble())
        } catch (e: Exception) {
            Log.e(TAG, "Failed to draw fallback route", e)
        }
    }

    private fun zoomToFitRoute(distanceMeters: Double = 5000.0) {
        val user = userLatLng
        val dest = eventLatLng ?: return

        val boundsBuilder = LatLngBounds.Builder()
        boundsBuilder.include(dest)
        if (user != null) boundsBuilder.include(user)
        
        val padding = if (distanceMeters < 1000) 100 else if (distanceMeters < 5000) 150 else 180

        gMap.animateCamera(CameraUpdateFactory.newLatLngBounds(boundsBuilder.build(), padding))
    }

    // ================= ROUTE INFO =================

    private fun calculateDistance(lat1: Double, lng1: Double, lat2: Double, lng2: Double): Double {
        val r = 6371000.0
        val dLat = Math.toRadians(lat2 - lat1)
        val dLng = Math.toRadians(lng2 - lng1)
        val a = sin(dLat / 2) * sin(dLat / 2) +
                cos(Math.toRadians(lat1)) * cos(Math.toRadians(lat2)) *
                sin(dLng / 2) * sin(dLng / 2)
        return r * 2 * atan2(sqrt(a), sqrt(1 - a))
    }

    private fun calculateEtaMinutes(distanceMeters: Double): Int {
        val speedKmPerHour = 30.0
        return ((distanceMeters / 1000) / speedKmPerHour * 60)
            .roundToInt()
            .coerceAtLeast(1)
    }

    private fun showRouteInfo(distanceKm: Double, etaMinutes: Int, routeIndex: Int) {
        try {
            val routeLabel = if (alternativeRoutes.size > 1 && routeIndex >= 0) {
                "Rute ${routeIndex + 1}/${alternativeRoutes.size} • "
            } else ""

            // Fix: gunakan Locale.getDefault() di String.format
            binding.tvRouteInfo.text = String.format(
                Locale.getDefault(),
                "%s%.1f km • %d menit",
                routeLabel, distanceKm, etaMinutes
            )
            binding.tvRouteInfo.visibility = View.VISIBLE
        } catch (e: Exception) {
            Log.e(TAG, "Error showing route info", e)
        }
    }

    // ================= MAP MARKERS =================

    private fun addEventMarker(latLng: LatLng, title: String) {
        destinationMarker = gMap.addMarker(
            MarkerOptions()
                .position(latLng)
                .title(title)
                .icon(BitmapDescriptorFactory.defaultMarker(BitmapDescriptorFactory.HUE_ORANGE))
        )
    }

    private fun createUserMarker(): com.google.android.gms.maps.model.BitmapDescriptor {
        val size = 60
        val bitmap = android.graphics.Bitmap.createBitmap(size, size, android.graphics.Bitmap.Config.ARGB_8888)
        val canvas = android.graphics.Canvas(bitmap)
        val paint = android.graphics.Paint(android.graphics.Paint.ANTI_ALIAS_FLAG)
        
        paint.color = Color.parseColor("#40000000")
        canvas.drawCircle(size / 2f, size / 2f, size / 2f, paint)
        
        paint.color = Color.WHITE
        canvas.drawCircle(size / 2f, size / 2f, (size / 2f) - 2f, paint)
        
        paint.color = Color.parseColor("#4285F4")
        canvas.drawCircle(size / 2f, size / 2f, (size / 2f) - 10f, paint)
        
        return BitmapDescriptorFactory.fromBitmap(bitmap)
    }

    // ================= GOOGLE MAPS =================

    private fun openInGoogleMaps() {
        val evt = event ?: return
        try {
            val uri = if (evt.latitude != null && evt.longitude != null &&
                evt.latitude != 0.0 && evt.longitude != 0.0
            ) {
                Uri.parse("https://www.google.com/maps/dir/?api=1&destination=${evt.latitude},${evt.longitude}")
            } else {
                val destination = Uri.encode(evt.lokasi_nama ?: evt.lokasi ?: "")
                Uri.parse("https://www.google.com/maps/dir/?api=1&destination=$destination")
            }

            val intent = Intent(Intent.ACTION_VIEW, uri).apply {
                setPackage("com.google.android.apps.maps")
            }
            try {
                startActivity(intent)
            } catch (e: ActivityNotFoundException) {
                startActivity(Intent(Intent.ACTION_VIEW, uri))
            }
        } catch (ex: Exception) {
            Toast.makeText(requireContext(), "Tidak dapat membuka maps", Toast.LENGTH_SHORT).show()
        }
    }

    // ================= UTIL =================

    private fun toast(msg: String) {
        Toast.makeText(requireContext(), msg, Toast.LENGTH_SHORT).show()
    }

    // ================= LIFECYCLE =================

    override fun onStart() {
        super.onStart()
        mapView.onStart()
    }

    override fun onResume() {
        super.onResume()
        mapView.onResume()
    }

    override fun onPause() {
        super.onPause()
        mapView.onPause()
    }

    override fun onStop() {
        super.onStop()
        mapView.onStop()
    }

    override fun onDestroyView() {
        super.onDestroyView()
        mapView.onDestroy()
        _binding = null
    }

    override fun onLowMemory() {
        super.onLowMemory()
        mapView.onLowMemory()
    }

    override fun onSaveInstanceState(outState: Bundle) {
        super.onSaveInstanceState(outState)
        mapView.onSaveInstanceState(outState)
    }
}
