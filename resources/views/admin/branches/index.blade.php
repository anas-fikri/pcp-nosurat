@extends('partials.layouts.master')

@section('title', 'Daftar Cabang | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Cabang')

@section('content')
<div class="branches-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Daftar Cabang</h4>
            <p class="text-muted mb-0">Kelola lokasi cabang organisasi</p>
        </div>
        <a href="{{ route('admin.branches.create') }}" class="btn btn-primary">
            <i class="ri-add-line me-1"></i> Tambah Cabang
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        <i class="ri-checkbox-circle-line me-2"></i>
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Cabang</th>
                            <th>Organisasi</th>
                            <th>Alamat</th>
                            <th class="text-center">Users</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($branches as $branch)
                        <tr>
                            <td><span class="badge badge-gradient-info">{{ $branch->code }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white;">
                                        <i class="ri-map-pin-line"></i>
                                    </div>
                                    <strong>{{ $branch->name }}</strong>
                                </div>
                            </td>
                            <td>
                                @if($branch->organizations->count() > 1)
                                    <span class="badge badge-gradient-primary">Semua Organisasi</span>
                                @else
                                    {{ $branch->organization->short_name ?? '-' }}
                                @endif
                            </td>
                            <td>
                                <span class="text-muted" title="{{ $branch->address }}">
                                    <i class="ri-map-pin-2-line me-1"></i>
                                    {{ Str::limit($branch->address, 30) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info">{{ $branch->users_count ?? 0 }}</span>
                            </td>
                            <td class="text-center">
                                @if($branch->is_active)
                                <span class="badge badge-gradient-success">Aktif</span>
                                @else
                                <span class="badge bg-danger">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-flex gap-1 justify-content-center">
                                    <a href="{{ route('admin.branches.edit', $branch) }}" class="btn btn-soft-warning btn-sm">
                                        <i class="ri-pencil-line"></i>
                                    </a>
                                    <form action="{{ route('admin.branches.destroy', $branch) }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Cabang?" data-text="Yakin ingin menghapus cabang ini?" data-confirm="Ya, Hapus!" data-icon="warning">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-soft-danger btn-sm"><i class="ri-delete-bin-line"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state py-5">
                                    <div class="empty-state-icon" style="width:80px;height:80px;">
                                        <i class="ri-map-pin-line" style="font-size:2rem;"></i>
                                    </div>
                                    <h5>Belum Ada Cabang</h5>
                                    <p class="text-muted mb-3">Mulai dengan menambahkan lokasi cabang pertama</p>
                                    <a href="{{ route('admin.branches.create') }}" class="btn btn-primary btn-sm">
                                        <i class="ri-add-line me-1"></i> Tambah Cabang
                                    </a>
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
@endsection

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
