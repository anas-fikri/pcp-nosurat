@extends('partials.layouts.master')

@section('title', 'Manajemen User')

@section('content')
@if($errors->any())
<div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
    @include('partials.top-wrapper')
    @include('partials.title-meta', ['title' => 'Manajemen User', 'subtitle' => 'Admin'])

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-primary"><i class="ri-team-line me-2"></i>Daftar Pengguna</h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="ri-user-add-line me-1"></i> Tambah User Baru
                    </button>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form action="{{ route('admin.users.index') }}" method="GET" class="row g-3 mb-4 p-3 bg-light rounded-2 mx-0">
                        <div class="col-md-5">
                            <label class="form-label small text-muted">Pencarian</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="ri-search-line"></i></span>
                                <input type="text" class="form-control border-start-0 ps-0" name="search" placeholder="Cari nama, username, atau email..." value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Filter Role</label>
                            <select class="form-select" name="role" onchange="this.form.submit()">
                                <option value="">Semua Role</option>
                                <option value="super_admin" {{ request('role') == 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                                <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                                <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>User</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                             <a href="{{ route('admin.users.index') }}" class="btn btn-light w-100">Reset</a>
                        </div>
                    </form>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-nowrap mb-0">
                            <thead class="table-light text-muted">
                                <tr>
                                    <th class="ps-4">User Info</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Unit Kerja</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm bg-light rounded-circle text-primary d-flex align-items-center justify-content-center me-3 font-size-18">
                                                    @if($user->avatar_path)
                                                        <img src="{{ $user->avatar_path }}" alt="" class="rounded-circle" height="32">
                                                    @else
                                                        <span class="fw-bold">{{ substr($user->name, 0, 1) }}</span>
                                                    @endif
                                                </div>
                                                <div>
                                                    <h6 class="mb-1 text-dark">{{ $user->name }}</h6>
                                                    <p class="text-muted mb-0 font-size-13">
                                                        <span class="text-primary">{{ '@'.$user->username }}</span> 
                                                        &bull; {{ $user->email }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($user->is_super_admin)
                                                <span class="badge bg-danger px-2 py-1 fs-11">Super Admin</span>
                                            @elseif($user->is_admin)
                                                <span class="badge bg-warning text-dark px-2 py-1 fs-11">Admin</span>
                                            @else
                                                <span class="badge bg-info px-2 py-1 fs-11">User</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($user->is_active)
                                                <span class="badge bg-success rounded-pill"><i class="mdi mdi-circle-small me-1"></i>Aktif</span>
                                            @else
                                                <span class="badge bg-secondary rounded-pill">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                @if($user->organizations->count() > 1)
                                                    <span class="fw-medium text-success"><i class="ri-global-line me-1"></i>Semua Organisasi</span>
                                                    <small class="text-muted">{{ $user->organizations->count() }} organisasi</small>
                                                @else
                                                    <span class="fw-medium">{{ $user->organization->name ?? '-' }}</span>
                                                    <small class="text-muted">{{ $user->department?->full_path ?? '-' }}</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-end pe-4">
                                            <button type="button" class="btn btn-sm btn-soft-primary edit-user-btn"
                                                data-bs-toggle="modal" data-bs-target="#editUserModal"
                                                data-user='@json($user)' title="Edit">
                                                <i class="ri-edit-line"></i>
                                            </button>
                                            
                                            @if(auth()->id() !== $user->id)
                                            <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" class="d-inline swal-confirm-form" data-title="Konfirmasi Hapus" data-text="Apakah Anda yakin ingin menghapus user ini?" data-confirm="Ya, Hapus!" data-icon="warning">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-soft-danger" title="Hapus">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="ri-user-unfollow-line fs-1 d-block mb-2"></i>
                                                Tidak ada data user yang ditemukan.
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <!-- Custom styled pagination wrapper -->
                    <div class="d-flex justify-content-between align-items-center mt-4 border-top pt-3">
                        <div class="text-muted small">
                            Menampilkan {{ $users->firstItem() ?? 0 }} sampai {{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} user
                        </div>
                        <div>
                            {{ $users->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="{{ route('admin.users.store') }}" method="POST">
                    @csrf
                    <div class="modal-header bg-light">
                        <h5 class="modal-title text-primary"><i class="ri-user-add-line me-2"></i>Tambah User Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="username" required placeholder="Contoh: anas.fikri">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" required placeholder="user@pcpexpress.com">
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label required">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" required placeholder="Nama Lengkap User">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Password Default <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="password" id="add_password" required placeholder="******" minlength="6">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('add_password', this)">
                                        <i class="ri-eye-off-line"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" onclick="generateRandomPasswordAdd()">
                                        <i class="ri-refresh-line me-1"></i>Generate
                                    </button>
                                </div>
                                <small class="text-muted">Minimal 6 karakter, disarankan 12 karakter untuk keamanan</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Role <span class="text-danger">*</span></label>
                                <select class="form-select" name="role" required>
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                    @if(auth()->user()->isSuperAdmin())
                                    <option value="super_admin">Super Admin</option>
                                    @endif
                                </select>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h6 class="text-muted mb-3">Unit Kerja</h6>
                        
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label required">Organisasi <span class="text-danger">*</span></label>
                                <select class="form-select" name="organization_id" id="organization_id" required>
                                    <option value="">- Pilih Organisasi -</option>
                                    <option value="all">✓ Semua Organisasi</option>
                                    @foreach($organizations as $org)
                                        <option value="{{ $org->id }}">{{ $org->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-12 mb-3" id="multi_org_container" style="display: none;">
                                <label class="form-label">Pilih Organisasi yang diakses</label>
                                <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                    @foreach($organizations as $org)
                                        <div class="form-check">
                                            <input class="form-check-input org-checkbox" type="checkbox" name="organization_ids[]" value="{{ $org->id }}" id="org_{{ $org->id }}">
                                            <label class="form-check-label" for="org_{{ $org->id }}">
                                                {{ $org->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Departemen <span class="text-danger">*</span></label>
                                <select class="form-select" name="department_id" required>
                                    <option value="">- Pilih Departemen -</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->organization->code }}: {{ $dept->code_path }} - {{ $dept->full_path }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Posisi <span class="text-danger">*</span></label>
                                <select class="form-select" name="position_id" required>
                                    <option value="">- Pilih Posisi -</option>
                                    @foreach($positions as $pos)
                                        <option value="{{ $pos->id }}">{{ $pos->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4"><i class="ri-save-line me-1"></i> Simpan User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="editUserForm" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="modal-header bg-light">
                        <h5 class="modal-title text-primary"><i class="ri-edit-box-line me-2"></i>Edit User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-soft-info d-flex align-items-center mb-4" role="alert">
                            <i class="ri-information-line me-2 fs-4"></i>
                            <div>
                                Anda sedang mengedit user: <strong id="edit_username_display"></strong>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control bg-light" id="edit_username" disabled>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control bg-light" id="edit_name" disabled>
                            </div>
                             <div class="col-md-6 mb-3">
                                <label class="form-label">Role</label>
                                <select class="form-select" name="role" id="edit_role">
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                    @if(auth()->user()->isSuperAdmin())
                                    <option value="super_admin">Super Admin</option>
                                    @endif
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="is_active" id="edit_is_active">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h6 class="text-muted mb-3">Unit Kerja</h6>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Organisasi</label>
                                <select class="form-select" name="organization_id" id="edit_organization_id">
                                    <option value="">- Pilih Organisasi -</option>
                                    <option value="all">✓ Semua Organisasi</option>
                                    @foreach($organizations as $org)
                                        <option value="{{ $org->id }}">{{ $org->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-12 mb-3" id="edit_multi_org_container" style="display: none;">
                                <label class="form-label">Pilih Organisasi yang diakses</label>
                                <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                    @foreach($organizations as $org)
                                        <div class="form-check">
                                            <input class="form-check-input edit-org-checkbox" type="checkbox" name="organization_ids[]" value="{{ $org->id }}" id="edit_org_{{ $org->id }}">
                                            <label class="form-check-label" for="edit_org_{{ $org->id }}">
                                                {{ $org->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Departemen <span class="text-danger">*</span></label>
                                <select class="form-select" name="department_id" id="edit_department_id" required>
                                    <option value="">- Pilih Departemen -</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->organization->code }}: {{ $dept->code_path }} - {{ $dept->full_path }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Posisi <span class="text-danger">*</span></label>
                                <select class="form-select" name="position_id" id="edit_position_id" required>
                                    <option value="">- Pilih Posisi -</option>
                                    @foreach($positions as $pos)
                                        <option value="{{ $pos->id }}">{{ $pos->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <hr class="my-4">
                        <div class="bg-light p-3 rounded">
                            <h6 class="text-danger mb-2">Reset Password</h6>
                            <p class="small text-muted mb-2">Isi kolom di bawah ini HANYA jika ingin mengganti password user.</p>
                            <div class="input-group">
                                <input type="password" class="form-control" name="password" id="edit_password" placeholder="Password Baru">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('edit_password', this)">
                                    <i class="ri-eye-off-line"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary" onclick="generateRandomPassword()">
                                    <i class="ri-refresh-line me-1"></i>Generate
                                </button>
                            </div>
                            <div class="mt-2">
                                <small class="text-primary">
                                    <i class="ri-information-line me-1"></i>
                                    Generate random password minimal 12 digit untuk keamanan yang lebih baik
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4"><i class="ri-save-line me-1"></i> Simpan Perubahan</button>
                    </div>
                </form>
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

            // Handle Add User Modal - Organization Select Change
            const orgSelect = document.getElementById('organization_id');
            const multiOrgContainer = document.getElementById('multi_org_container');
            
            if (orgSelect) {
                orgSelect.addEventListener('change', function() {
                    if (this.value === 'all') {
                        multiOrgContainer.style.display = 'block';
                        // Check all checkboxes
                        document.querySelectorAll('.org-checkbox').forEach(cb => {
                            cb.checked = true;
                        });
                    } else {
                        multiOrgContainer.style.display = 'none';
                        // Uncheck all checkboxes
                        document.querySelectorAll('.org-checkbox').forEach(cb => {
                            cb.checked = false;
                        });
                    }
                });
            }

            // Handle Edit User Modal - Organization Select Change
            const editOrgSelect = document.getElementById('edit_organization_id');
            const editMultiOrgContainer = document.getElementById('edit_multi_org_container');
            
            if (editOrgSelect) {
                editOrgSelect.addEventListener('change', function() {
                    if (this.value === 'all') {
                        editMultiOrgContainer.style.display = 'block';
                        // Check all checkboxes
                        document.querySelectorAll('.edit-org-checkbox').forEach(cb => {
                            cb.checked = true;
                        });
                    } else {
                        editMultiOrgContainer.style.display = 'none';
                        // Uncheck all checkboxes
                        document.querySelectorAll('.edit-org-checkbox').forEach(cb => {
                            cb.checked = false;
                        });
                    }
                });
            }

            var editModal = document.getElementById('editUserModal');
            editModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var user = JSON.parse(button.getAttribute('data-user'));
                var form = document.getElementById('editUserForm');
                
                // Set Action URL
                form.action = '/admin/users/' + user.id;
                
                // Set Values
                document.getElementById('edit_username').value = user.username;
                document.getElementById('edit_username_display').textContent = user.username;
                document.getElementById('edit_name').value = user.name;
                document.getElementById('edit_is_active').value = user.is_active ? '1' : '0';
                document.getElementById('edit_department_id').value = user.department_id || '';
                document.getElementById('edit_position_id').value = user.position_id || '';
                
                // Set Role
                var role = 'user';
                if (user.is_super_admin) role = 'super_admin';
                else if (user.is_admin) role = 'admin';
                document.getElementById('edit_role').value = role;

                // Total active organizations count
                const totalOrganizations = {{ $organizations->count() }};
                
                // Reset organization dropdown and multi org container
                document.getElementById('edit_organization_id').value = '';
                document.getElementById('edit_multi_org_container').style.display = 'none';

                // Load user organizations from server FIRST, then set dropdown
                fetch('/admin/users/' + user.id + '/organizations')
                    .then(response => response.json())
                    .then(data => {
                        console.log('User organizations:', data, 'Total orgs:', totalOrganizations);
                        
                        // Uncheck all checkboxes first
                        document.querySelectorAll('.edit-org-checkbox').forEach(cb => {
                            cb.checked = false;
                        });

                        // Check the ones that user has
                        if (data && data.length > 0) {
                            data.forEach(orgId => {
                                const checkbox = document.getElementById('edit_org_' + orgId);
                                if (checkbox) {
                                    checkbox.checked = true;
                                }
                            });

                            // Show "Semua Organisasi" if user has multiple orgs (> 1)
                            if (data.length > 1) {
                                document.getElementById('edit_organization_id').value = 'all';
                                document.getElementById('edit_multi_org_container').style.display = 'block';
                            } else {
                                // Single org - set the dropdown to that org
                                document.getElementById('edit_organization_id').value = data[0];
                            }
                        } else {
                            // No orgs in pivot table, fallback to user's primary organization_id
                            document.getElementById('edit_organization_id').value = user.organization_id || '';
                        }
                    })
                    .catch(error => {
                        console.error('Error loading organizations:', error);
                        // Fallback to user's primary organization_id on error
                        document.getElementById('edit_organization_id').value = user.organization_id || '';
                    });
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
        });

        // Generate Random Password Function
        function generateRandomPassword() {
            const charset = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*()";
            let password = "";
            for (let i = 0; i < 12; i++) {
                password += charset.charAt(Math.floor(Math.random() * charset.length));
            }
            document.getElementById('edit_password').value = password;
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Password Generated!',
                text: 'Password acak 12 digit telah dibuat: ' + password,
                timer: 3000,
                showConfirmButton: false
            });
        }

        // Generate Random Password Function for Add User
        function generateRandomPasswordAdd() {
            const charset = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*()";
            let password = "";
            for (let i = 0; i < 12; i++) {
                password += charset.charAt(Math.floor(Math.random() * charset.length));
            }
            document.getElementById('add_password').value = password;
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Password Generated!',
                text: 'Password acak 12 digit telah dibuat: ' + password,
                timer: 3000,
                showConfirmButton: false
            });
        }

        // Toggle Password Visibility
        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('ri-eye-off-line');
                icon.classList.add('ri-eye-line');
            } else {
                input.type = 'password';
                icon.classList.remove('ri-eye-line');
                icon.classList.add('ri-eye-off-line');
            }
        }
    </script>
@endsection
