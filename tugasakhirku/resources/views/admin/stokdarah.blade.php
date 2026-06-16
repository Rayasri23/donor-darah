@extends('admin.main')
@section('title', 'Stok Darah')

@section('content')
<section class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="font-weight-bold" style="color: #333; font-family: 'Outfit', sans-serif; font-size: 1.75rem; letter-spacing: -0.5px;">Stok Darah</h1>
        <div class="header-accent-bar"></div>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
          <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
          <li class="breadcrumb-item active">Stok Darah</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="content">
  <div class="container-fluid">

    @if(session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <!-- Overlay -->
    <div id="popupOverlay" class="popup-overlay" onclick="closePopup()" style="display: none;"></div>

    <div class="d-flex justify-content-end mb-3">
      <button onclick="showAddForm()" class="btn-premium-add">
        <i class="fas fa-plus"></i> Tambah Stok
      </button>
    </div>

    <div class="card">
      <div class="card-body">
        <table class="table table-bordered table-hover">

          <thead>
            <tr>
              <th>#</th>
              <th>Golongan Darah</th>
              <th>Rhesus</th>
              <th>Jumlah</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($stokDarah as $stok)
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $stok->golongan_darah }}</td>
                <td>{{ $stok->rhesus }}</td>
                <td>{{ $stok->jumlah }}</td>
                <td>
                  <button 
                    class="icon-btn" 
                    data-stok='@json($stok)' 
                    onclick="editStokFromData(this)"
                    title="Edit">
                    <i class="fas fa-edit text-info"></i>
                  </button>
                  
                  <button type="button" class="icon-btn" onclick="confirmDelete('{{ route('stokdarah.destroy', $stok->id) }}', this)" title="Hapus">
                      <i class="fas fa-trash-alt text-danger"></i>
                    </button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <!-- Tambah Stok Form -->
    <div id="formAdd" class="form-popup" style="display:none;">
      <form id="formAddStok" action="{{ route('stokdarah.store') }}" method="POST">
        @csrf
        <div class="form-header">
          <h2>Tambah Stok Darah</h2>
          <button type="button" onclick="hideForms()" class="close">&times;</button>
        </div>
        <div class="form-body">
          <div class="form-group">
            <div class="field-container">
              <label class="field-label">Golongan Darah</label>
              <input type="text" name="golongan_darah" class="form-control" placeholder="Contoh: A, B, AB, O" required>
              <div class="input-accent"></div>
            </div>
          </div>
          <div class="form-group">
            <div class="field-container">
              <label class="field-label">Rhesus</label>
              <select name="rhesus" class="form-control" required>
                <option value="" disabled selected>Pilih Rhesus</option>
                <option value="+">Positif (+)</option>
                <option value="-">Negatif (-)</option>
              </select>
              <div class="input-accent"></div>
            </div>
          </div>
          <div class="form-group">
            <div class="field-container">
              <label class="field-label">Jumlah Kantong</label>
              <input type="number" name="jumlah" class="form-control" placeholder="Masukkan jumlah kantong" required>
              <div class="input-accent"></div>
            </div>
          </div>
        </div>
        <div class="form-actions-container">
          <button type="submit" class="btn-action btn-action-primary">Simpan</button>
          <button type="button" onclick="hideForms()" class="btn-action btn-action-secondary">Batal</button>
        </div>
      </form>
    </div>

    <!-- Edit Stok Form -->
    <div id="formEdit" class="form-popup" style="display:none;">
      <form id="formEditStok" method="POST">
        @csrf @method('PUT')
        <div class="form-header">
          <h2>Edit Stok Darah</h2>
          <button type="button" onclick="hideForms()" class="close">&times;</button>
        </div>
        <div class="form-body">
          <div class="form-group">
            <div class="field-container">
              <label class="field-label">Golongan Darah</label>
              <input type="text" name="golongan_darah" class="form-control" required>
              <div class="input-accent"></div>
            </div>
          </div>
          <div class="form-group">
            <div class="field-container">
              <label class="field-label">Rhesus</label>
              <select name="rhesus" class="form-control" required>
                <option value="+">Positif (+)</option>
                <option value="-">Negatif (-)</option>
              </select>
              <div class="input-accent"></div>
            </div>
          </div>
          <div class="form-group">
            <div class="field-container">
              <label class="field-label">Jumlah Kantong</label>
              <input type="number" name="jumlah" class="form-control" required>
              <div class="input-accent"></div>
            </div>
          </div>
        </div>
        <div class="form-actions-container">
          <button type="submit" class="btn-action btn-action-primary">Update</button>
          <button type="button" onclick="hideForms()" class="btn-action btn-action-secondary">Batal</button>
        </div>
      </form>
    </div>

  </div>
</section>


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
  .form-header h2::before { content: ''; width: 4px; height: 20px; background: #b91c1c; border-radius: 10px; }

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
    display: none; /* Add display none by default */
  }
  .popup-overlay.active { opacity: 1; pointer-events: auto; }
</style>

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
    // Tutup yang lama tanpa delay timeout untuk reset state bersih
    const activeForms = document.querySelectorAll('.form-popup.active');
    activeForms.forEach(f => f.classList.remove('active'));
    
    const form = document.getElementById('formAdd');
    form.style.display = 'block';
    openPopup();
    setTimeout(() => form.classList.add('active'), 50);
  }

  function editStok(stok) {
    const activeForms = document.querySelectorAll('.form-popup.active');
    activeForms.forEach(f => f.classList.remove('active'));
    
    const formEdit = document.getElementById('formEdit');
    document.getElementById('formEditStok').action = `/stokdarah/update/${stok.id}`;
    document.querySelector('#formEditStok input[name="golongan_darah"]').value = stok.golongan_darah;
    document.querySelector('#formEditStok select[name="rhesus"]').value = stok.rhesus;
    document.querySelector('#formEditStok input[name="jumlah"]').value = stok.jumlah;
    
    formEdit.style.display = 'block';
    openPopup();
    setTimeout(() => formEdit.classList.add('active'), 50);
  }

  function editStokFromData(button) {
    const stok = JSON.parse(button.getAttribute('data-stok'));
    editStok(stok);
  }

  function hideForms() {
    const forms = document.querySelectorAll('.form-popup');
    forms.forEach(f => {
      f.classList.remove('active');
      // Jangan gunakan setTimeout untuk display none di sini yang bisa bentrok dengan opening logic
      // Biarkan CSS transition yang mengatur opacity, display diatur via class parent jika perlu 
      // atau cukup hilangkan class active saja.
    });
    
    // Reset display none setelah transisi selesai HANYA jika tidak ada modal active baru
    setTimeout(() => {
        const stillActive = document.querySelector('.form-popup.active');
        if (!stillActive) {
            forms.forEach(f => { if(!f.classList.contains('active')) f.style.display = 'none'; });
            closePopup();
        }
    }, 400);
  }
</script>
@endsection