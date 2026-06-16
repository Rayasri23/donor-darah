@extends('admin.main')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Edit Profil</h1>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- NUCLEAR GRID MASTER INTEGRATED AS A PAGE CARD -->
            <div class="nuclear-content-card page-mode-card">
                <div class="nuclear-grid-master">
                    
                    <!-- SIDEBAR PANEL -->
                    <div class="nuclear-sidebar-left">
                        <div class="sidebar-bg-effect"></div>
                        
                        <!-- Interactive Avatar Group -->
                        <div class="avatar-display-box" id="avatar-container">
                            <div class="avatar-glow-pulse"></div>
                            <img src="@if($user->profile_photo_path) {{ asset('storage/'.$user->profile_photo_path) }} @else {{ asset('admin/dist/img/user2-160x160.jpg') }} @endif" class="main-pfp" id="profile-pfp-preview">
                            <div class="pfp-online-dot"></div>
                            
                            <!-- Direct Click Label linked to hidden file input -->
                            <label for="pfp-hidden-input" class="quick-upload-cam" title="Klik untuk Mengubah Foto">
                                <i class="fas fa-camera"></i>
                                <span style="font-size: 0.6rem; margin-top: 4px; font-weight: bold;">Ubah Foto</span>
                            </label>
                        </div>

                        <div class="sidebar-meta-stack">
                            <h4 class="meta-name" id="sidebar-display-name">{{ $user->name }}</h4>
                            <div class="meta-badge">Super Admin</div>
                        </div>
                    </div>

                    <!-- CONTENT PANEL (THE FORM) -->
                    <div class="nuclear-form-right">
                        
                        <div class="content-header-inner">
                            <div class="header-icon-bg"><i class="fas fa-user-cog"></i></div>
                            <div class="header-txt-stack">
                                <h3>Perbarui Data Akun</h3>
                                <p>Pastikan data kredensial Anda selalu aktual.</p>
                            </div>
                        </div>

                        <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data" class="nuclear-inner-form" id="page-profile-form">
                            @csrf
                            @method('PUT')
                            <!-- HIDDEN FILE INPUT FOR PHOTO -->
                            <input type="file" id="pfp-hidden-input" name="photo" accept="image/*" style="display:none;">

                            <!-- FORM ROW 1: Full Width Name -->
                            <div class="atomic-field-group span-full">
                                <label>Nama Lengkap <span class="text-danger">*</span></label>
                                <div class="atomic-input-wrap">
                                    <div class="atomic-icon"><i class="far fa-user"></i></div>
                                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="@error('name') is-invalid-input @enderror" placeholder="Masukkan Nama Lengkap" required>
                                </div>
                                @error('name') <span class="err-msg">{{ $message }}</span> @enderror
                            </div>

                            <!-- FORM ROW 2: Half and Half -->
                            <div class="atomic-field-group">
                                <label>Alamat Email <span class="text-danger">*</span></label>
                                <div class="atomic-input-wrap">
                                    <div class="atomic-icon"><i class="far fa-envelope"></i></div>
                                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="@error('email') is-invalid-input @enderror" placeholder="admin@mail.com" required>
                                </div>
                                @error('email') <span class="err-msg">{{ $message }}</span> @enderror
                            </div>

                            <div class="atomic-field-group">
                                <label>Username</label>
                                <div class="atomic-input-wrap">
                                    <div class="atomic-icon"><i class="fas fa-at"></i></div>
                                    <input type="text" name="username" value="{{ old('username', $user->username) }}" class="@error('username') is-invalid-input @enderror" placeholder="Username unik">
                                </div>
                                @error('username') <span class="err-msg">{{ $message }}</span> @enderror
                            </div>

                            <!-- FORM ROW 3: Half and Half -->
                            <div class="atomic-field-group">
                                <label>Nomor Telepon</label>
                                <div class="atomic-input-wrap">
                                    <div class="atomic-icon"><i class="fas fa-phone-alt"></i></div>
                                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="@error('phone') is-invalid-input @enderror" placeholder="+62 xxx">
                                </div>
                                @error('phone') <span class="err-msg">{{ $message }}</span> @enderror
                            </div>

                            <div class="atomic-field-group">
                                <label>Status Akses</label>
                                <div class="atomic-input-wrap locked-input">
                                    <div class="atomic-icon"><i class="fas fa-shield-alt text-success"></i></div>
                                    <input type="text" value="Administrator Penuh" disabled>
                                </div>
                            </div>

                            <!-- SECURITY SECTION -->
                            <div class="span-full pt-2 border-top-dotted mt-2">
                                <p class="section-sm-title text-danger"><i class="fas fa-lock mr-2"></i>Ganti Kata Sandi (Kosongkan jika tidak diubah)</p>
                                <div class="security-grid">
                                    <div class="atomic-field-group">
                                        <div class="atomic-input-wrap">
                                            <div class="atomic-icon"><i class="fas fa-key"></i></div>
                                            <input type="password" name="password" class="@error('password') is-invalid-input @enderror" placeholder="Kata Sandi Baru">
                                        </div>
                                        @error('password') <span class="err-msg">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="atomic-field-group">
                                        <div class="atomic-input-wrap">
                                            <div class="atomic-icon"><i class="fas fa-check-double"></i></div>
                                            <input type="password" name="password_confirmation" placeholder="Ulangi Kata Sandi">
                                        </div>
                                    </div>
                                </div>
                                @error('photo') <span class="err-msg span-full mt-2 text-center">{{ $message }}</span> @enderror
                            </div>

                            <!-- ACTION BAR -->
                            <div class="nuclear-action-bar span-full mt-4">
                                <a href="{{ route('admin.profile.index') }}" class="atomic-btn-secondary text-decoration-none d-inline-flex align-items-center">
                                    <i class="fas fa-arrow-left mr-2"></i> Batal / Kembali
                                </a>
                                
                                <button type="submit" class="atomic-btn-primary" id="page-save-btn">
                                    <i class="fas fa-save mr-2"></i> 
                                    <span class="btn-txt">Simpan Perubahan</span>
                                    <div class="spinner-border spinner-border-sm ml-2" role="status" style="display:none;"></div>
                                </button>
                            </div>

                        </form>
                    </div>
                </div> 
            </div>
        </div>
    </section>
</div>

<style>
/* PAGE MODE OVERRIDES FOR NUCLEAR CSS */
.page-mode-card {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 15px 50px rgba(0,0,0,0.08) !important;
    max-width: 1000px;
    margin: 0 auto 40px auto;
}

/* Base Form Styles Reused from previous Modal Design */
.nuclear-grid-master {
    display: grid;
    grid-template-columns: 340px 1fr;
    min-height: 550px;
}

.nuclear-sidebar-left {
    background: linear-gradient(160deg, #ed3237 0%, #8a0b0f 100%);
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px;
    color: #ffffff;
}
.sidebar-bg-effect {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(circle at 20% 20%, rgba(255,255,255,0.1) 0%, transparent 50%);
}

.avatar-display-box {
    position: relative;
    width: 150px;
    height: 150px;
    margin-bottom: 25px;
    cursor: pointer;
    transition: transform 0.3s ease;
}
.avatar-display-box:hover {
    transform: scale(1.03);
}

.avatar-glow-pulse {
    position: absolute;
    inset: -8px;
    border-radius: 50%;
    border: 2px dashed rgba(255,255,255,0.3);
    animation: spinForever 20s linear infinite;
}
@keyframes spinForever { 100% { transform: rotate(360deg); } }

.main-pfp {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    border: 5px solid #fff;
    object-fit: cover;
    box-shadow: 0 15px 35px rgba(0,0,0,0.2);
}
.pfp-online-dot {
    position: absolute;
    bottom: 10px;
    right: 10px;
    width: 18px;
    height: 18px;
    background: #10b981;
    border: 3px solid #fff;
    border-radius: 50%;
}

.quick-upload-cam {
    position: absolute;
    inset: 5px;
    background: rgba(0, 0, 0, 0.6);
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 24px;
    opacity: 0;
    transition: all 0.3s ease;
    cursor: pointer;
    z-index: 20;
}
.avatar-display-box:hover .quick-upload-cam {
    opacity: 1;
    backdrop-filter: blur(2px);
}

.sidebar-meta-stack .meta-name {
    font-family: 'Outfit', sans-serif;
    font-size: 1.6rem;
    font-weight: 700;
    margin-bottom: 8px;
    text-shadow: 0 2px 4px rgba(0,0,0,0.15);
}
.sidebar-meta-stack .meta-badge {
    display: inline-block;
    background: rgba(255,255,255,0.2);
    border: 1px solid rgba(255,255,255,0.35);
    border-radius: 30px;
    padding: 6px 18px;
    font-size: 0.85rem;
    font-weight: 600;
    backdrop-filter: blur(4px);
}

.nuclear-form-right {
    padding: 45px 50px;
    background: #fff;
    font-family: 'Outfit', sans-serif;
}
.content-header-inner {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 1px solid #f1f5f9;
}
.header-icon-bg {
    width: 46px;
    height: 46px;
    background: #fef2f2;
    color: #ef4444;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
}
.header-txt-stack h3 {
    margin: 0;
    font-weight: 700;
    color: #1e293b;
    font-size: 1.3rem;
}
.header-txt-stack p {
    margin: 2px 0 0 0;
    color: #64748b;
    font-size: 0.85rem;
}

.nuclear-inner-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px 30px;
}
.span-full { grid-column: 1 / -1; }

.atomic-field-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.atomic-field-group label {
    font-weight: 600;
    font-size: 0.85rem;
    color: #475569;
    margin: 0;
}

.atomic-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
    height: 48px;
}
.atomic-icon {
    position: absolute;
    left: 16px;
    color: #94a3b8;
    font-size: 14px;
    z-index: 5;
    pointer-events: none;
}
.atomic-input-wrap input {
    width: 100%;
    height: 100%;
    border-radius: 10px;
    border: 1.5px solid #e2e8f0;
    background: #f8fafc;
    padding: 0 16px 0 44px;
    font-family: 'Outfit', sans-serif;
    font-size: 0.95rem;
    color: #1e293b;
    transition: all 0.25s ease;
    outline: none;
}
.atomic-input-wrap input:focus {
    border-color: #ef4444;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
}
.atomic-input-wrap input.is-invalid-input {
    border-color: #dc2626;
    background: #fef2f2;
}
.locked-input input {
    background: #f1f5f9;
    color: #94a3b8;
    cursor: not-allowed;
}

.err-msg {
    font-size: 0.8rem;
    color: #dc2626;
    font-weight: 500;
    margin-top: 4px;
    display: block;
}

.border-top-dotted {
    border-top: 2px dashed #e2e8f0;
    padding-top: 20px;
}
.section-sm-title {
    font-size: 0.85rem;
    font-weight: 600;
    margin-bottom: 15px;
}
.security-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* ACTIONS */
.nuclear-action-bar {
    padding-top: 20px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.atomic-btn-secondary {
    height: 46px;
    padding: 0 25px;
    border: none;
    background: #f1f5f9;
    color: #475569;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
}
.atomic-btn-secondary:hover { background: #e2e8f0; color: #1e293b; }

.atomic-btn-primary {
    height: 46px;
    padding: 0 30px;
    border: none;
    background: #ef4444;
    color: #fff;
    border-radius: 10px;
    font-weight: 600;
    font-family: 'Outfit', sans-serif;
    font-size: 0.95rem;
    cursor: pointer;
    box-shadow: 0 6px 15px rgba(239, 68, 68, 0.25);
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
}
.atomic-btn-primary:hover {
    background: #dc2626;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(239, 68, 68, 0.35);
}
.atomic-btn-primary:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    transform: none;
}

@media (max-width: 900px) {
    .nuclear-grid-master { grid-template-columns: 1fr; }
    .nuclear-sidebar-left { padding: 40px 20px; }
    .nuclear-form-right { padding: 30px 20px; }
}
@media (max-width: 600px) {
    .nuclear-inner-form, .security-grid { grid-template-columns: 1fr; }
    .nuclear-action-bar { flex-direction: column-reverse; gap: 15px; }
    .atomic-btn-primary, .atomic-btn-secondary { width: 100%; justify-content: center; }
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const pfpInput = document.getElementById('pfp-hidden-input');
    const pfpPreview = document.getElementById('profile-pfp-preview');
    const profileForm = document.getElementById('page-profile-form');
    const saveBtn = document.getElementById('page-save-btn');
    
    // 1. INSTANT IMAGE PREVIEW
    if (pfpInput) {
        pfpInput.addEventListener('change', function(e) {
            if (e.target.files && e.target.files[0]) {
                const reader = new FileReader();
                reader.onload = function(ev) {
                    pfpPreview.style.opacity = '0.5';
                    setTimeout(() => {
                        pfpPreview.setAttribute('src', ev.target.result);
                        pfpPreview.style.opacity = '1';
                    }, 150);
                }
                reader.readAsDataURL(e.target.files[0]);
            }
        });
    }

    // 2. LOADING STATE ON SUBMIT
    if (profileForm) {
        profileForm.addEventListener('submit', function() {
            const btnTxt = saveBtn.querySelector('.btn-txt');
            const spinner = saveBtn.querySelector('.spinner-border');
            
            saveBtn.disabled = true;
            btnTxt.innerText = 'Menyimpan...';
            if(spinner) spinner.style.display = 'inline-block';
        });
    }
});
</script>
@endsection
