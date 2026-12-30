@extends('partials.layouts.master')

@section('title', 'Manajemen Jabatan | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Jabatan')

@section('content')
<div class="positions-index">
    {{-- Header with Stats --}}
    <div class="row mb-4">
        <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
            <div class="card stat-card stat-card-primary h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary bg-opacity-10">
                            <i class="ri-user-star-line text-primary"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold">{{ $stats['total'] }}</h3>
                            <p class="text-muted mb-0">Total Jabatan</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
            <div class="card stat-card stat-card-success h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success bg-opacity-10">
                            <i class="ri-checkbox-circle-line text-success"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold">{{ $stats['active'] }}</h3>
                            <p class="text-muted mb-0">Jabatan Aktif</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card stat-card stat-card-warning h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning bg-opacity-10">
                            <i class="ri-vip-crown-line text-warning"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold">{{ $stats['executive'] }}</h3>
                            <p class="text-muted mb-0">Jabatan Eksekutif</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Card --}}
    <div class="card card-modern">
        <div class="card-header bg-transparent border-0 pt-4 pb-0">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="mb-1">Daftar Jabatan</h5>
                    <p class="text-muted mb-0 small">Kelola jabatan dan level hierarki</p>
                </div>
                <button type="button" class="btn btn-gradient-primary" data-bs-toggle="modal" data-bs-target="#positionModal" onclick="resetForm()">
                    <i class="ri-add-line me-1"></i> Tambah Jabatan
                </button>
            </div>
        </div>
        
        {{-- Filters --}}
        <div class="card-body pb-0">
            <form method="GET" class="row g-3 mb-4">
                <div class="col-lg-4 col-md-6">
                    <div class="input-group input-group-modern">
                        <span class="input-group-text bg-transparent border-end-0">
                            <i class="ri-search-line text-muted"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0" 
                               placeholder="Cari jabatan..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <select name="department" class="form-select form-select-modern">
                        <option value="">Semua Departemen</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->full_path }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <select name="status" class="form-select form-select-modern">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="ri-filter-3-line me-1"></i> Filter
                        </button>
                        <a href="{{ route('admin.positions.index') }}" class="btn btn-outline-secondary">
                            <i class="ri-refresh-line"></i>
                        </a>
                    </div>
                </div>
            </form>

            {{-- Alert Messages --}}
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show alert-modern" role="alert">
                <div class="d-flex align-items-center">
                    <i class="ri-checkbox-circle-fill me-2 fs-5"></i>
                    <div>{{ session('success') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif
            
            @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show alert-modern" role="alert">
                <div class="d-flex align-items-center">
                    <i class="ri-error-warning-fill me-2 fs-5"></i>
                    <div>{{ session('error') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif
        </div>

        {{-- Table --}}
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table table-modern table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Jabatan</th>
                            <th>Kode</th>
                            <th>Departemen</th>
                            <th class="text-center">Level</th>
                            <th class="text-center">Users</th>
                            <th class="text-center">Status</th>
                            <th class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($positions as $position)
                        <tr class="position-row" data-id="{{ $position->id }}">
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="avatar avatar-sm {{ $position->hierarchy_level <= 3 ? 'avatar-gradient-warning' : ($position->hierarchy_level <= 6 ? 'avatar-gradient-primary' : 'avatar-gradient-secondary') }}">
                                        @if($position->hierarchy_level <= 2)
                                        <i class="ri-vip-crown-fill"></i>
                                        @elseif($position->hierarchy_level <= 4)
                                        <i class="ri-medal-line"></i>
                                        @elseif($position->hierarchy_level <= 6)
                                        <i class="ri-user-star-line"></i>
                                        @else
                                        <i class="ri-user-line"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <h6 class="mb-0">{{ $position->name }}</h6>
                                        @if($position->description)
                                        <small class="text-muted">{{ Str::limit($position->description, 40) }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-code">{{ $position->code }}</span>
                            </td>
                            <td>
                                @if($position->department)
                                <span class="text-body">{{ $position->department->name }}</span>
                                @else
                                <span class="text-muted">Semua</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge badge-level {{ $position->hierarchy_level <= 3 ? 'badge-level-high' : ($position->hierarchy_level <= 6 ? 'badge-level-mid' : 'badge-level-low') }}">
                                    Level {{ $position->hierarchy_level }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info rounded-pill px-3">
                                    {{ $position->users_count ?? 0 }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($position->is_active)
                                <span class="badge badge-status badge-status-active">
                                    <i class="ri-checkbox-circle-fill me-1"></i>Aktif
                                </span>
                                @else
                                <span class="badge badge-status badge-status-inactive">
                                    <i class="ri-close-circle-fill me-1"></i>Tidak Aktif
                                </span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <div class="d-flex gap-1 justify-content-center">
                                    <button type="button" class="btn btn-icon btn-soft-primary btn-sm" 
                                            onclick="editPosition({{ $position->id }})" title="Edit">
                                        <i class="ri-pencil-line"></i>
                                    </button>
                                    <form action="{{ route('admin.positions.destroy', $position) }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Jabatan?" data-text="Yakin ingin menghapus jabatan ini?" data-confirm="Ya, Hapus!" data-icon="warning">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-icon btn-soft-danger btn-sm" title="Hapus">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state py-5">
                                    <div class="empty-state-icon">
                                        <i class="ri-user-star-line"></i>
                                    </div>
                                    <h5 class="mt-3">Belum Ada Jabatan</h5>
                                    <p class="text-muted mb-4">Mulai dengan menambahkan jabatan pertama</p>
                                    <button type="button" class="btn btn-gradient-primary" data-bs-toggle="modal" data-bs-target="#positionModal" onclick="resetForm()">
                                        <i class="ri-add-line me-1"></i> Tambah Jabatan Pertama
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Position Modal --}}
<div class="modal fade" id="positionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-modern">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="modalTitle">
                    <i class="ri-user-star-line me-2 text-primary"></i>Tambah Jabatan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="positionForm" method="POST" action="{{ route('admin.positions.store') }}">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="code" class="form-control form-control-modern" 
                                   placeholder="DIR" maxlength="10" required style="text-transform: uppercase;">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nama Jabatan <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control form-control-modern" 
                                   placeholder="Direktur" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Departemen</label>
                            <select name="department_id" id="department_id" class="form-select form-select-modern">
                                <option value="">Semua Departemen</option>
                                @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->full_path }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Kosongkan jika jabatan berlaku untuk semua departemen</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Level Hierarki <span class="text-danger">*</span></label>
                            <div class="hierarchy-selector">
                                @for($i = 1; $i <= 10; $i++)
                                <input type="radio" name="hierarchy_level" id="level{{ $i }}" value="{{ $i }}" 
                                       class="btn-check" {{ $i == 5 ? 'checked' : '' }}>
                                <label for="level{{ $i }}" class="btn btn-outline-primary btn-sm hierarchy-btn">{{ $i }}</label>
                                @endfor
                            </div>
                            <small class="text-muted">1 = Tertinggi (Direktur), 10 = Terendah (Entry Level)</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="description" id="description" class="form-control form-control-modern" 
                                      rows="2" placeholder="Deskripsi singkat jabatan..."></textarea>
                        </div>
                        <div class="col-12" id="statusField" style="display: none;">
                            <div class="form-check form-switch form-switch-lg">
                                <input type="checkbox" name="is_active" id="is_active" class="form-check-input" checked>
                                <label class="form-check-label" for="is_active">Jabatan Aktif</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gradient-primary" id="submitBtn">
                        <i class="ri-save-line me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Stats Cards */
.stat-card {
    border: none;
    border-radius: 16px;
    transition: all 0.3s ease;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}
.stat-card-primary::before { background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); }
.stat-card-success::before { background: linear-gradient(90deg, #11998e 0%, #38ef7d 100%); }
.stat-card-warning::before { background: linear-gradient(90deg, #f093fb 0%, #f5576c 100%); }
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(102, 126, 234, 0.15);
}
.stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

/* Card Modern */
.card-modern {
    border: none;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

/* Input Modern */
.input-group-modern {
    border-radius: 10px;
    overflow: hidden;
}
.form-control-modern, .form-select-modern {
    border-radius: 10px;
    border-color: #e5e7eb;
    padding: 0.65rem 1rem;
}
.form-control-modern:focus, .form-select-modern:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Table Modern */
.table-modern {
    border-collapse: separate;
    border-spacing: 0;
}
.table-modern thead th {
    background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
    border: none;
    font-weight: 600;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #64748b;
    padding: 1rem 0.75rem;
}
.table-modern tbody tr {
    transition: all 0.2s ease;
}
.table-modern tbody tr:hover {
    background: linear-gradient(90deg, rgba(102, 126, 234, 0.03) 0%, rgba(118, 75, 162, 0.03) 100%);
}
.table-modern tbody td {
    padding: 1rem 0.75rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}

/* Badges */
.badge-code {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    font-weight: 600;
    padding: 0.4rem 0.75rem;
    border-radius: 8px;
    font-size: 0.75rem;
}
.badge-level {
    padding: 0.4rem 0.75rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.7rem;
}
.badge-level-high {
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    color: #78350f;
}
.badge-level-mid {
    background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
    color: white;
}
.badge-level-low {
    background: #e2e8f0;
    color: #64748b;
}
.badge-status {
    padding: 0.4rem 0.75rem;
    border-radius: 20px;
    font-weight: 500;
    font-size: 0.75rem;
}
.badge-status-active {
    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    color: #065f46;
}
.badge-status-inactive {
    background: #fee2e2;
    color: #991b1b;
}

/* Avatar Gradients */
.avatar-gradient-warning {
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    color: white;
}
.avatar-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}
.avatar-gradient-secondary {
    background: linear-gradient(135deg, #94a3b8 0%, #64748b 100%);
    color: white;
}
.avatar-sm {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
}

/* Button Gradient */
.btn-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
    padding: 0.6rem 1.25rem;
    border-radius: 10px;
    font-weight: 500;
    transition: all 0.3s ease;
}
.btn-gradient-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.35);
    color: white;
}

/* Button Icon */
.btn-icon {
    width: 32px;
    height: 32px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
}

/* Modal Modern */
.modal-modern {
    border-radius: 20px;
    border: none;
    overflow: hidden;
}
.modal-modern .modal-header {
    padding: 1.5rem 1.5rem 0.5rem;
}
.modal-modern .modal-body {
    padding: 1rem 1.5rem;
}
.modal-modern .modal-footer {
    padding: 0.5rem 1.5rem 1.5rem;
}

/* Hierarchy Selector */
.hierarchy-selector {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.hierarchy-btn {
    width: 40px;
    height: 40px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px !important;
    font-weight: 600;
}
.btn-check:checked + .hierarchy-btn {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-color: transparent;
    color: white;
}

/* Empty State */
.empty-state {
    text-align: center;
}
.empty-state-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
}

/* Alert Modern */
.alert-modern {
    border: none;
    border-radius: 12px;
}

/* Form Switch Large */
.form-switch-lg .form-check-input {
    width: 3rem;
    height: 1.5rem;
    margin-top: 0;
}
</style>

@endsection

@section('scripts')
<script>
const positionModal = document.getElementById('positionModal');
const positionForm = document.getElementById('positionForm');
const modalTitle = document.getElementById('modalTitle');
const formMethod = document.getElementById('formMethod');
const statusField = document.getElementById('statusField');
const submitBtn = document.getElementById('submitBtn');

function resetForm() {
    positionForm.reset();
    positionForm.action = "{{ route('admin.positions.store') }}";
    formMethod.value = 'POST';
    modalTitle.innerHTML = '<i class="ri-user-star-line me-2 text-primary"></i>Tambah Jabatan';
    submitBtn.innerHTML = '<i class="ri-save-line me-1"></i> Simpan';
    statusField.style.display = 'none';
    
    // Reset hierarchy level to default (5)
    document.getElementById('level5').checked = true;
}

function editPosition(id) {
    fetch(`{{ url('admin/positions') }}/${id}/edit`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const position = data.position;
                
                document.getElementById('code').value = position.code;
                document.getElementById('name').value = position.name;
                document.getElementById('department_id').value = position.department_id || '';
                document.getElementById('description').value = position.description || '';
                document.getElementById('is_active').checked = position.is_active;
                
                // Set hierarchy level
                const levelInput = document.getElementById('level' + position.hierarchy_level);
                if (levelInput) levelInput.checked = true;
                
                positionForm.action = `{{ url('admin/positions') }}/${id}`;
                formMethod.value = 'PUT';
                modalTitle.innerHTML = '<i class="ri-pencil-line me-2 text-warning"></i>Edit Jabatan';
                submitBtn.innerHTML = '<i class="ri-save-line me-1"></i> Perbarui';
                statusField.style.display = 'block';
                
                new bootstrap.Modal(positionModal).show();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Gagal mengambil data jabatan');
        });
}

// Auto uppercase code input
document.getElementById('code').addEventListener('input', function(e) {
    e.target.value = e.target.value.toUpperCase();
});

// SweetAlert2 Confirm Form Handler
document.querySelectorAll('.swal-confirm-form').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const formEl = this;
        Swal.fire({
            title: formEl.dataset.title || 'Konfirmasi',
            text: formEl.dataset.text || 'Apakah Anda yakin?',
            icon: formEl.dataset.icon || 'question',
            showCancelButton: true,
            confirmButtonColor: '#667eea',
            cancelButtonColor: '#6c757d',
            confirmButtonText: formEl.dataset.confirm || 'Ya',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) formEl.submit();
        });
    });
});
</script>
@endsection
