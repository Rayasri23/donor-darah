package com.example.tugasakhirku.ui.home

import android.content.Context
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.fragment.app.Fragment
import com.example.tugasakhirku.R
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.ApiResponse
import com.example.tugasakhirku.network.EventApiResponse
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class HomeFragment : Fragment() {

    private lateinit var bloodStockA: TextView
    private lateinit var bloodStockB: TextView
    private lateinit var bloodStockO: TextView
    private lateinit var bloodStockAB: TextView
    private lateinit var userName: TextView
    private lateinit var imgNotification: android.widget.ImageView

    // Event Views
    private lateinit var eventItem1: View
    private lateinit var eventItem2: View
    private lateinit var tvEventName1: TextView
    private lateinit var tvEventDate1: TextView
    private lateinit var tvEventTime1: TextView
    private lateinit var tvEventLokasi1: TextView
    private lateinit var tvEventName2: TextView
    private lateinit var tvEventDate2: TextView
    private lateinit var tvEventTime2: TextView
    private lateinit var tvEventLokasi2: TextView

    private lateinit var btnMoreEvent: TextView
    private lateinit var btnMoreStock: TextView

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        val view = inflater.inflate(R.layout.fragment_home, container, false)

        // Inisialisasi komponen
        bloodStockA = view.findViewById(R.id.tvStockA)
        bloodStockB = view.findViewById(R.id.tvStockB)
        bloodStockO = view.findViewById(R.id.tvStockO)
        bloodStockAB = view.findViewById(R.id.tvStockAB)
        userName = view.findViewById(R.id.userName)
        imgNotification = view.findViewById(R.id.imgNotification)

        // Init Event Views
        eventItem1 = view.findViewById(R.id.eventItem1)
        eventItem2 = view.findViewById(R.id.eventItem2)
        tvEventName1 = view.findViewById(R.id.tvEventName1)
        tvEventDate1 = view.findViewById(R.id.tvEventDate1)
        tvEventTime1 = view.findViewById(R.id.tvEventTime1)
        tvEventLokasi1 = view.findViewById(R.id.tvEventLokasi1)
        tvEventName2 = view.findViewById(R.id.tvEventName2)
        tvEventDate2 = view.findViewById(R.id.tvEventDate2)
        tvEventTime2 = view.findViewById(R.id.tvEventTime2)
        tvEventLokasi2 = view.findViewById(R.id.tvEventLokasi2)

        btnMoreEvent = view.findViewById(R.id.tvLihatSelengkapnyaEvent)
        btnMoreStock = view.findViewById(R.id.tvLihatSelengkapnyaStock)

        val prefs = com.example.tugasakhirku.data.Prefs(requireContext())
        val namaUser = prefs.getUserName() ?: "Pengguna"
        userName.text = namaUser

        imgNotification.setOnClickListener {
            val intent = android.content.Intent(requireContext(), com.example.tugasakhirku.ui.caridonor.PermintaanMasukActivity::class.java)
            startActivity(intent)
        }

        // Setup Navigation
        btnMoreEvent.setOnClickListener {
            // Gunakan selectedItemId agar BottomNavigation menangani navigasi dan state dengan benar
            val navView = requireActivity().findViewById<com.google.android.material.bottomnavigation.BottomNavigationView>(R.id.nav_view)
            navView.selectedItemId = R.id.navigation_Event
        }

        btnMoreStock.setOnClickListener {
            // Gunakan selectedItemId agar BottomNavigation menangani navigasi dan state dengan benar
            val navView = requireActivity().findViewById<com.google.android.material.bottomnavigation.BottomNavigationView>(R.id.nav_view)
            navView.selectedItemId = R.id.navigation_Stokdarah
        }

        // Panggil API
        loadEventData()
        loadStokDarah()

        // Entry Animations
        setupEntryAnimations(view)

        return view
    }

    private fun setupEntryAnimations(view: View) {
        val welcomeContainer: View = view.findViewById(R.id.welcome_container)
        val illustration: View = view.findViewById(R.id.illustration)
        val eventCard: View = view.findViewById(R.id.eventCard)
        val stokCard: View = view.findViewById(R.id.stokCard)

        // Set initial states
        welcomeContainer.alpha = 0f
        welcomeContainer.translationX = -50f

        illustration.alpha = 0f
        illustration.scaleX = 0.8f
        illustration.scaleY = 0.8f

        eventCard.alpha = 0f
        eventCard.translationY = 100f

        stokCard.alpha = 0f
        stokCard.translationY = 100f

        // Animate Welcome
        welcomeContainer.animate()
            .alpha(1f)
            .translationX(0f)
            .setDuration(800)
            .setStartDelay(200)
            .withEndAction {
                // Persistent side-to-side pulse
                android.animation.ObjectAnimator.ofFloat(welcomeContainer, "translationX", 0f, 15f).apply {
                    duration = 3000
                    repeatMode = android.animation.ValueAnimator.REVERSE
                    repeatCount = android.animation.ValueAnimator.INFINITE
                    interpolator = android.view.animation.AccelerateDecelerateInterpolator()
                    start()
                }
            }
            .start()

        // Animate Illustration
        illustration.animate()
            .alpha(1f)
            .scaleX(1f)
            .scaleY(1f)
            .setDuration(1000)
            .setStartDelay(400)
            .setInterpolator(android.view.animation.OvershootInterpolator())
            .withEndAction {
                // Persistent floating animation
                android.animation.ObjectAnimator.ofFloat(illustration, "translationY", 0f, -40f).apply {
                    duration = 2500
                    repeatMode = android.animation.ValueAnimator.REVERSE
                    repeatCount = android.animation.ValueAnimator.INFINITE
                    interpolator = android.view.animation.AccelerateDecelerateInterpolator()
                    start()
                }
            }
            .start()

        // Animate Event Card
        eventCard.animate()
            .alpha(1f)
            .translationY(0f)
            .setDuration(800)
            .setStartDelay(600)
            .start()

        // Animate Stok Card
        stokCard.animate()
            .alpha(1f)
            .translationY(0f)
            .setDuration(800)
            .setStartDelay(800)
            .start()
    }

    private fun loadEventData() {
        ApiClient.apiService.getEvent().enqueue(object : Callback<EventApiResponse> {
            override fun onResponse(
                call: Call<EventApiResponse>,
                response: Response<EventApiResponse>
            ) {
                if (response.isSuccessful && response.body()?.status == true) {
                    val events = response.body()?.data ?: emptyList()

                    // Event 1
                    if (events.isNotEmpty()) {
                        val event1 = events[0]
                        eventItem1.visibility = View.VISIBLE
                        tvEventName1.text = "Nama Event : ${event1.nama}"
                        tvEventDate1.text = "Tanggal : ${event1.tanggal}"
                        tvEventTime1.text = "Waktu : ${event1.waktu}"
                        tvEventLokasi1.text = "Lokasi : ${event1.lokasi_nama ?: "-"}"
                    } else {
                        eventItem1.visibility = View.GONE
                    }

                    // Event 2
                    if (events.size > 1) {
                        val event2 = events[1]
                        eventItem2.visibility = View.VISIBLE
                        tvEventName2.text = "Nama Event : ${event2.nama}"
                        tvEventDate2.text = "Tanggal : ${event2.tanggal}"
                        tvEventTime2.text = "Waktu : ${event2.waktu}"
                        tvEventLokasi2.text = "Lokasi : ${event2.lokasi_nama ?: "-"}"
                    } else {
                        eventItem2.visibility = View.GONE
                    }
                } else {
                    eventItem1.visibility = View.GONE
                    eventItem2.visibility = View.GONE
                }
            }

            override fun onFailure(call: Call<EventApiResponse>, t: Throwable) {
                eventItem1.visibility = View.GONE
                eventItem2.visibility = View.GONE
            }
        })
    }

    private fun loadStokDarah() {
        ApiClient.apiService.getStokDarah()
            .enqueue(object : Callback<ApiResponse<List<com.example.tugasakhirku.models.StokDarah>>> {
                override fun onResponse(
                    call: Call<ApiResponse<List<com.example.tugasakhirku.models.StokDarah>>>,
                    response: Response<ApiResponse<List<com.example.tugasakhirku.models.StokDarah>>>
                ) {

                    if (response.isSuccessful && response.body()?.status == true) {
                        val data = response.body()?.data ?: emptyList()
                        data.forEach {
                            when (it.golongan_darah.uppercase()) {
                                "A" -> bloodStockA.text = "${it.jumlah}"
                                "B" -> bloodStockB.text = "${it.jumlah}"
                                "O" -> bloodStockO.text = "${it.jumlah}"
                                "AB" -> bloodStockAB.text = "${it.jumlah}"
                            }
                        }
                    } else {
                        bloodStockA.text = "-"
                        bloodStockB.text = "-"
                        bloodStockO.text = "-"
                        bloodStockAB.text = "-"
                    }
                }

                override fun onFailure(
                    call: Call<ApiResponse<List<com.example.tugasakhirku.models.StokDarah>>>,
                    t: Throwable
                ) {
                    bloodStockA.text = "-"
                    bloodStockB.text = "-"
                    bloodStockO.text = "-"
                    bloodStockAB.text = "-"
                }
            })
    }
}
