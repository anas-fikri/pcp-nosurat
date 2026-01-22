@extends('partials.layouts.master')

@section('title', 'Pengaturan Logo | NoSurat v4.0')
@section('sub-title', 'Pengaturan')
@section('pagetitle', 'Pengaturan Logo')

@section('content')
<div class="settings-logo">
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4">
        <i class="ri-check-line me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="ri-image-line me-2"></i>Pengaturan Logo & Branding</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.settings.logo.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        {{-- App Name --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Nama Aplikasi <span class="text-danger">*</span></label>
                            <input type="text" name="app_name" class="form-control form-control-lg @error('app_name') is-invalid @enderror" 
                                value="{{ old('app_name', $settings['app_name'] ?? 'NoSurat') }}" required>
                            @error('app_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Nama yang ditampilkan di sidebar dan halaman login</small>
                        </div>

                        <hr class="my-4">

                        {{-- Logo Light --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Logo (Light Mode)</label>
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <div class="logo-preview bg-light border rounded p-3" style="min-width: 150px; min-height: 60px; display: flex; align-items: center; justify-content: center;">
                                        @if(!empty($settings['logo']))
                                            <img src="{{ asset('storage/' . $settings['logo']) }}" alt="Logo" style="max-height: 50px; max-width: 140px;">
                                        @else
                                            <span class="text-muted"><i class="ri-image-line fs-3"></i></span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col">
                                    <input type="file" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/png,image/jpeg,image/svg+xml">
                                    @error('logo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">PNG, JPG, SVG. Maks 2MB. Rekomendasi: 200x50px</small>
                                </div>
                                @if(!empty($settings['logo']))
                                <div class="col-auto">
                                    <form action="{{ route('admin.settings.logo.remove') }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Logo?" data-text="Logo akan dihapus permanen" data-confirm="Ya, Hapus!" data-icon="warning">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="type" value="logo">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                                @endif
                            </div>
                        </div>

                        {{-- Logo Dark --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Logo (Dark Mode)</label>
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <div class="logo-preview bg-dark border rounded p-3" style="min-width: 150px; min-height: 60px; display: flex; align-items: center; justify-content: center;">
                                        @if(!empty($settings['logo_dark']))
                                            <img src="{{ asset('storage/' . $settings['logo_dark']) }}" alt="Logo Dark" style="max-height: 50px; max-width: 140px;">
                                        @else
                                            <span class="text-muted"><i class="ri-image-line fs-3 text-secondary"></i></span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col">
                                    <input type="file" name="logo_dark" class="form-control @error('logo_dark') is-invalid @enderror" accept="image/png,image/jpeg,image/svg+xml">
                                    @error('logo_dark')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Logo untuk dark mode. PNG, JPG, SVG. Maks 2MB</small>
                                </div>
                                @if(!empty($settings['logo_dark']))
                                <div class="col-auto">
                                    <form action="{{ route('admin.settings.logo.remove') }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Logo?" data-text="Logo akan dihapus permanen" data-confirm="Ya, Hapus!" data-icon="warning">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="type" value="logo_dark">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                                @endif
                            </div>
                        </div>

                        {{-- Favicon --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Favicon</label>
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <div class="logo-preview bg-light border rounded p-3" style="min-width: 60px; min-height: 60px; display: flex; align-items: center; justify-content: center;">
                                        @if(!empty($settings['favicon']))
                                            <img src="{{ asset('storage/' . $settings['favicon']) }}" alt="Favicon" style="max-height: 32px; max-width: 32px;">
                                        @else
                                            <span class="text-muted"><i class="ri-window-line fs-4"></i></span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col">
                                    <input type="file" name="favicon" class="form-control @error('favicon') is-invalid @enderror" accept="image/png,image/x-icon">
                                    @error('favicon')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">PNG atau ICO. Maks 512KB. Rekomendasi: 32x32px atau 64x64px</small>
                                </div>
                                @if(!empty($settings['favicon']))
                                <div class="col-auto">
                                    <form action="{{ route('admin.settings.logo.remove') }}" method="POST" class="d-inline swal-confirm-form" data-title="Hapus Favicon?" data-text="Favicon akan dihapus permanen" data-confirm="Ya, Hapus!" data-icon="warning">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="type" value="favicon">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                                @endif
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-secondary">
                                <i class="ri-arrow-left-line me-1"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ri-save-line me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            {{-- Preview --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="ri-eye-line me-2"></i>Preview</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <label class="form-label text-muted small">Sidebar (Light)</label>
                        <div class="bg-light border rounded p-3 d-flex align-items-center gap-3">
                            @if(!empty($settings['logo']))
                                <img src="{{ asset('storage/' . $settings['logo']) }}" alt="Logo" style="max-height: 40px;">
                            @else
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-primary text-white rounded p-2">
                                        <i class="ri-mail-send-line"></i>
                                    </div>
                                    <span class="fw-bold">{{ $settings['app_name'] ?? 'NoSurat' }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label text-muted small">Sidebar (Dark)</label>
                        <div class="bg-dark border rounded p-3 d-flex align-items-center gap-3">
                            @if(!empty($settings['logo_dark']))
                                <img src="{{ asset('storage/' . $settings['logo_dark']) }}" alt="Logo Dark" style="max-height: 40px;">
                            @else
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-primary text-white rounded p-2">
                                        <i class="ri-mail-send-line"></i>
                                    </div>
                                    <span class="fw-bold text-white">{{ $settings['app_name'] ?? 'NoSurat' }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    
                    <div>
                        <label class="form-label text-muted small">Browser Tab</label>
                        <div class="bg-light border rounded p-2 d-flex align-items-center gap-2">
                            @if(!empty($settings['favicon']))
                                <img src="{{ asset('storage/' . $settings['favicon']) }}" alt="Favicon" style="width: 16px; height: 16px;">
                            @else
                                <i class="ri-file-text-line"></i>
                            @endif
                            <span class="small">{{ $settings['app_name'] ?? 'NoSurat' }} | Dashboard</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tips --}}
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="ri-lightbulb-line me-2"></i>Tips</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="ri-check-line text-success me-2"></i>Gunakan logo dengan background transparan (PNG)</li>
                        <li class="mb-2"><i class="ri-check-line text-success me-2"></i>Ukuran logo ideal: 200x50 pixels</li>
                        <li class="mb-2"><i class="ri-check-line text-success me-2"></i>Favicon sebaiknya berbentuk persegi</li>
                        <li><i class="ri-check-line text-success me-2"></i>Sediakan versi light dan dark untuk tampilan optimal</li>
                    </ul>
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
