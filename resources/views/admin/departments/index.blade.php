@extends('partials.layouts.master')

@section('title', 'Daftar Departemen | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Departemen')

@section('content')
<div class="departments-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Daftar Departemen</h4>
            <p class="text-muted mb-0">Kelola departemen dalam organisasi</p>
        </div>
        <a href="{{ route('admin.departments.create') }}" class="btn btn-primary">
            <i class="ri-add-line me-1"></i> Tambah Departemen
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
                            <th>Nama</th>
                            <th>Organisasi</th>
                            <th>Parent</th>
                            <th class="text-center">Users</th>
                            <th class="text-center">Surat</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($departments as $dept)
                        <tr>
                            <td><span class="badge badge-gradient-primary">{{ $dept->code }}</span></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm avatar-gradient">
                                        <i class="ri-team-line"></i>
                                    </div>
                                    <strong>{{ $dept->name }}</strong>
                                </div>
                            </td>
                            <td>{{ $dept->organization->short_name ?? '-' }}</td>
                            <td>{{ $dept->parent->name ?? '-' }}</td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info">{{ $dept->users_count ?? 0 }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning-subtle text-warning">{{ $dept->letters_count ?? 0 }}</span>
                            </td>
                            <td class="text-center">
                                @if($dept->is_active)
                                <span class="badge badge-gradient-success">Aktif</span>
                                @else
                                <span class="badge bg-danger">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-flex gap-1 justify-content-center">
                                    <a href="{{ route('admin.departments.edit', $dept) }}" class="btn btn-soft-warning btn-sm">
                                        <i class="ri-pencil-line"></i>
                                    </a>
                                    <form action="{{ route('admin.departments.destroy', $dept) }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Departemen?" data-text="Yakin ingin menghapus departemen ini?" data-confirm="Ya, Hapus!" data-icon="warning">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-soft-danger btn-sm"><i class="ri-delete-bin-line"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-state py-5">
                                    <div class="empty-state-icon" style="width:80px;height:80px;">
                                        <i class="ri-team-line" style="font-size:2rem;"></i>
                                    </div>
                                    <h5>Belum Ada Departemen</h5>
                                    <p class="text-muted mb-3">Mulai dengan menambahkan departemen pertama</p>
                                    <a href="{{ route('admin.departments.create') }}" class="btn btn-primary btn-sm">
                                        <i class="ri-add-line me-1"></i> Tambah Departemen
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
