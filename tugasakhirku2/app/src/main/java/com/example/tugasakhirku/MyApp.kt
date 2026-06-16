package com.example.tugasakhirku

import android.app.Application
import com.example.tugasakhirku.network.ApiClient

class MyApp : Application() {

    override fun onCreate() {
        super.onCreate()

        // ✅ KIRIM CONTEXT, BUKAN PREFS
        ApiClient.init(this)
    }
}
