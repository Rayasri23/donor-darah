package com.example.tugasakhirku.ui.halamanawal

import android.content.Intent
import android.os.Bundle
import android.widget.Button
import androidx.appcompat.app.AppCompatActivity
import com.example.tugasakhirku.R
import com.example.tugasakhirku.ui.login.LoginActivity
import com.example.tugasakhirku.ui.signup.SignupActivity

class HalamanAwalActivity : AppCompatActivity() {

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.halamanawal_activity)

        // Logo Intro Animation
        val logoImage: android.widget.ImageView = findViewById(R.id.logo_image)
        val introAnim = android.view.animation.AnimationUtils.loadAnimation(this, R.anim.logo_entrance)
        val floatAnim = android.view.animation.AnimationUtils.loadAnimation(this, R.anim.float_logo)

        // Start with intro animation
        logoImage.startAnimation(introAnim)

        // After intro, switch to continuous floating animation
        introAnim.setAnimationListener(object : android.view.animation.Animation.AnimationListener {
            override fun onAnimationStart(animation: android.view.animation.Animation?) {}
            override fun onAnimationRepeat(animation: android.view.animation.Animation?) {}
            override fun onAnimationEnd(animation: android.view.animation.Animation?) {
                // Wait a bit or start directly
                logoImage.startAnimation(floatAnim)
            }
        })

        val buttonRegister: Button = findViewById(R.id.button_register)
        val buttonLogin: Button = findViewById(R.id.button_login)

        // Create touch listener for scale effect
        val touchListener = android.view.View.OnTouchListener { view, event ->
            when (event.action) {
                android.view.MotionEvent.ACTION_DOWN -> {
                    val anim = android.view.animation.AnimationUtils.loadAnimation(this, R.anim.btn_press)
                    view.startAnimation(anim)
                }
                android.view.MotionEvent.ACTION_UP, android.view.MotionEvent.ACTION_CANCEL -> {
                    val anim = android.view.animation.AnimationUtils.loadAnimation(this, R.anim.btn_release)
                    view.startAnimation(anim)
                }
            }
            false
        }

        // Navigate to Signup
        buttonRegister.setOnTouchListener(touchListener)
        buttonRegister.setOnClickListener {
            val intent = Intent(this, SignupActivity::class.java)
            startActivity(intent)
        }

        // Navigate to Login
        buttonLogin.setOnTouchListener(touchListener)
        buttonLogin.setOnClickListener {
            val intent = Intent(this, LoginActivity::class.java)
            startActivity(intent)
        }
    }
}
