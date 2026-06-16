package com.example.tugasakhirku.ui.event

import android.content.ActivityNotFoundException
import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Toast
import androidx.fragment.app.Fragment
import androidx.recyclerview.widget.LinearLayoutManager
import com.example.tugasakhirku.databinding.FragmentEventBinding
import com.example.tugasakhirku.models.Event
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.EventApiResponse
import com.example.tugasakhirku.adapters.EventAdapter
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class EventFragment : Fragment(), EventAdapter.OnRouteClickListener {

    private var _binding: FragmentEventBinding? = null
    private val binding get() = _binding!!
    private lateinit var adapter: EventAdapter

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View {
        _binding = FragmentEventBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        adapter = EventAdapter(emptyList())
        adapter.setOnRouteClickListener(this)
        binding.recyclerViewEvent.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerViewEvent.adapter = adapter

        fetchEvents()
    }

    private fun fetchEvents() {
        val api = ApiClient.apiService   // ✅ ganti, nggak pakai getClient lagi
        api.getEvent().enqueue(object : Callback<EventApiResponse> {
            override fun onResponse(
                call: Call<EventApiResponse>,
                response: Response<EventApiResponse>
            ) {
                if (response.isSuccessful && response.body()?.status == true) {
                    response.body()?.data?.let {
                        adapter.setData(it)  // pastikan adapter punya fungsi setData
                    }
                } else {
                    Toast.makeText(requireContext(), "Gagal memuat data event", Toast.LENGTH_SHORT)
                        .show()
                }
            }

            override fun onFailure(call: Call<EventApiResponse>, t: Throwable) {
                Toast.makeText(requireContext(), "Error: ${t.message}", Toast.LENGTH_SHORT).show()
            }
        })
    }

    override fun onRouteClick(event: Event) {
        openGoogleMapsRoute(event)
    }

    private fun openGoogleMapsRoute(event: Event) {
        if (event.lokasi.isNullOrEmpty()) {
            Toast.makeText(requireContext(), "Lokasi event tidak tersedia", Toast.LENGTH_SHORT).show()
            return
        }

        // Show EventMapFragment as fullscreen dialog
        val mapFragment = EventMapFragment.newInstance(event)
        mapFragment.show(parentFragmentManager, "EventMapDialog")
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
