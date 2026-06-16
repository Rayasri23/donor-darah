<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="shortcut icon" type="image/x-icon" href="{{ asset('admin/dist/img/logo.png') }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield("title") | Ayo Donor Darah</title>

<!-- Google Font: Outfit & Source Sans Pro -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
<!-- Font Awesome -->
<link rel="stylesheet" href="{{ asset('admin/plugins/fontawesome-free/css/all.min.css') }}">
<!-- Ionicons -->
<link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
<!-- Tempusdominus Bootstrap 4 -->
<link rel="stylesheet" href="{{ asset('admin/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css') }}">
<!-- iCheck -->
<link rel="stylesheet" href="{{ asset('admin/plugins/icheck-bootstrap/icheck-bootstrap.min.css') }}">
<!-- JQVMap -->
<link rel="stylesheet" href="{{ asset('admin/plugins/jqvmap/jqvmap.min.css') }}">
<!-- Theme style -->
<link rel="stylesheet" href="{{ asset('admin/dist/css/adminlte.min.css') }}?v={{ time() }}">
<!-- overlayScrollbars -->
<link rel="stylesheet" href="{{ asset('admin/plugins/overlayScrollbars/css/OverlayScrollbars.min.css') }}">
<!-- Daterange picker -->
<link rel="stylesheet" href="{{ asset('admin/plugins/daterangepicker/daterangepicker.css') }}">
<!-- Summernote -->
<link rel="stylesheet" href="{{ asset('admin/plugins/summernote/summernote-bs4.min.css') }}">

  <!-- Styles moved to adminlte.min.css for a cleaner layout -->
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

        <!-- Preloader Override -->
  <div class="premium-app-loader d-flex flex-column justify-content-center align-items-center">
    <div class="premium-loader-container">
        <div class="pulse-ring"></div>
        <img class="loader-logo" src="{{ asset('admin/dist/img/logo.png') }}" alt="Logo">
    </div>
  </div>

  <!-- Navbar -->
  @include('admin.navbar');
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('admin.sidebar');

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    @yield('content')
  </div>

 
  <!-- /.content-wrapper -->
  <footer class="main-footer">
    <strong>Copyright &copy; 2024-2025 <a href="https://adminlte.io">Raya Srikandi</a>.</strong>
    All rights reserved.
    <div class="float-right d-none d-sm-inline-block">
      <b>Version</b> 3.2.0
    </div>
  </footer>

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="{{ asset('admin/plugins/jquery/jquery.min.js') }}"></script>
<!-- jQuery UI 1.11.4 -->
<script src="{{ asset('admin/plugins/jquery-ui/jquery-ui.min.js') }}"></script>
<!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
<script>

    // Premium Universal Fade-Out Orchestrator
    window.addEventListener('load', function() {
        setTimeout(function() {
            const customLoader = document.querySelector('.premium-app-loader');
            if (customLoader) {
                customLoader.classList.add('loader-vanish');
                // Clean from DOM completely after transition finishes
                setTimeout(() => {
                    if (customLoader && customLoader.parentNode) {
                        customLoader.parentNode.removeChild(customLoader);
                    }
                }, 800);
            }
        }, 150); // Subtle safety buffer to ensure elements painted
    });

  $.widget.bridge('uibutton', $.ui.button)
</script>
<!-- Bootstrap 4 -->
<script src="{{ asset('admin/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<!-- ChartJS -->
<script src="{{ asset('admin/plugins/chart.js/Chart.min.js') }}"></script>
<!-- Sparkline -->
<script src="{{ asset('admin/plugins/sparklines/sparkline.js') }}"></script>
<!-- JQVMap -->
<script src="{{ asset('admin/plugins/jqvmap/jquery.vmap.min.js') }}"></script>
<script src="{{ asset('admin/plugins/jqvmap/maps/jquery.vmap.usa.js') }}"></script>
<!-- jQuery Knob Chart -->
<script src="{{ asset('admin/plugins/jquery-knob/jquery.knob.min.js') }}"></script>
<!-- daterangepicker -->
<script src="{{ asset('admin/plugins/moment/moment.min.js') }}"></script>
<script src="{{ asset('admin/plugins/daterangepicker/daterangepicker.js') }}"></script>
<!-- Tempusdominus Bootstrap 4 -->
<script src="{{ asset('admin/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js') }}"></script>
<!-- Summernote -->
<script src="{{ asset('admin/plugins/summernote/summernote-bs4.min.js') }}"></script>
<!-- overlayScrollbars -->
<script src="{{ asset('admin/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js') }}"></script>
<!-- AdminLTE App -->
<script src="{{ asset('admin/dist/js/adminlte.js') }}"></script>
</script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>

    // Premium Universal Fade-Out Orchestrator
    window.addEventListener('load', function() {
        setTimeout(function() {
            const customLoader = document.querySelector('.premium-app-loader');
            if (customLoader) {
                customLoader.classList.add('loader-vanish');
                // Clean from DOM completely after transition finishes
                setTimeout(() => {
                    if (customLoader && customLoader.parentNode) {
                        customLoader.parentNode.removeChild(customLoader);
                    }
                }, 800);
            }
        }, 150); // Subtle safety buffer to ensure elements painted
    });

function confirmDelete(url, buttonElement) {
    Swal.fire({
        title: 'Apakah Anda Yakin?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ED3237',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-danger',
            cancelButton: 'btn btn-secondary mr-3'
        },
        buttonsStyling: false
    }).then((result) => {
        if (result.isConfirmed) {
            // Setup CSRF Token for AJAX
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            $.ajax({
                url: url,
                type: 'DELETE',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Terhapus!',
                            text: response.message || 'Data berhasil dihapus.',
                            icon: 'success',
                            confirmButtonColor: '#28a745',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        // Remove row with animation
                        $(buttonElement).closest('tr').fadeOut(400, function() {
                            $(this).remove();
                        });
                    } else {
                        Swal.fire('Error!', response.message || 'Gagal menghapus data.', 'error');
                    }
                },
                error: function(xhr) {
                    let errorMsg = 'Terjadi kesalahan pada server.';
                    if(xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    Swal.fire('Error!', errorMsg, 'error');
                }
            });
        }
    });
}

function confirmLogout() {
    Swal.fire({
        html: `
            <div style="display: flex; justify-content: center; margin-bottom: 20px; margin-top: -15px;">
                <img src="{{ asset('admin/dist/img/logo.png') }}" alt="Ayo Donor Darah" style="height: 70px; width: auto; object-fit: contain; filter: drop-shadow(0 3px 5px rgba(0,0,0,0.04));">
            </div>
            <h3 style="font-family: 'Outfit', sans-serif; font-weight: 600; color: #1e293b; font-size: 1.25rem; margin-bottom: 5px; letter-spacing: -0.2px; line-height: 1.4;">Apakah Anda ingin keluar dari aplikasi?</h3>
        `,
        showCancelButton: true,
        confirmButtonText: 'Ya',
        cancelButtonText: 'Tidak',
        reverseButtons: true,
        customClass: {
            popup: 'premium-swal-popup',
            confirmButton: 'btn-swal-primary',
            cancelButton: 'btn-swal-secondary'
        },
        buttonsStyling: false,
        allowOutsideClick: true
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('logout-form-side').submit();
        }
    });
}

</script>



<!-- ============================================================
     PREMIUM PROFILE MODAL SYSTEM (View + Edit in One Popup)
     ============================================================ -->
<div class="pmodal-overlay" id="profileModalOverlay">
  <div class="pmodal-card">
    <button class="pmodal-close" onclick="closeProfileModal()">&times;</button>

    <div class="pmodal-grid">
      <!-- LEFT SIDEBAR -->
      <div class="pmodal-sidebar">
        <div class="pmodal-sidebar-bg"></div>
        <div class="pmodal-avatar-wrap" id="pmodal-avatar-wrap">
          <div class="pmodal-avatar-ring"></div>
          <img src="@if(Auth::check() && Auth::user()->profile_photo_path){{ asset('storage/'.Auth::user()->profile_photo_path) }}@else{{ asset('admin/dist/img/user2-160x160.jpg') }}@endif" class="pmodal-avatar-img" id="pmodal-avatar-img">
          <div class="pmodal-status-dot"></div>
          <label for="pmodal-photo-input" class="pmodal-cam-overlay" id="pmodal-cam-label" style="display:none;">
            <i class="fas fa-camera"></i>
            <span>Ubah Foto</span>
          </label>
        </div>
        <h4 class="pmodal-name" id="pmodal-sidebar-name">@auth{{ Auth::user()->name }}@else Administrator @endauth</h4>
        <div class="pmodal-badge">Super Admin</div>
        <div class="pmodal-joined"><i class="far fa-calendar-alt mr-1"></i> Bergabung @auth{{ Auth::user()->created_at->format('M Y') }}@else 2024 @endauth</div>
      </div>

      <!-- RIGHT CONTENT -->
      <div class="pmodal-content">
        <div class="pmodal-header">
          <div class="pmodal-header-icon"><i class="fas fa-user-circle"></i></div>
          <div>
            <h3 class="pmodal-title" id="pmodal-title">Profil Saya</h3>
            <p class="pmodal-subtitle" id="pmodal-subtitle">Informasi akun administrator</p>
          </div>
        </div>

        <!-- === VIEW MODE === -->
        <div id="pmodal-view-mode">
          <div class="pmodal-info-grid">
            <div class="pmodal-info-item">
              <div class="pmodal-info-icon"><i class="far fa-user"></i></div>
              <div><label>Nama Lengkap</label><p id="pview-name">@auth{{ Auth::user()->name }}@endauth</p></div>
            </div>
            <div class="pmodal-info-item">
              <div class="pmodal-info-icon"><i class="far fa-envelope"></i></div>
              <div><label>Email</label><p id="pview-email">@auth{{ Auth::user()->email }}@endauth</p></div>
            </div>
            <div class="pmodal-info-item">
              <div class="pmodal-info-icon"><i class="fas fa-at"></i></div>
              <div><label>Username</label><p id="pview-username">@auth{{ Auth::user()->username ?? '-' }}@endauth</p></div>
            </div>
            <div class="pmodal-info-item">
              <div class="pmodal-info-icon"><i class="fas fa-phone-alt"></i></div>
              <div><label>Telepon</label><p id="pview-phone">@auth{{ Auth::user()->phone ?? '-' }}@endauth</p></div>
            </div>
            <div class="pmodal-info-item">
              <div class="pmodal-info-icon text-success"><i class="fas fa-shield-alt"></i></div>
              <div><label>Status</label><p class="text-success font-weight-bold">Administrator Penuh</p></div>
            </div>
          </div>
          <div class="pmodal-actions">
            <button class="pbtn-secondary" onclick="closeProfileModal()"><i class="fas fa-times mr-1"></i> Tutup</button>
            <button class="pbtn-primary" onclick="switchToEditMode()"><i class="fas fa-user-edit mr-1"></i> Edit Profil</button>
          </div>
        </div>

        <!-- === EDIT MODE === -->
        <div id="pmodal-edit-mode" style="display:none;">
          <form id="pmodal-edit-form" enctype="multipart/form-data">
            <input type="file" id="pmodal-photo-input" name="photo" accept="image/*" style="display:none;">
            <div class="pmodal-form-grid">
              <div class="pfield span-full">
                <label>Nama Lengkap <span class="text-danger">*</span></label>
                <div class="pinput-wrap"><div class="pinput-icon"><i class="far fa-user"></i></div>
                <input type="text" name="name" id="pedit-name" value="@auth{{ Auth::user()->name }}@endauth" required></div>
                <span class="perr" id="perr-name"></span>
              </div>
              <div class="pfield">
                <label>Email <span class="text-danger">*</span></label>
                <div class="pinput-wrap"><div class="pinput-icon"><i class="far fa-envelope"></i></div>
                <input type="email" name="email" id="pedit-email" value="@auth{{ Auth::user()->email }}@endauth" required></div>
                <span class="perr" id="perr-email"></span>
              </div>
              <div class="pfield">
                <label>Username</label>
                <div class="pinput-wrap"><div class="pinput-icon"><i class="fas fa-at"></i></div>
                <input type="text" name="username" id="pedit-username" value="@auth{{ Auth::user()->username }}@endauth"></div>
                <span class="perr" id="perr-username"></span>
              </div>
              <div class="pfield">
                <label>Telepon</label>
                <div class="pinput-wrap"><div class="pinput-icon"><i class="fas fa-phone-alt"></i></div>
                <input type="text" name="phone" id="pedit-phone" value="@auth{{ Auth::user()->phone }}@endauth"></div>
                <span class="perr" id="perr-phone"></span>
              </div>
              <div class="pfield">
                <label>Status</label>
                <div class="pinput-wrap pinput-locked"><div class="pinput-icon"><i class="fas fa-shield-alt text-success"></i></div>
                <input type="text" value="Administrator" disabled></div>
              </div>
              <div class="pfield span-full pfield-divider">
                <p class="psection-label"><i class="fas fa-lock mr-1"></i> Ganti Password (kosongkan jika tidak diubah)</p>
                <div class="pfield-row">
                  <div class="pfield">
                    <div class="pinput-wrap"><div class="pinput-icon"><i class="fas fa-key"></i></div>
                    <input type="password" name="password" placeholder="Password Baru"></div>
                  </div>
                  <div class="pfield">
                    <div class="pinput-wrap"><div class="pinput-icon"><i class="fas fa-check-double"></i></div>
                    <input type="password" name="password_confirmation" placeholder="Ulangi Password"></div>
                  </div>
                </div>
                <span class="perr" id="perr-password"></span>
                <span class="perr" id="perr-photo"></span>
              </div>
            </div>
            <div class="pmodal-actions mt-3">
              <button type="button" class="pbtn-secondary" onclick="switchToViewMode()"><i class="fas fa-arrow-left mr-1"></i> Kembali</button>
              <button type="submit" class="pbtn-primary" id="pmodal-save-btn">
                <i class="fas fa-save mr-1"></i> <span id="pmodal-save-txt">Simpan Perubahan</span>
                <div class="spinner-border spinner-border-sm ml-2" id="pmodal-spinner" style="display:none;" role="status"></div>
              </button>
            </div>
          </form>
        </div>

      </div>
    </div>
  </div>
</div>

<style>
/* ====== PROFILE MODAL STYLES ====== */
.pmodal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.55);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);z-index:9999;display:none;align-items:center;justify-content:center;opacity:0;transition:opacity .3s ease}
.pmodal-overlay.active{display:flex;opacity:1}
.pmodal-card{background:#fff;border-radius:22px;overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.3);width:94%;max-width:960px;max-height:92vh;position:relative;transform:scale(.92) translateY(20px);transition:transform .35s cubic-bezier(.16,1,.3,1);overflow-y:auto}
.pmodal-overlay.active .pmodal-card{transform:scale(1) translateY(0)}
.pmodal-close{position:absolute;top:18px;right:18px;z-index:50;border:none;background:#f1f5f9;width:34px;height:34px;border-radius:50%;font-size:22px;color:#64748b;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.2s}
.pmodal-close:hover{background:#ef4444;color:#fff;transform:rotate(90deg)}
.pmodal-grid{display:grid;grid-template-columns:300px 1fr;min-height:520px}
.pmodal-sidebar{background:linear-gradient(160deg,#ed3237 0%,#8a0b0f 100%);position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 30px;color:#fff;text-align:center}
.pmodal-sidebar-bg{position:absolute;inset:0;background-image:radial-gradient(circle at 20% 20%,rgba(255,255,255,.12) 0%,transparent 50%)}
.pmodal-avatar-wrap{position:relative;width:130px;height:130px;margin-bottom:20px;cursor:pointer;transition:transform .3s}
.pmodal-avatar-wrap:hover{transform:scale(1.03)}
.pmodal-avatar-ring{position:absolute;inset:-7px;border-radius:50%;border:2px dashed rgba(255,255,255,.35);animation:pmSpin 20s linear infinite}
@keyframes pmSpin{100%{transform:rotate(360deg)}}
.pmodal-avatar-img{width:100%;height:100%;border-radius:50%;border:4px solid #fff;object-fit:cover;box-shadow:0 12px 30px rgba(0,0,0,.2);transition:opacity .2s}
.pmodal-status-dot{position:absolute;bottom:8px;right:8px;width:16px;height:16px;background:#10b981;border:3px solid #fff;border-radius:50%}
.pmodal-cam-overlay{position:absolute;inset:4px;background:rgba(0,0,0,.55);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;font-size:20px;opacity:0;transition:.3s;cursor:pointer;z-index:20}
.pmodal-cam-overlay span{font-size:.6rem;margin-top:3px;font-weight:700}
.pmodal-avatar-wrap:hover .pmodal-cam-overlay{opacity:1}
.pmodal-name{font-family:'Outfit',sans-serif;font-size:1.5rem;font-weight:700;margin:0 0 8px;text-shadow:0 2px 4px rgba(0,0,0,.15)}
.pmodal-badge{display:inline-block;background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.3);border-radius:30px;padding:5px 16px;font-size:.82rem;font-weight:600;backdrop-filter:blur(4px);margin-bottom:10px}
.pmodal-joined{font-size:.82rem;opacity:.75}
.pmodal-content{padding:40px 45px;font-family:'Outfit',sans-serif}
.pmodal-header{display:flex;align-items:center;gap:16px;margin-bottom:28px;padding-bottom:14px;border-bottom:1px solid #f1f5f9}
.pmodal-header-icon{width:44px;height:44px;background:#fef2f2;color:#ef4444;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.1rem}
.pmodal-title{margin:0;font-weight:700;color:#1e293b;font-size:1.25rem}
.pmodal-subtitle{margin:2px 0 0;color:#64748b;font-size:.82rem}
/* VIEW MODE */
.pmodal-info-grid{display:flex;flex-direction:column;gap:14px}
.pmodal-info-item{display:flex;align-items:center;padding:12px 16px;background:#f8fafc;border-radius:12px;border:1px solid #f1f5f9;transition:transform .15s}
.pmodal-info-item:hover{transform:translateX(4px);box-shadow:0 3px 10px rgba(0,0,0,.04)}
.pmodal-info-icon{width:38px;height:38px;background:#fff;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;color:#64748b;margin-right:16px;box-shadow:0 3px 8px rgba(0,0,0,.04);flex-shrink:0}
.pmodal-info-item label{margin:0;font-size:.75rem;color:#94a3b8;font-weight:500}
.pmodal-info-item p{margin:2px 0 0;font-size:.95rem;color:#334155;font-weight:600}
/* EDIT MODE */
.pmodal-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 24px}
.span-full{grid-column:1/-1}
.pfield{display:flex;flex-direction:column;gap:5px}
.pfield label{font-weight:600;font-size:.8rem;color:#475569;margin:0}
.pinput-wrap{position:relative;display:flex;align-items:center;height:44px}
.pinput-icon{position:absolute;left:14px;color:#94a3b8;font-size:13px;z-index:5;pointer-events:none}
.pinput-wrap input{width:100%;height:100%;border-radius:10px;border:1.5px solid #e2e8f0;background:#f8fafc;padding:0 14px 0 40px;font-family:'Outfit',sans-serif;font-size:.9rem;color:#1e293b;outline:none;transition:.25s}
.pinput-wrap input:focus{border-color:#ef4444;background:#fff;box-shadow:0 0 0 3px rgba(239,68,68,.1)}
.pinput-locked input{background:#f1f5f9;color:#94a3b8;cursor:not-allowed}
.perr{font-size:.75rem;color:#dc2626;font-weight:500;display:block;min-height:0}
.pfield-divider{border-top:2px dashed #e2e8f0;padding-top:16px;margin-top:4px}
.psection-label{font-size:.8rem;font-weight:600;color:#ef4444;margin-bottom:10px}
.pfield-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
/* ACTIONS */
.pmodal-actions{display:flex;justify-content:flex-end;gap:12px;padding-top:18px;border-top:1px solid #f1f5f9;margin-top:10px}
.pbtn-secondary{height:42px;padding:0 22px;border:none;background:#f1f5f9;color:#475569;border-radius:10px;font-weight:600;font-family:'Outfit',sans-serif;cursor:pointer;transition:.2s;display:flex;align-items:center}
.pbtn-secondary:hover{background:#e2e8f0;color:#1e293b}
.pbtn-primary{height:42px;padding:0 26px;border:none;background:#ef4444;color:#fff;border-radius:10px;font-weight:600;font-family:'Outfit',sans-serif;font-size:.9rem;cursor:pointer;box-shadow:0 5px 14px rgba(239,68,68,.25);display:flex;align-items:center;transition:.25s}
.pbtn-primary:hover{background:#dc2626;transform:translateY(-1px);box-shadow:0 7px 18px rgba(239,68,68,.35)}
.pbtn-primary:disabled{opacity:.7;cursor:not-allowed;transform:none}
/* RESPONSIVE */
@media(max-width:850px){.pmodal-grid{grid-template-columns:1fr}.pmodal-sidebar{padding:30px 20px;min-height:auto}}
@media(max-width:580px){.pmodal-form-grid,.pfield-row{grid-template-columns:1fr}.pmodal-content{padding:25px 20px}.pmodal-actions{flex-direction:column-reverse}.pbtn-primary,.pbtn-secondary{width:100%;justify-content:center}}
</style>

<script>
// ====== PROFILE MODAL CONTROLLER ======
function openProfileModal() {
    const overlay = document.getElementById('profileModalOverlay');
    overlay.style.display = 'flex';
    requestAnimationFrame(() => overlay.classList.add('active'));
    document.body.style.overflow = 'hidden';
    switchToViewMode();
}
function closeProfileModal() {
    const overlay = document.getElementById('profileModalOverlay');
    overlay.classList.remove('active');
    setTimeout(() => { overlay.style.display = 'none'; document.body.style.overflow = ''; }, 300);
}
function switchToEditMode() {
    document.getElementById('pmodal-view-mode').style.display = 'none';
    document.getElementById('pmodal-edit-mode').style.display = 'block';
    document.getElementById('pmodal-title').innerText = 'Edit Profil';
    document.getElementById('pmodal-subtitle').innerText = 'Perbarui informasi akun Anda';
    document.getElementById('pmodal-cam-label').style.display = 'flex';
    document.querySelector('.pmodal-header-icon i').className = 'fas fa-user-cog';
}
function switchToViewMode() {
    document.getElementById('pmodal-view-mode').style.display = 'block';
    document.getElementById('pmodal-edit-mode').style.display = 'none';
    document.getElementById('pmodal-title').innerText = 'Profil Saya';
    document.getElementById('pmodal-subtitle').innerText = 'Informasi akun administrator';
    document.getElementById('pmodal-cam-label').style.display = 'none';
    document.querySelector('.pmodal-header-icon i').className = 'fas fa-user-circle';
    // Clear errors
    document.querySelectorAll('.perr').forEach(e => e.innerText = '');
}

// Close on overlay click
document.getElementById('profileModalOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeProfileModal();
});

// Photo preview
document.getElementById('pmodal-photo-input').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        const img = document.getElementById('pmodal-avatar-img');
        reader.onload = function(ev) {
            img.style.opacity = '0.4';
            setTimeout(() => { img.src = ev.target.result; img.style.opacity = '1'; }, 150);
        };
        reader.readAsDataURL(e.target.files[0]);
    }
});

// AJAX Form Submit
document.getElementById('pmodal-edit-form').addEventListener('submit', function(e) {
    e.preventDefault();
    // Clear errors
    document.querySelectorAll('.perr').forEach(el => el.innerText = '');

    const saveBtn = document.getElementById('pmodal-save-btn');
    const saveTxt = document.getElementById('pmodal-save-txt');
    const spinner = document.getElementById('pmodal-spinner');
    saveBtn.disabled = true;
    saveTxt.innerText = 'Menyimpan...';
    spinner.style.display = 'inline-block';

    const formData = new FormData(this);
    const photoInput = document.getElementById('pmodal-photo-input');
    if (photoInput.files[0]) formData.append('photo', photoInput.files[0]);

    fetch("{{ route('admin.profile.update') }}", {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(r => r.json().then(data => ({status: r.status, body: data})))
    .then(res => {
        saveBtn.disabled = false;
        saveTxt.innerText = 'Simpan Perubahan';
        spinner.style.display = 'none';

        if (res.status === 200 && res.body.status === 'success') {
            // Update view mode data
            document.getElementById('pview-name').innerText = res.body.user.name;
            document.getElementById('pview-email').innerText = res.body.user.email;
            document.getElementById('pview-username').innerText = res.body.user.username || '-';
            document.getElementById('pview-phone').innerText = res.body.user.phone || '-';
            document.getElementById('pmodal-sidebar-name').innerText = res.body.user.name;
            // Update navbar
            const navName = document.querySelector('.user-name');
            if (navName) navName.innerText = res.body.user.name;
            // Update avatar everywhere
            if (res.body.user.photo_url) {
                const ts = '?v=' + Date.now();
                document.getElementById('pmodal-avatar-img').src = res.body.user.photo_url + ts;
                const navAvatar = document.getElementById('navbar-avatar-img');
                if (navAvatar) navAvatar.src = res.body.user.photo_url + ts;
            }
            // Switch back to view
            switchToViewMode();
            // Toast
            if (typeof Swal !== 'undefined') {
                Swal.fire({icon:'success',title:'Berhasil!',text:res.body.message,toast:true,position:'top-end',showConfirmButton:false,timer:3500,timerProgressBar:true});
            }
        } else if (res.status === 422) {
            const errors = res.body.errors;
            Object.keys(errors).forEach(field => {
                const el = document.getElementById('perr-' + field);
                if (el) el.innerText = errors[field][0];
            });
            if (typeof Swal !== 'undefined') {
                Swal.fire({icon:'error',title:'Gagal',text:'Periksa kembali formulir Anda.',toast:true,position:'top-end',showConfirmButton:false,timer:3000});
            }
        }
    })
    .catch(() => {
        saveBtn.disabled = false;
        saveTxt.innerText = 'Simpan Perubahan';
        spinner.style.display = 'none';
        if (typeof Swal !== 'undefined') Swal.fire('Error!','Terjadi kesalahan pada server.','error');
    });
});
</script>

</body>
</html>
