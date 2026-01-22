@extends('partials.layouts.master')

@section('title', 'Daftar Surat | NoSurat v4.0')
@section('sub-title', 'Daftar Surat')
@section('pagetitle', 'Daftar Surat')

@section('content')
<div class="letters-index">
    {{-- Header with Title & Actions --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h4 class="mb-1">📄 Daftar Surat</h4>
            <p class="text-muted mb-0">Kelola semua surat di departemen Anda</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <div class="btn-group" role="group">
                <a href="{{ route('admin.letters.import.template') }}" class="btn btn-outline-primary" title="Download Template">
                    <i class="ri-file-download-line me-1"></i> Template
                </a>
                <a href="{{ route('admin.letters.import.index') }}" class="btn btn-outline-primary" title="Import dari Excel">
                    <i class="ri-upload-2-line me-1"></i> Import
                </a>
                <a href="{{ route('admin.reports.export', ['scope' => 'imported']) }}" class="btn btn-outline-primary" title="Export ke Excel">
                    <i class="ri-download-2-line me-1"></i> Export
                </a>
            </div>
            <a href="{{ route('user.letters.create') }}" class="btn btn-gradient-primary">
                <i class="ri-add-line me-1"></i> Buat Surat
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body py-3">
            <form action="{{ route('user.letters.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small text-muted">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="pending_approval" {{ request('status') == 'pending_approval' ? 'selected' : '' }}>Menunggu Persetujuan</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Disetujui</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="signed" {{ request('status') == 'signed' ? 'selected' : '' }}>Ditandatangani</option>
                        <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Terkirim</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Jenis Surat</label>
                    <select name="letter_type_id" class="form-select">
                        <option value="">Semua Jenis</option>
                        @foreach($letterTypes as $type)
                        <option value="{{ $type->id }}" {{ request('letter_type_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->name }} ({{ $type->code }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-filter-3-line me-1"></i> Filter
                    </button>
                    <a href="{{ route('user.letters.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Letters Table --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Nomor Surat</th>
                            <th>Perihal</th>
                            <th>Jenis</th>
                            <th>Departemen</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($letters as $letter)
                        <tr>
                            <td>
                                <a href="{{ route('user.letters.show', $letter) }}" class="text-primary fw-medium">
                                    {{ $letter->number ?? $letter->nomor ?? '-' }}
                                </a>
                            </td>
                            <td>{{ Str::limit($letter->subject ?? $letter->perihal ?? '-', 50) }}</td>
                            <td>
                                <span class="badge" style="background-color: {{ $letter->letterType->color ?? '#6c757d' }}">
                                    {{ $letter->letterType->code ?? '-' }}
                                </span>
                            </td>
                            <td>{{ $letter->department->name ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $letter->status_badge_class ?? 'bg-secondary' }}">
                                    {{ ucfirst(str_replace('_', ' ', $letter->status ?? 'draft')) }}
                                </span>
                            </td>
                            <td>{{ $letter->letter_date ? $letter->letter_date->format('d/m/Y') : ($letter->tanggal ?? '-') }}</td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('user.letters.show', $letter) }}" class="btn btn-outline-primary" title="Lihat">
                                        <i class="ri-eye-line"></i>
                                    </a>
                                    @if($letter->isDraft())
                                    <a href="{{ route('user.letters.edit', $letter) }}" class="btn btn-outline-warning" title="Edit">
                                        <i class="ri-pencil-line"></i>
                                    </a>
                                    <form action="{{ route('user.letters.destroy', $letter) }}" method="POST" class="d-inline swal-confirm-form" data-title="Konfirmasi Hapus" data-text="Yakin ingin menghapus surat ini?" data-confirm="Ya, Hapus!" data-icon="warning">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Hapus">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="ri-file-text-line fs-1 text-muted d-block mb-3"></i>
                                <h5 class="text-muted">Belum ada surat</h5>
                                <a href="{{ route('user.letters.create') }}" class="btn btn-primary mt-2">
                                    <i class="ri-add-line me-1"></i> Buat Surat Pertama
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($letters->hasPages())
        <div class="card-footer bg-light p-3">
            <div class="d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    Menampilkan {{ $letters->firstItem() }} - {{ $letters->lastItem() }} dari {{ $letters->total() }} surat
                </small>
                <div>
                    {{ $letters->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(session('success'))
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        html: '<div style="font-size: 16px;">{{ session('success') }}</div>',
        showConfirmButton: true,
        confirmButtonText: 'OK',
        confirmButtonColor: '#667eea',
        timer: 5000,
        timerProgressBar: true,
        background: '#fff',
        customClass: {
            popup: 'animate__animated animate__fadeInDown',
            title: 'text-gradient'
        },
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });
    @endif

    @if(session('error'))
    Swal.fire({
        icon: 'error',
        title: 'Oops...',
        text: '{{ session('error') }}',
        confirmButtonColor: '#dc3545'
    });
    @endif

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
});
<style>
.text-gradient {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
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
</style>
@endsection
