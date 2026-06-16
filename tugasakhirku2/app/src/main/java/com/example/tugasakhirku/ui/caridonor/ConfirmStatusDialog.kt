package com.example.tugasakhirku.ui.caridonor

import android.app.Dialog
import android.content.Context
import android.os.Bundle
import com.example.tugasakhirku.databinding.DialogConfirmStatusBinding

class ConfirmStatusDialog(context: Context, private val onConfirm: () -> Unit) : Dialog(context) {
    private lateinit var binding: DialogConfirmStatusBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = DialogConfirmStatusBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.btnSudahSelesai.setOnClickListener {
            onConfirm()
            dismiss()
        }

        binding.btnBelumSelesai.setOnClickListener { dismiss() }
    }
}
