@extends('partials.layouts.master')

@section('title', 'Yang Menyetujui | NoSurat v4.0')
@section('sub-title', 'Master Data')
@section('pagetitle', 'Yang Menyetujui')

@section('content')
<div class="approvers-list">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Daftar Yang Menyetujui</h5>
                    <a href="{{ route('admin.approvers.create') }}" class="btn btn-primary btn-sm">
                        <i class="ri-add-line me-1"></i> Tambah Baru
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Level Hierarki</th>
                                    <th>Organisasi</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($approvers as $index => $approver)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td><strong>{{ $approver->name }}</strong></td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info">Level {{ $approver->hierarchy_level }}</span>
                                    </td>
                                    <td>{{ $approver->organization->short_name ?? 'Semua Organisasi' }}</td>
                                    <td>
                                        @if($approver->is_active)
                                        <span class="badge bg-success-subtle text-success">Aktif</span>
                                        @else
                                        <span class="badge bg-danger-subtle text-danger">Non Aktif</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.approvers.edit', $approver) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <form action="{{ route('admin.approvers.destroy', $approver) }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Approver?" data-text="Yakin ingin menghapus?" data-confirm="Ya, Hapus!" data-icon="warning">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="ri-user-star-line fs-1 d-block mb-2"></i>
                                        Belum ada data approver
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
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
