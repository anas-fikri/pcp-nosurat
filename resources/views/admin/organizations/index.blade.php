@extends('partials.layouts.master')

@section('title', 'Daftar Organisasi | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Organisasi')

@section('content')
<div class="organizations-index">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Daftar Organisasi</h4>
            <p class="text-muted mb-0">Kelola semua organisasi dalam sistem</p>
        </div>
        @if(auth()->user()->isSuperAdmin())
        <a href="{{ route('admin.organizations.create') }}" class="btn btn-primary">
            <i class="ri-add-line me-1"></i> Tambah Organisasi
        </a>
        @endif
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ri-checkbox-circle-line me-2"></i>
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- Organizations Grid --}}
    <div class="row">
        @forelse($organizations as $org)
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card h-100 org-card">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-4">
                        <div class="avatar avatar-lg avatar-gradient me-3">
                            <i class="ri-building-line"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h5 class="mb-1">{{ $org->short_name }}</h5>
                            <div class="d-flex gap-2">
                                <span class="badge badge-gradient-primary">{{ $org->code }}</span>
                                @if($org->is_active)
                                <span class="badge bg-success">Aktif</span>
                                @else
                                <span class="badge bg-danger">Non Aktif</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <p class="text-muted mb-4">{{ $org->full_name }}</p>
                    <div class="row text-center g-3 border-top pt-4">
                        <div class="col-4">
                            <div class="stat-mini">
                                <h4 class="mb-1 text-primary">{{ $org->departments_count ?? 0 }}</h4>
                                <small class="text-muted">Departemen</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-mini">
                                <h4 class="mb-1 text-success">{{ $org->branches_count ?? 0 }}</h4>
                                <small class="text-muted">Cabang</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-mini">
                                <h4 class="mb-1 text-info">{{ $org->users_count ?? 0 }}</h4>
                                <small class="text-muted">Users</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-0 pt-0">
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.organizations.show', $org) }}" class="btn btn-soft-primary btn-sm flex-grow-1">
                            <i class="ri-eye-line me-1"></i> Lihat
                        </a>
                        <a href="{{ route('admin.organizations.edit', $org) }}" class="btn btn-soft-warning btn-sm flex-grow-1">
                            <i class="ri-pencil-line me-1"></i> Edit
                        </a>
                        @if(auth()->user()->isSuperAdmin())
                        <form action="{{ route('admin.organizations.destroy', $org) }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Organisasi?" data-text="Yakin ingin menghapus organisasi ini?" data-confirm="Ya, Hapus!" data-icon="warning">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-soft-danger btn-sm">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card">
                <div class="card-body empty-state">
                    <div class="empty-state-icon">
                        <i class="ri-building-line"></i>
                    </div>
                    <h5>Belum Ada Organisasi</h5>
                    <p class="text-muted mb-4">Mulai dengan menambahkan organisasi pertama ke sistem</p>
                    @if(auth()->user()->isSuperAdmin())
                    <a href="{{ route('admin.organizations.create') }}" class="btn btn-primary">
                        <i class="ri-add-line me-1"></i> Tambah Organisasi Pertama
                    </a>
                    @endif
                </div>
            </div>
        </div>
        @endforelse
    </div>
</div>

<style>
.org-card {
    transition: all 0.3s ease;
}
.org-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 50px rgba(102, 126, 234, 0.15);
}
.stat-mini h4 {
    font-size: 1.5rem;
    font-weight: 700;
}
</style>

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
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
</script>
@endsection
@endsection
