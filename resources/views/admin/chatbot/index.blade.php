@extends('partials.layouts.master')

@section('title', 'Chatbot Q&A | NoSurat v4.0')
@section('sub-title', 'Administrasi')
@section('pagetitle', 'Chatbot Q&A')

@section('content')
<div class="chatbot-admin">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="mb-1">🤖 Chatbot Q&A</h4>
            <p class="text-muted mb-0">Kelola pertanyaan dan jawaban untuk chatbot</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.chatbot.logs') }}" class="btn btn-soft-info">
                <i class="ri-history-line me-1"></i> Log Percakapan
            </a>
            <a href="{{ route('admin.chatbot.settings') }}" class="btn btn-soft-secondary">
                <i class="ri-settings-3-line me-1"></i> Pengaturan
            </a>
            <button type="button" class="btn btn-gradient-primary" data-bs-toggle="modal" data-bs-target="#qnaModal">
                <i class="ri-add-line me-1"></i> Tambah Q&A
            </button>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="card stat-card stat-card-primary h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary bg-opacity-10">
                            <i class="ri-question-answer-line text-primary"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold">{{ $stats['total'] }}</h3>
                            <p class="text-muted mb-0">Total Q&A</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="card stat-card stat-card-success h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success bg-opacity-10">
                            <i class="ri-checkbox-circle-line text-success"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0 fw-bold">{{ $stats['active'] }}</h3>
                            <p class="text-muted mb-0">Q&A Aktif</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card card-modern mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-lg-4 col-md-6">
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-control form-control-modern" 
                           placeholder="Cari pertanyaan atau jawaban..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Kategori</label>
                    <select name="category" class="form-select form-select-modern">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ri-filter-3-line me-1"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Q&A Table --}}
    <div class="card card-modern">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-modern mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 120px;">Kategori</th>
                            <th>Pertanyaan</th>
                            <th style="width: 30%;">Jawaban</th>
                            <th class="text-center" style="width: 80px;">Prioritas</th>
                            <th class="text-center" style="width: 80px;">Status</th>
                            <th class="text-center" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($qnas as $qna)
                        <tr>
                            <td class="ps-4">
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $qna->category }}</span>
                            </td>
                            <td>
                                <strong>{{ $qna->question }}</strong>
                                @if($qna->keywords)
                                <div class="mt-1">
                                    @foreach($qna->keywords as $kw)
                                    <span class="badge bg-secondary-subtle text-secondary me-1">{{ $kw }}</span>
                                    @endforeach
                                </div>
                                @endif
                            </td>
                            <td>
                                <div class="text-truncate-3">{{ Str::limit($qna->answer, 150) }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info">{{ $qna->priority }}</span>
                            </td>
                            <td class="text-center">
                                @if($qna->is_active)
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                                @else
                                <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-icon btn-soft-primary btn-sm me-1" 
                                        onclick="editQna({{ $qna->id }})" title="Edit">
                                    <i class="ri-pencil-line"></i>
                                </button>
                                <form action="{{ route('admin.chatbot.destroy', $qna) }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Q&A?" data-text="Hapus Q&A ini?" data-confirm="Ya, Hapus!" data-icon="warning">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon btn-soft-danger btn-sm" title="Hapus">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="ri-question-answer-line fs-1 d-block mb-2 opacity-50"></i>
                                    Belum ada Q&A. Klik "Tambah Q&A" untuk membuat pertanyaan pertama.
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($qnas->hasPages())
        <div class="card-footer border-0 bg-transparent">
            {{ $qnas->links() }}
        </div>
        @endif
    </div>
</div>

{{-- Q&A Modal --}}
<div class="modal fade" id="qnaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content modal-modern">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="modalTitle">
                    <i class="ri-question-answer-line me-2 text-primary"></i>Tambah Q&A
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="qnaForm" method="POST" action="{{ route('admin.chatbot.store') }}">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Kategori <span class="text-danger">*</span></label>
                            <input type="text" name="category" id="category" class="form-control form-control-modern" 
                                   placeholder="Contoh: Umum, Surat, Akun" required list="categoryList">
                            <datalist id="categoryList">
                                @foreach($categories as $cat)
                                <option value="{{ $cat }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Prioritas</label>
                            <input type="number" name="priority" id="priority" class="form-control form-control-modern" 
                                   value="50" min="1" max="100">
                            <small class="text-muted">1-100, semakin tinggi semakin diprioritaskan</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Pertanyaan <span class="text-danger">*</span></label>
                            <input type="text" name="question" id="question" class="form-control form-control-modern" 
                                   placeholder="Bagaimana cara membuat surat baru?" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Keywords (pisahkan dengan koma)</label>
                            <input type="text" name="keywords" id="keywords" class="form-control form-control-modern" 
                                   placeholder="buat surat, surat baru, cara, langkah">
                            <small class="text-muted">Kata kunci tambahan untuk meningkatkan akurasi matching</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Jawaban <span class="text-danger">*</span></label>
                            <textarea name="answer" id="answer" class="form-control form-control-modern" rows="5" 
                                      placeholder="Untuk membuat surat baru, klik menu 'Surat' > 'Buat Surat Baru'..." required></textarea>
                        </div>
                        <div class="col-12" id="activeField" style="display: none;">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" checked>
                                <label class="form-check-label" for="is_active">Aktif</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gradient-primary">
                        <i class="ri-save-line me-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Reuse styles from positions page */
.stat-card { border: none; border-radius: 16px; transition: all 0.3s ease; overflow: hidden; position: relative; }
.stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; }
.stat-card-primary::before { background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); }
.stat-card-success::before { background: linear-gradient(90deg, #11998e 0%, #38ef7d 100%); }
.stat-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(102, 126, 234, 0.15); }
.stat-icon { width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
.card-modern { border: none; border-radius: 20px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
.modal-modern { border-radius: 20px; border: none; }
.table-modern thead th { background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%); border: none; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; padding: 1rem 0.75rem; }
.table-modern tbody td { padding: 1rem 0.75rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
.form-control-modern, .form-select-modern { border-radius: 10px; border-color: #e5e7eb; padding: 0.65rem 1rem; }
.form-control-modern:focus, .form-select-modern:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
.btn-gradient-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white; padding: 0.6rem 1.25rem; border-radius: 10px; font-weight: 500; }
.btn-gradient-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(102, 126, 234, 0.35); color: white; }
.text-truncate-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
.btn-icon { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
</style>
@endsection

@section('scripts')
<script>
function editQna(id) {
    fetch(`{{ url('admin/chatbot') }}/${id}/edit`)
        .then(res => res.json())
        .then(data => {
            document.getElementById('modalTitle').innerHTML = '<i class="ri-pencil-line me-2 text-primary"></i>Edit Q&A';
            document.getElementById('qnaForm').action = `{{ url('admin/chatbot') }}/${id}`;
            document.getElementById('formMethod').value = 'PUT';
            document.getElementById('category').value = data.category;
            document.getElementById('question').value = data.question;
            document.getElementById('keywords').value = data.keywords;
            document.getElementById('answer').value = data.answer;
            document.getElementById('priority').value = data.priority;
            document.getElementById('is_active').checked = data.is_active;
            document.getElementById('activeField').style.display = 'block';
            
            new bootstrap.Modal(document.getElementById('qnaModal')).show();
        });
}

// Reset modal on close
document.getElementById('qnaModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('modalTitle').innerHTML = '<i class="ri-question-answer-line me-2 text-primary"></i>Tambah Q&A';
    document.getElementById('qnaForm').action = '{{ route("admin.chatbot.store") }}';
    document.getElementById('formMethod').value = 'POST';
    document.getElementById('qnaForm').reset();
    document.getElementById('priority').value = 50;
    document.getElementById('activeField').style.display = 'none';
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
