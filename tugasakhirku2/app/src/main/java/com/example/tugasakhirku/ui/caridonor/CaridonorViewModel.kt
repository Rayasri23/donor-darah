package com.example.tugasakhirku.ui.caridonor

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.ViewModel

class CaridonorViewModel : ViewModel() {  // Tambahkan ": ViewModel()"
    private val _text = MutableLiveData<String>().apply {
        value = "This is caridonor Fragment"
    }
    val text: LiveData<String> = _text
}
