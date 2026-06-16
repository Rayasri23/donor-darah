package com.example.tugasakhirku.ui.caridonor

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.example.tugasakhirku.R
import com.example.tugasakhirku.data.Prefs
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.ApiResponse
import com.example.tugasakhirku.network.DonationRequestItem
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class PermintaanMasukActivity : AppCompatActivity() {

    private lateinit var rvPermintaanMasuk: RecyclerView
    private lateinit var swipeRefresh: SwipeRefreshLayout
    private lateinit var layoutEmpty: LinearLayout
    private lateinit var progressBar: ProgressBar
    private lateinit var btnBack: ImageView
    
    private lateinit var adapter: PermintaanMasukAdapter
    private var requestList = mutableListOf<DonationRequestItem>()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_permintaan_masuk)

        rvPermintaanMasuk = findViewById(R.id.rvPermintaanMasuk)
        swipeRefresh = findViewById(R.id.swipeRefresh)
        layoutEmpty = findViewById(R.id.layoutEmpty)
        progressBar = findViewById(R.id.progressBar)
        btnBack = findViewById(R.id.btnBack)

        btnBack.setOnClickListener { finish() }

        rvPermintaanMasuk.layoutManager = LinearLayoutManager(this)
        adapter = PermintaanMasukAdapter(requestList, object : PermintaanMasukAdapter.OnItemClickListener {
            override fun onItemClick(request: DonationRequestItem) {
                // Hanya arahkan ke Map jika statusnya masih pending atau on_the_way dll.
                // Jika sudah rejected, mungkin cukup beri toast.
                if (request.status.lowercase() == "rejected" || request.status.lowercase() == "cancelled") {
                    Toast.makeText(this@PermintaanMasukActivity, "Permintaan ini sudah ${request.status}", Toast.LENGTH_SHORT).show()
                    return
                }

                val requesterName = request.requester?.data_pengguna?.nama 
                    ?: request.requester?.name 
                    ?: "Seseorang"
                    
                val intent = Intent(this@PermintaanMasukActivity, MapCariDonorActivity::class.java).apply {
                    putExtra("request_id", request.id)
                    putExtra("requester_name", requesterName)
                    putExtra("message", request.message)
                    putExtra("location", request.location)
                    putExtra("latitude", request.requester_lat.toString())
                    putExtra("longitude", request.requester_lng.toString())
                    putExtra("show_dialog", request.status.lowercase() == "pending")
                    putExtra("is_requester", false) // Inbox ini hanya untuk pendonor
                }
                startActivity(intent)
            }
        })
        rvPermintaanMasuk.adapter = adapter

        swipeRefresh.setOnRefreshListener {
            loadData()
        }

        loadData()
    }
    
    override fun onResume() {
        super.onResume()
        loadData() // Muat ulang setiap kali halaman dibuka kembali
    }

    private fun loadData() {
        val prefs = Prefs(this)
        val token = prefs.getToken() ?: ""
        val userId = prefs.getUserId()

        if (userId == -1) {
            Toast.makeText(this, "Sesi tidak valid, harap login kembali", Toast.LENGTH_SHORT).show()
            swipeRefresh.isRefreshing = false
            return
        }

        if (requestList.isEmpty()) {
            progressBar.visibility = View.VISIBLE
        }

        ApiClient.apiService.getDonationRequests("Bearer $token", userId)
            .enqueue(object : Callback<ApiResponse<List<DonationRequestItem>>> {
                override fun onResponse(
                    call: Call<ApiResponse<List<DonationRequestItem>>>,
                    response: Response<ApiResponse<List<DonationRequestItem>>>
                ) {
                    progressBar.visibility = View.GONE
                    swipeRefresh.isRefreshing = false

                    if (response.isSuccessful && response.body()?.status == true) {
                        val allRequests = response.body()?.data ?: emptyList()
                        
                        // Filter hanya permintaan di mana user yang sedang login adalah PENDONOR (Penerima Request)
                        val incomingRequests = allRequests.filter { it.donor_id == userId }
                        
                        requestList.clear()
                        requestList.addAll(incomingRequests)
                        adapter.notifyDataSetChanged()

                        if (requestList.isEmpty()) {
                            rvPermintaanMasuk.visibility = View.GONE
                            layoutEmpty.visibility = View.VISIBLE
                        } else {
                            rvPermintaanMasuk.visibility = View.VISIBLE
                            layoutEmpty.visibility = View.GONE
                        }
                    } else {
                        Toast.makeText(this@PermintaanMasukActivity, "Gagal memuat data", Toast.LENGTH_SHORT).show()
                    }
                }

                override fun onFailure(call: Call<ApiResponse<List<DonationRequestItem>>>, t: Throwable) {
                    progressBar.visibility = View.GONE
                    swipeRefresh.isRefreshing = false
                    Toast.makeText(this@PermintaanMasukActivity, "Error koneksi: ${t.message}", Toast.LENGTH_SHORT).show()
                }
            })
    }
}
