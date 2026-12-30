@extends('partials.layouts.master')

@section('title', 'Buat Surat Baru | NoSurat v4.0')
@section('sub-title', 'Buat Surat')
@section('pagetitle', 'Buat Surat Baru')

@section('content')
<div class="letter-create">
    <form action="{{ route('user.letters.store') }}" method="POST" id="letter-form">
        @csrf
        
        @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="row">
            {{-- Main Form --}}
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informasi Surat</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            {{-- Organization --}}
                            <div class="col-md-6">
                                <label class="form-label">Organisasi <span class="text-danger">*</span></label>
                                <select name="organization_id" id="organization_id" class="form-select @error('organization_id') is-invalid @enderror" required>
                                    <option value="">Pilih Organisasi</option>
                                    @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ old('organization_id', auth()->user()->organization_id) == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('organization_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Letter Type --}}
                            <div class="col-md-6">
                                <label class="form-label">Jenis Surat <span class="text-danger">*</span></label>
                                <select name="letter_type_id" id="letter_type_id" class="form-select @error('letter_type_id') is-invalid @enderror" required>
                                    <option value="">Pilih Jenis Surat</option>
                                    @foreach($letterTypes as $type)
                                    <option value="{{ $type->id }}" data-code="{{ $type->code }}" {{ old('letter_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }} ({{ $type->code }})
                                    </option>
                                    @endforeach
                                </select>
                                @error('letter_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Department --}}
                            <div class="col-md-6">
                                <label class="form-label">Unit (Divisi / Departemen / Sub) <span class="text-danger">*</span></label>
                                <select name="department_id" id="department_id" class="form-select @error('department_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Unit --</option>
                                    @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" data-org="{{ $dept->organization_id }}" {{ old('department_id', auth()->user()->department_id) == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->code_path }} - {{ $dept->full_path }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Branch --}}
                            <div class="col-md-6">
                                <label class="form-label">Cabang <span class="text-danger">*</span></label>
                                <select name="branch_id" id="branch_id" class="form-select @error('branch_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Cabang --</option>
                                    @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" data-code="{{ $branch->code }}" {{ old('branch_id', auth()->user()->branch_id) == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }} ({{ $branch->code }})
                                    </option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Yang Menyetujui (From Approvers) --}}
                            <div class="col-md-6">
                                <label class="form-label">Yang Menyetujui <span class="text-danger">*</span></label>
                                <select name="approver_id" id="approver_id" class="form-select @error('approver_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Yang Menyetujui --</option>
                                    @foreach($approvers as $approver)
                                    <option value="{{ $approver->id }}" {{ old('approver_id') == $approver->id ? 'selected' : '' }}>
                                        {{ $approver->name }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('approver_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Letter Date --}}
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Surat <span class="text-danger">*</span></label>
                                <input type="date" name="letter_date" id="letter_date" class="form-control @error('letter_date') is-invalid @enderror" value="{{ old('letter_date', date('Y-m-d')) }}" required>
                                @error('letter_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Dari (Pembuat Surat from Users) --}}
                            <div class="col-md-6">
                                <label class="form-label">Dari <span class="text-danger">*</span></label>
                                <select name="from_user_id" id="from_user_id" class="form-select @error('from_user_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Pembuat Surat --</option>
                                    @foreach($users as $u)
                                    <option value="{{ $u->id }}" {{ old('from_user_id', auth()->user()->id) == $u->id ? 'selected' : '' }}>
                                        {{ $u->name }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('from_user_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Jabatan --}}
                            <div class="col-md-6">
                                <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                                <select name="position_id" id="position_id" class="form-select @error('position_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Jabatan --</option>
                                    @foreach($positions as $position)
                                    <option value="{{ $position->id }}" {{ old('position_id') == $position->id ? 'selected' : '' }}>
                                        {{ $position->name }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('position_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Kepada --}}
                            <div class="col-md-6">
                                <label class="form-label">Kepada <span class="text-danger">*</span></label>
                                <input type="text" name="to_recipients[]" class="form-control @error('to_recipients') is-invalid @enderror" value="{{ old('to_recipients.0') }}" placeholder="Nama penerima atau instansi tujuan" required>
                                @error('to_recipients')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Masukkan nama lengkap pihak yang dituju</small>
                            </div>

                            {{-- Subject / Perihal --}}
                            <div class="col-12">
                                <label class="form-label">Perihal <span class="text-danger">*</span></label>
                                <textarea name="subject" class="form-control @error('subject') is-invalid @enderror" rows="3" placeholder="Masukkan perihal surat dengan jelas dan detail..." required>{{ old('subject') }}</textarea>
                                @error('subject')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Jelaskan maksud dan tujuan surat dengan detail</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="col-lg-4">

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Perkiraan Nomor</h5>
                    </div>
                    <div class="card-body">
                        <code class="fs-6" id="preview-number">-</code>
                        <small class="text-muted d-block mt-2">Nomor final ditetapkan saat surat dikirim.</small>
                    </div>
                </div>

                {{-- Submit Actions --}}
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Simpan Surat</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <!-- <button type="submit" name="status" value="draft" class="btn btn-outline-secondary">
                                <i class="ri-draft-line me-1"></i> Simpan sebagai Draft
                            </button> -->
                            <button type="submit" name="status" value="pending_approval" class="btn btn-primary">
                                <i class="ri-send-plane-line me-1"></i> Kirim
                            </button>
                        </div>
                        <hr>
                        <a href="{{ route('user.letters.index') }}" class="btn btn-link text-muted w-100">
                            <i class="ri-arrow-left-line me-1"></i> Kembali ke Daftar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('letter-form');
    const organizationSelect = document.getElementById('organization_id');
    const departmentSelect = document.getElementById('department_id');
    const letterTypeSelect = document.getElementById('letter_type_id');
    const branchSelect = document.getElementById('branch_id');
    const letterDateInput = document.getElementById('letter_date');
    const previewNumber = document.getElementById('preview-number');
    const unitOptions = Array.from(departmentSelect.options);

    function filterUnits() {
        const selected = departmentSelect.value;
        departmentSelect.replaceChildren(...unitOptions.filter(o => !o.value || o.dataset.org === organizationSelect.value));
        departmentSelect.value = selected;
        if (departmentSelect.selectedIndex < 0) departmentSelect.value = '';
    }

    function updatePreview() {
        previewNumber.textContent = '-';
        const organizationId = organizationSelect.value;
        const departmentId = departmentSelect.value;
        const letterTypeId = letterTypeSelect.value;
        const branchId = branchSelect.value;
        const letterDate = letterDateInput.value;

        if (organizationId && departmentId && letterTypeId && branchId && letterDate) {
            fetch('{{ route("user.letters.preview-number") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    organization_id: organizationId || null,
                    department_id: departmentId || null,
                    letter_type_id: letterTypeId,
                    branch_id: branchId,
                    letter_date: letterDate
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.number) {
                    previewNumber.textContent = data.number;
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
    }

    organizationSelect.addEventListener('change', function() { filterUnits(); updatePreview(); });
    departmentSelect.addEventListener('change', updatePreview);
    letterTypeSelect.addEventListener('change', updatePreview);
    branchSelect.addEventListener('change', updatePreview);
    letterDateInput.addEventListener('change', updatePreview);

    // Initial preview on page load
    filterUnits();
    updatePreview();
});
</script>
@endsection
