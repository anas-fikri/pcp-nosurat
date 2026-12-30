@extends('partials.layouts.master')

@section('title', 'Edit Profil | NoSurat v4.0')
@section('sub-title', 'Profil')
@section('pagetitle', 'Edit Profil')

@section('content')
<div class="user-profile-edit">
    <div class="row">
        {{-- Profile Card --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <div class="position-relative d-inline-block mb-4">
                        <div class="avatar-xxl bg-gradient rounded-circle mx-auto d-flex align-items-center justify-content-center" 
                             style="width: 120px; height: 120px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <i class="ri-user-line text-white" style="font-size: 3.5rem;"></i>
                        </div>
                        <span class="position-absolute bottom-0 end-0 badge rounded-circle bg-success p-2 border border-3 border-white">
                            <i class="ri-check-line"></i>
                        </span>
                    </div>
                    <h4 class="mb-1 fw-bold">{{ $user->full_name ?? $user->name }}</h4>
                    <p class="text-muted mb-3">
                        <i class="ri-at-line me-1"></i>{{ $user->username }}
                    </p>
                    
                    <div class="d-flex justify-content-center gap-2 mb-4">
                        @if($user->isSuperAdmin())
                        <span class="badge bg-danger px-3 py-2">
                            <i class="ri-shield-star-line me-1"></i>Super Admin
                        </span>
                        @elseif($user->isAdmin())
                        <span class="badge bg-warning text-dark px-3 py-2">
                            <i class="ri-shield-user-line me-1"></i>Admin
                        </span>
                        @else
                        <span class="badge bg-info px-3 py-2">
                            <i class="ri-user-line me-1"></i>User
                        </span>
                        @endif
                        
                        @if($user->is_active)
                        <span class="badge bg-success px-3 py-2">
                            <i class="ri-checkbox-circle-line me-1"></i>Aktif
                        </span>
                        @else
                        <span class="badge bg-secondary px-3 py-2">Tidak Aktif</span>
                        @endif
                    </div>
                    
                    <div class="border-top pt-4 mt-2">
                        <div class="row text-start g-3">
                            <div class="col-12">
                                <div class="d-flex align-items-center text-muted">
                                    <i class="ri-building-line me-2 text-primary"></i>
                                    <small>{{ $user->organization->name ?? 'Tidak ada organisasi' }}</small>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex align-items-center text-muted">
                                    <i class="ri-team-line me-2 text-primary"></i>
                                    <small>{{ $user->department?->full_path ?? 'Tidak ada departemen' }}</small>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex align-items-center text-muted">
                                    <i class="ri-briefcase-line me-2 text-primary"></i>
                                    <small>{{ $user->position->name ?? 'Tidak ada jabatan' }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <a href="{{ route('user.profile.show') }}" class="btn btn-outline-secondary w-100 mt-3">
                <i class="ri-arrow-left-line me-1"></i> Kembali ke Profil
            </a>
        </div>

        {{-- Edit Form --}}
        <div class="col-lg-8">
            {{-- Profile Information Form --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex align-items-center">
                        <div class="avatar-sm bg-primary-subtle rounded-circle d-flex align-items-center justify-content-center me-3">
                            <i class="ri-user-settings-line text-primary"></i>
                        </div>
                        <div>
                            <h5 class="card-title mb-0">Informasi Pribadi</h5>
                            <small class="text-muted">Perbarui informasi profil Anda</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('user.profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">
                                    <i class="ri-user-line me-1 text-muted"></i>Nama Depan <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg @error('first_name') is-invalid @enderror" 
                                       name="first_name" 
                                       value="{{ old('first_name', $user->first_name) }}"
                                       placeholder="Masukkan nama depan"
                                       required>
                                @error('first_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">
                                    <i class="ri-user-line me-1 text-muted"></i>Nama Belakang <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg @error('last_name') is-invalid @enderror" 
                                       name="last_name" 
                                       value="{{ old('last_name', $user->last_name) }}"
                                       placeholder="Masukkan nama belakang"
                                       required>
                                @error('last_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">
                                    <i class="ri-mail-line me-1 text-muted"></i>Email <span class="text-danger">*</span>
                                </label>
                                <input type="email" 
                                       class="form-control form-control-lg @error('email') is-invalid @enderror" 
                                       name="email" 
                                       value="{{ old('email', $user->email) }}"
                                       placeholder="email@example.com"
                                       required>
                                @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">
                                    <i class="ri-phone-line me-1 text-muted"></i>Telepon
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg @error('phone') is-invalid @enderror" 
                                       name="phone" 
                                       value="{{ old('phone', $user->phone) }}"
                                       placeholder="+62 812 3456 7890">
                                @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="mt-4 pt-3 border-top">
                            <button type="submit" class="btn btn-primary btn-lg px-4">
                                <i class="ri-save-line me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Password Change Form --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex align-items-center">
                        <div class="avatar-sm bg-warning-subtle rounded-circle d-flex align-items-center justify-content-center me-3">
                            <i class="ri-lock-password-line text-warning"></i>
                        </div>
                        <div>
                            <h5 class="card-title mb-0">Ubah Password</h5>
                            <small class="text-muted">Pastikan menggunakan password yang kuat</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('user.profile.update-password') }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="row g-4">
                            <div class="col-12">
                                <label class="form-label fw-medium">
                                    <i class="ri-key-line me-1 text-muted"></i>Password Saat Ini <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-lg">
                                    <input type="password" 
                                           class="form-control @error('current_password') is-invalid @enderror" 
                                           name="current_password" 
                                           id="current_password"
                                           placeholder="Masukkan password saat ini"
                                           required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="current_password">
                                        <i class="ri-eye-line"></i>
                                    </button>
                                    @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">
                                    <i class="ri-lock-line me-1 text-muted"></i>Password Baru <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-lg">
                                    <input type="password" 
                                           class="form-control @error('password') is-invalid @enderror" 
                                           name="password" 
                                           id="new_password"
                                           placeholder="Minimal 8 karakter"
                                           required
                                           minlength="8">
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="new_password">
                                        <i class="ri-eye-line"></i>
                                    </button>
                                    @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">
                                    <i class="ri-lock-line me-1 text-muted"></i>Konfirmasi Password <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-lg">
                                    <input type="password" 
                                           class="form-control" 
                                           name="password_confirmation" 
                                           id="confirm_password"
                                           placeholder="Ulangi password baru"
                                           required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirm_password">
                                        <i class="ri-eye-line"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border-0 bg-light mt-4" role="alert">
                            <div class="d-flex">
                                <i class="ri-information-line text-primary me-2 fs-5"></i>
                                <div>
                                    <strong class="text-dark">Tips Password Aman:</strong>
                                    <ul class="mb-0 mt-1 ps-3 text-muted small">
                                        <li>Gunakan minimal 8 karakter</li>
                                        <li>Kombinasikan huruf besar, huruf kecil, dan angka</li>
                                        <li>Hindari menggunakan informasi pribadi</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4 pt-3 border-top">
                            <button type="submit" class="btn btn-warning btn-lg px-4">
                                <i class="ri-lock-password-line me-1"></i> Ubah Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // SweetAlert2 for Success Session
        @if(session('success'))
            Swal.fire({
                title: 'Berhasil!',
                text: "{{ session('success') }}",
                icon: 'success',
                timer: 3000,
                showConfirmButton: false
            });
        @endif

        // SweetAlert2 for Error Session
        @if(session('error'))
            Swal.fire({
                title: 'Gagal!',
                text: "{{ session('error') }}",
                icon: 'error',
                confirmButtonColor: '#5156be',
            });
        @endif

        // Toggle Password Visibility
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('ri-eye-line');
                    icon.classList.add('ri-eye-off-line');
                } else {
                    input.type = 'password';
                    icon.classList.remove('ri-eye-off-line');
                    icon.classList.add('ri-eye-line');
                }
            });
        });
    });
</script>
@endsection
