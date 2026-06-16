@extends('admin.main')
@section('title', 'Data Pengguna')

@section('content')
<section class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="font-weight-bold" style="color: #333; font-family: 'Outfit', sans-serif; font-size: 1.75rem; letter-spacing: -0.5px;">Data Pengguna</h1>
        <div class="header-accent-bar"></div>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
          <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
          <li class="breadcrumb-item active">Data Pengguna</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="content">
  <div class="container-fluid">
    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    @endif

    @if(session('error'))
      <div class="alert alert-danger alert-dismissible fade show">
        {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    @endif

    <div id="popupOverlay" class="popup-overlay" onclick="closePopup()" style="display: none;"></div>


    <div class="card">
      <div class="card-body">
        <table class="table table-bordered table-hover">

          <thead>
            <tr>
              <th>#</th>
              <th>Nama</th>
              <th>Email</th>
              <th>Jenis Kelamin</th>
              <th>Gol. Darah</th>
              <th>Tanggal Lahir</th>
              <th>Alamat</th>
              <th>kel/kec</th>
              <th>kota/kab</th>
              <th>Telepon</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($datapengguna as $user)
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $user->nama }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->jenis_kelamin }}</td>
                <td>{{ $user->golongan_darah }}</td>
                <td>{{ $user->tanggal_lahir->format('d-m-Y') }}</td>
                <td>{{ $user->alamat }}</td>
                <td>{{ $user->kel_kec }}</td>
                <td>{{ $user->kota_kab }}</td>
                <td>{{ $user->telepon }}</td>
                <td>
                  <button class="icon-btn" 
                          data-pengguna='@json($user)' 
                          onclick="editPenggunaFromData(this)"
                          title="Edit">
                    <i class="fas fa-edit text-info"></i>
                  </button>
                  
                  <button type="button" class="icon-btn" onclick="confirmDelete('{{ route('datapengguna.destroy', $user->id) }}', this)" title="Hapus">
                      <i class="fas fa-trash-alt text-danger"></i>
                    </button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <!-- Form Tambah -->
    <div id="formAdd" class="form-popup form-popup-wide">
      <form id="formAddPengguna" action="{{ route('datapengguna.store') }}" method="POST">
        @csrf
        <div class="form-header">
          <h3>Tambah Pengguna Baru</h3>
          <button type="button" onclick="hideForms()" class="close">&times;</button>
        </div>
        <div class="form-body">
          @include('admin.datapengguna_form_fields')
        </div>
        <div class="form-actions-container">
          <button type="submit" class="btn-action btn-action-primary">Simpan</button>
          <button type="button" onclick="hideForms()" class="btn-action btn-action-secondary">Batal</button>
        </div>
      </form>
    </div>

    <!-- Form Edit -->
    <div id="formEdit" class="form-popup form-popup-wide">
      <form id="formEditPengguna" method="POST">
        @csrf @method('PUT')
        <div class="form-header">
          <h3>Edit Data Pengguna</h3>
          <button type="button" onclick="hideForms()" class="close">&times;</button>
        </div>
        <div class="form-body">
          @include('admin.datapengguna_form_fields')
        </div>
        <div class="form-actions-container">
          <button type="submit" class="btn-action btn-action-primary">Update</button>
          <button type="button" onclick="hideForms()" class="btn-action btn-action-secondary">Batal</button>
        </div>
      </form>
    </div>

  </div>
</section>


<script>
  function openPopup() {
    const overlay = document.getElementById('popupOverlay');
    overlay.style.display = 'block';
    setTimeout(() => overlay.classList.add('active'), 10);
    document.body.style.overflow = 'hidden';
  }

  function closePopup() {
    const overlay = document.getElementById('popupOverlay');
    overlay.classList.remove('active');
    setTimeout(() => {
      if (!overlay.classList.contains('active')) overlay.style.display = 'none';
    }, 400);
    document.body.style.overflow = '';
  }

  function showAddForm() {
    const activeForms = document.querySelectorAll('.form-popup.active');
    activeForms.forEach(f => f.classList.remove('active'));
    
    const form = document.getElementById('formAdd');
    form.style.display = 'block';
    openPopup();
    setTimeout(() => form.classList.add('active'), 50);
    resetForm('formAddPengguna');
  }

  function editPenggunaFromData(button) {
    const pengguna = JSON.parse(button.getAttribute('data-pengguna'));
    const form = document.getElementById('formEditPengguna');
    const formContainer = document.getElementById('formEdit');
    
    // Format tanggal lahir
    const tanggalLahir = new Date(pengguna.tanggal_lahir);
    const formattedDate = `${tanggalLahir.getFullYear()}-${String(tanggalLahir.getMonth()+1).padStart(2,'0')}-${String(tanggalLahir.getDate()).padStart(2,'0')}`;
    
    // Set form action
    form.action = `/admin/datapengguna/${pengguna.id}`;

    // Mapping fields
    const fields = {
      'nama': pengguna.nama,
      'email': pengguna.email,
      'jenis_kelamin': pengguna.jenis_kelamin,
      'golongan_darah': pengguna.golongan_darah,
      'tanggal_lahir': formattedDate,
      'alamat': pengguna.alamat,
      'kel_kec': pengguna.kel_kec,
      'kota_kab': pengguna.kota_kab,
      'provinsi': pengguna.provinsi,
      'telepon': pengguna.telepon
    };

    // Set values
    Object.entries(fields).forEach(([fieldName, value]) => {
      const element = form.querySelector(`[name="${fieldName}"]`);
      if(element) {
        element.value = value;
      }
    });

    const activeForms = document.querySelectorAll('.form-popup.active');
    activeForms.forEach(f => f.classList.remove('active'));

    formContainer.style.display = 'block';
    openPopup();
    setTimeout(() => formContainer.classList.add('active'), 50);
  }

  function hideForms() {
    const forms = document.querySelectorAll('.form-popup');
    forms.forEach(f => {
      f.classList.remove('active');
    });
    
    setTimeout(() => {
        const stillActive = document.querySelector('.form-popup.active');
        if (!stillActive) {
            forms.forEach(f => { if(!f.classList.contains('active')) f.style.display = 'none'; });
            closePopup();
        }
    }, 400);
  }

  function resetForm(formId) {
    const form = document.getElementById(formId);
    if(form) form.reset();
  }
</script>

<style>
  /* NEXT-GEN PREMIUM MODAL & FORM REDESIGN (ISOLATED) */
  :root {
    --glass-bg: rgba(255, 255, 255, 0.95);
    --input-bg: #fdfdfd;
    --input-depth: inset 2px 2px 5px rgba(0,0,0,0.03), inset -2px -2px 5px rgba(255,255,255,0.8);
    --pmi-gradient: linear-gradient(135deg, #e11d48 0%, #b91c1c 100%);
    --emerald-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
  }

  .form-popup {
    position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
    z-index: 1001; background: var(--glass-bg); backdrop-filter: blur(15px);
    border-radius: 28px; border: 1px solid rgba(255,255,255,0.4);
    box-shadow: 0 40px 100px -20px rgba(0,0,0,0.15);
    width: 90%; max-width: 520px; overflow: hidden;
    font-family: 'Outfit', sans-serif; opacity: 0; pointer-events: none;
    transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
  }
  
  .form-popup.active { opacity: 1; pointer-events: auto; transform: translate(-50%, -50%) scale(1); }
  .form-popup-wide { max-width: 880px; }

  .form-header {
    padding: 28px 35px; background: rgba(255,255,255,0.5);
    border-bottom: 1px solid rgba(0,0,0,0.03);
    display: flex; align-items: center; justify-content: space-between;
  }
  .form-header h2, .form-header h3 {
    margin: 0; font-size: 1.4rem; font-weight: 800; color: #1e293b;
    letter-spacing: -0.8px; display: flex; align-items: center; gap: 12px;
  }
  .form-header h3::before { content: ''; width: 4px; height: 20px; background: #b91c1c; border-radius: 10px; }

  .form-header .close {
    border: none; background: #f1f5f9; width: 34px; height: 34px;
    border-radius: 12px; display: flex; align-items: center; justify-content: center;
    font-size: 18px; color: #64748b; cursor: pointer; transition: 0.3s;
  }
  .form-header .close:hover { background: #ef4444; color: #fff; transform: rotate(90deg) scale(1.1); }

  .form-body { padding: 30px 35px; max-height: 75vh; overflow-y: auto; scrollbar-width: thin; }
  
  /* STABLE MODERN FORM GROUPS */
  .form-group { 
    margin-bottom: 22px; opacity: 0; transform: translateY(8px);
    transition: all 0.4s ease-out; position: relative;
  }
  .form-popup.active .form-group { opacity: 1; transform: translateY(0); }

  /* PREMIUM STABLE INPUT STYLING */
  .field-container { 
    position: relative; width: 100%; display: flex; flex-direction: column; 
    gap: 8px; /* Consistent gap between label and input */
  }
  
  .field-label {
    font-size: 0.88rem; font-weight: 700; color: #475569;
    letter-spacing: 0.2px; transition: color 0.2s ease;
    display: block; margin-left: 2px;
  }

  .form-control {
    width: 100%; height: 52px; background: #f8fafc;
    border: 1.5px solid #e2e8f0; border-radius: 12px;
    padding: 0 16px; font-size: 0.95rem; font-weight: 500;
    color: #1e293b; transition: all 0.2s ease;
    outline: none; box-shadow: none;
  }
  
  textarea.form-control { height: auto; min-height: 110px; padding: 14px 16px; line-height: 1.6; }

  .form-control:focus {
    border-color: #b91c1c; background: #fff;
    box-shadow: 0 0 0 4px rgba(185, 28, 28, 0.08);
  }

  .form-control:focus + .field-label,
  .form-group:focus-within .field-label {
    color: #b91c1c;
  }
  
  /* Select specific adjustment */
  select.form-control { cursor: pointer; appearance: auto; }
  
  /* Simplified Accent Line */
  .input-accent {
    position: absolute; bottom: 0; left: 0; width: 0; height: 2px;
    background: #b91c1c; transition: all 0.3s ease; border-radius: 10px;
  }
  .form-control:focus ~ .input-accent { width: 100%; }

  /* BUTTON REDESIGN */
  .form-actions-container {
    padding: 25px 35px; background: rgba(248, 250, 252, 0.8);
    border-top: 1px solid rgba(0,0,0,0.03);
    display: flex; justify-content: flex-end; gap: 15px;
  }
  
  .btn-action {
    height: 52px; padding: 0 32px; border-radius: 14px;
    font-weight: 700; font-size: 0.95rem; cursor: pointer;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: none; display: flex; align-items: center; gap: 10px;
  }
  
  .btn-action-primary {
    background: var(--emerald-gradient); color: #fff;
    box-shadow: 0 10px 20px -5px rgba(16, 185, 129, 0.4);
    position: relative; overflow: hidden;
  }
  .btn-action-primary::after {
    content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
    background: linear-gradient(rgba(255,255,255,0.2), transparent);
    transform: rotate(45deg); transition: 0.5s;
  }
  .btn-action-primary:hover {
    transform: translateY(-4px) scale(1.02);
    box-shadow: 0 15px 30px -5px rgba(16, 185, 129, 0.5);
  }
  .btn-action-primary:active { transform: translateY(0) scale(0.98); }
  
  .btn-action-secondary {
    background: #fff; color: #64748b; border: 1.5px solid #e2e8f0;
  }
  .btn-action-secondary:hover {
    background: #f1f5f9; color: #1e293b; border-color: #cbd5e1;
  }

  .popup-overlay {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.4);
    backdrop-filter: blur(8px); z-index: 1000;
    opacity: 0; pointer-events: none; transition: 0.4s;
    display: none;
  }
  .popup-overlay.active { opacity: 1; pointer-events: auto; }
</style>
@endsection