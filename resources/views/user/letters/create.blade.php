@extends('partials.layouts.master')

@section('title', 'Buat Surat Baru | NoSurat v4.0')
@section('sub-title', 'Buat Surat')
@section('pagetitle', 'Buat Surat Baru')

@section('content')
<div class="letter-create">
    <form action="{{ route('user.letters.store') }}" method="POST" id="letter-form">
        @csrf
        
        <div class="row">
            {{-- Main Form --}}
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informasi Surat</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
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

                            {{-- Branch --}}
                            <div class="col-md-6">
                                <label class="form-label">Cabang <span class="text-danger">*</span></label>
                                <select name="branch_id" id="branch_id" class="form-select @error('branch_id') is-invalid @enderror" required>
                                    <option value="">Pilih Cabang</option>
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

                            {{-- Letter Date --}}
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Surat <span class="text-danger">*</span></label>
                                <input type="date" name="letter_date" id="letter_date" class="form-control @error('letter_date') is-invalid @enderror" value="{{ old('letter_date', date('Y-m-d')) }}" required>
                                @error('letter_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Priority --}}
                            <div class="col-md-6">
                                <label class="form-label">Prioritas <span class="text-danger">*</span></label>
                                <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                                    <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Rendah</option>
                                    <option value="normal" {{ old('priority', 'normal') == 'normal' ? 'selected' : '' }}>Normal</option>
                                    <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>Tinggi</option>
                                    <option value="urgent" {{ old('priority') == 'urgent' ? 'selected' : '' }}>Mendesak</option>
                                </select>
                                @error('priority')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Subject --}}
                            <div class="col-12">
                                <label class="form-label">Perihal/Subject <span class="text-danger">*</span></label>
                                <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" placeholder="Masukkan perihal surat" required>
                                @error('subject')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Content --}}
                            <div class="col-12">
                                <label class="form-label">Isi Surat <span class="text-danger">*</span></label>
                                <textarea name="content" class="form-control @error('content') is-invalid @enderror" rows="10" placeholder="Masukkan isi surat..." required>{{ old('content') }}</textarea>
                                @error('content')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- To Recipients --}}
                            <div class="col-12">
                                <label class="form-label">Kepada (Penerima) <span class="text-danger">*</span></label>
                                <input type="text" name="to_recipients[]" class="form-control @error('to_recipients') is-invalid @enderror" value="{{ old('to_recipients.0') }}" placeholder="Nama penerima surat" required>
                                @error('to_recipients')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Pisahkan dengan koma jika lebih dari satu penerima</small>
                            </div>

                            {{-- CC Recipients --}}
                            <div class="col-12">
                                <label class="form-label">Tembusan (CC)</label>
                                <input type="text" name="cc_recipients[]" class="form-control" value="{{ old('cc_recipients.0') }}" placeholder="Nama penerima tembusan (opsional)">
                            </div>

                            {{-- Due Date --}}
                            <div class="col-md-6">
                                <label class="form-label">Batas Waktu Balas (Opsional)</label>
                                <input type="date" name="due_date" class="form-control @error('due_date') is-invalid @enderror" value="{{ old('due_date') }}">
                                @error('due_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="col-lg-4">
                {{-- Letter Number Preview --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Preview Nomor Surat</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info mb-0" id="number-preview">
                            <small class="text-muted d-block mb-1">Nomor surat akan terisi otomatis:</small>
                            <code class="fs-6" id="preview-number">XXXXX/XXX/XXX/XXX/XXX/X/XXXX</code>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm mt-3 w-100" id="refresh-preview">
                            <i class="ri-refresh-line me-1"></i> Refresh Preview
                        </button>
                    </div>
                </div>

                {{-- Submit Actions --}}
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Simpan Surat</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <button type="submit" name="status" value="draft" class="btn btn-outline-secondary">
                                <i class="ri-draft-line me-1"></i> Simpan sebagai Draft
                            </button>
                            <button type="submit" name="status" value="pending_approval" class="btn btn-primary">
                                <i class="ri-send-plane-line me-1"></i> Kirim untuk Persetujuan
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
    const letterTypeSelect = document.getElementById('letter_type_id');
    const branchSelect = document.getElementById('branch_id');
    const letterDateInput = document.getElementById('letter_date');
    const previewNumber = document.getElementById('preview-number');
    const refreshBtn = document.getElementById('refresh-preview');

    function updatePreview() {
        const letterTypeId = letterTypeSelect.value;
        const branchId = branchSelect.value;
        const letterDate = letterDateInput.value;

        if (letterTypeId && branchId && letterDate) {
            fetch('{{ route("user.letters.preview-number") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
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

    letterTypeSelect.addEventListener('change', updatePreview);
    branchSelect.addEventListener('change', updatePreview);
    letterDateInput.addEventListener('change', updatePreview);
    refreshBtn.addEventListener('click', updatePreview);

    // Initial preview on page load
    updatePreview();
});
</script>
@endsection
