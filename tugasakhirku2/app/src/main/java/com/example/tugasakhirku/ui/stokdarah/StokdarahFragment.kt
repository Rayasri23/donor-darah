package com.example.tugasakhirku.ui.stokdarah

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Toast
import androidx.fragment.app.Fragment
import androidx.recyclerview.widget.LinearLayoutManager
import com.example.tugasakhirku.R
import com.example.tugasakhirku.databinding.FragmentStokdarahBinding
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.ApiResponse
import com.example.tugasakhirku.adapters.StokDarahAdapter
import com.example.tugasakhirku.models.StokDarah
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class StokdarahFragment : Fragment() {

    private var _binding: FragmentStokdarahBinding? = null
    private val binding get() = _binding!!
    private lateinit var adapter: StokDarahAdapter

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View {
        _binding = FragmentStokdarahBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        // Setup RecyclerView
        adapter = StokDarahAdapter()
        binding.recyclerViewBloodStock.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerViewBloodStock.adapter = adapter

        // Ambil data stok darah dari API
        fetchData()

        // Animations
        setupAnimations(view)
    }

    private fun setupAnimations(view: View) {
        val header: View = view.findViewById(R.id.header_bg)
        val title: View = view.findViewById(R.id.header_title)
        val recycler: View = view.findViewById(R.id.recyclerViewBloodStock)

        header.translationY = -100f
        header.alpha = 0f
        title.alpha = 0f
        recycler.alpha = 0f
        recycler.translationY = 50f

        header.animate().translationY(0f).alpha(1f).setDuration(600).start()
        title.animate().alpha(1f).setDuration(600).setStartDelay(300).start()
        recycler.animate().alpha(1f).translationY(0f).setDuration(800).setStartDelay(500).start()
    }

    private fun fetchData() {
        val api = ApiClient.apiService  // pakai instance biar konsisten
        api.getStokDarah().enqueue(object : Callback<ApiResponse<List<StokDarah>>> {

            override fun onResponse(
                call: Call<ApiResponse<List<StokDarah>>>,
                response: Response<ApiResponse<List<StokDarah>>>
            ) {
                if (response.isSuccessful && response.body()?.status == true) {
                    val data = response.body()?.data ?: emptyList()
                    adapter.setData(data)
                } else {
                    Toast.makeText(
                        requireContext(),
                        "Gagal memuat data stok darah",
                        Toast.LENGTH_SHORT
                    ).show()
                }
            }

            override fun onFailure(
                call: Call<ApiResponse<List<StokDarah>>>,
                t: Throwable
            ) {
                Toast.makeText(
                    requireContext(),
                    "Error: ${t.message}",
                    Toast.LENGTH_SHORT
                ).show()
            }
        })
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
