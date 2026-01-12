@extends('partials.layouts.master')

@section('title', 'Edit Surat | NoSurat v4.0')
@section('sub-title', 'Edit Surat')
@section('pagetitle', 'Edit Surat')

@section('content')
<div class="letter-edit">
    <form action="{{ route('user.letters.update', $letter) }}" method="POST" id="letter-form">
        @csrf
        @method('PUT')
        
        <div class="row">
            {{-- Main Form --}}
            <div class="col-lg-8">
                <div class="card card-modern">
                    <div class="card-header bg-transparent border-0">
                        <div class="d-flex align-items-center">
                            <div class="avatar avatar-md avatar-gradient-primary me-3">
                                <i class="ri-edit-line"></i>
                            </div>
                            <div>
                                <h5 class="card-title mb-1">Edit Informasi Surat</h5>
                                <span class="badge badge-status badge-status-{{ $letter->status }}">{{ ucfirst(str_replace('_', ' ', $letter->status)) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            {{-- Letter Type --}}
                            <div class="col-md-6">
                                <label class="form-label">Jenis Surat <span class="text-danger">*</span></label>
                                <select name="letter_type_id" id="letter_type_id" class="form-select form-select-modern @error('letter_type_id') is-invalid @enderror" required>
                                    <option value="">Pilih Jenis Surat</option>
                                    @foreach($letterTypes as $type)
                                    <option value="{{ $type->id }}" data-code="{{ $type->code }}" {{ old('letter_type_id', $letter->letter_type_id) == $type->id ? 'selected' : '' }}>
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
                                <select name="branch_id" id="branch_id" class="form-select form-select-modern @error('branch_id') is-invalid @enderror" required>
                                    <option value="">Pilih Cabang</option>
                                    @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" data-code="{{ $branch->code }}" {{ old('branch_id', $letter->branch_id) == $branch->id ? 'selected' : '' }}>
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
                                <input type="date" name="letter_date" id="letter_date" class="form-control form-control-modern @error('letter_date') is-invalid @enderror" value="{{ old('letter_date', $letter->letter_date?->format('Y-m-d')) }}" required>
                                @error('letter_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Priority --}}
                            <div class="col-md-6">
                                <label class="form-label">Prioritas <span class="text-danger">*</span></label>
                                <select name="priority" class="form-select form-select-modern @error('priority') is-invalid @enderror" required>
                                    <option value="low" {{ old('priority', $letter->priority) == 'low' ? 'selected' : '' }}>Rendah</option>
                                    <option value="normal" {{ old('priority', $letter->priority) == 'normal' ? 'selected' : '' }}>Normal</option>
                                    <option value="high" {{ old('priority', $letter->priority) == 'high' ? 'selected' : '' }}>Tinggi</option>
                                    <option value="urgent" {{ old('priority', $letter->priority) == 'urgent' ? 'selected' : '' }}>Mendesak</option>
                                </select>
                                @error('priority')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Subject --}}
                            <div class="col-12">
                                <label class="form-label">Perihal/Subject <span class="text-danger">*</span></label>
                                <input type="text" name="subject" class="form-control form-control-modern @error('subject') is-invalid @enderror" value="{{ old('subject', $letter->subject) }}" placeholder="Masukkan perihal surat" required>
                                @error('subject')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Content --}}
                            <div class="col-12">
                                <label class="form-label">Isi Surat <span class="text-danger">*</span></label>
                                <textarea name="content" class="form-control form-control-modern @error('content') is-invalid @enderror" rows="10" placeholder="Masukkan isi surat..." required>{{ old('content', $letter->content) }}</textarea>
                                @error('content')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- To Recipients --}}
                            <div class="col-12">
                                <label class="form-label">Kepada (Penerima) <span class="text-danger">*</span></label>
                                <input type="text" name="to_recipients[]" class="form-control form-control-modern @error('to_recipients') is-invalid @enderror" value="{{ old('to_recipients.0', is_array($letter->to_recipients) ? implode(', ', $letter->to_recipients) : $letter->to_recipients) }}" placeholder="Nama penerima surat" required>
                                @error('to_recipients')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Pisahkan dengan koma jika lebih dari satu penerima</small>
                            </div>

                            {{-- CC Recipients --}}
                            <div class="col-12">
                                <label class="form-label">Tembusan (CC)</label>
                                <input type="text" name="cc_recipients[]" class="form-control form-control-modern" value="{{ old('cc_recipients.0', is_array($letter->cc_recipients) ? implode(', ', $letter->cc_recipients) : $letter->cc_recipients) }}" placeholder="Nama penerima tembusan (opsional)">
                            </div>

                            {{-- Due Date --}}
                            <div class="col-md-6">
                                <label class="form-label">Batas Waktu Balas (Opsional)</label>
                                <input type="date" name="due_date" class="form-control form-control-modern @error('due_date') is-invalid @enderror" value="{{ old('due_date', $letter->due_date?->format('Y-m-d')) }}">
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
                {{-- Letter Number Info --}}
                <div class="card card-modern mb-4">
                    <div class="card-header bg-transparent border-0">
                        <h5 class="card-title mb-0"><i class="ri-hashtag me-2 text-primary"></i>Nomor Surat</h5>
                    </div>
                    <div class="card-body">
                        <div class="letter-number-display">
                            <code class="fs-5">{{ $letter->letter_number }}</code>
                        </div>
                        <small class="text-muted d-block mt-2">
                            <i class="ri-information-line me-1"></i>
                            Nomor surat tidak dapat diubah
                        </small>
                    </div>
                </div>

                {{-- Letter Info --}}
                <div class="card card-modern mb-4">
                    <div class="card-header bg-transparent border-0">
                        <h5 class="card-title mb-0"><i class="ri-information-line me-2 text-primary"></i>Info Surat</h5>
                    </div>
                    <div class="card-body">
                        <div class="info-item mb-3">
                            <small class="text-muted d-block">Dibuat oleh</small>
                            <strong>{{ $letter->fromUser?->name ?? 'Unknown' }}</strong>
                        </div>
                        <div class="info-item mb-3">
                            <small class="text-muted d-block">Departemen</small>
                            <strong>{{ $letter->department?->name ?? '-' }}</strong>
                        </div>
                        <div class="info-item mb-3">
                            <small class="text-muted d-block">Tanggal Dibuat</small>
                            <strong>{{ $letter->created_at?->format('d M Y, H:i') }}</strong>
                        </div>
                        <div class="info-item">
                            <small class="text-muted d-block">Terakhir Diubah</small>
                            <strong>{{ $letter->updated_at?->format('d M Y, H:i') }}</strong>
                        </div>
                    </div>
                </div>

                {{-- Submit Actions --}}
                <div class="card card-modern">
                    <div class="card-header bg-transparent border-0">
                        <h5 class="card-title mb-0"><i class="ri-save-line me-2 text-primary"></i>Simpan Perubahan</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <button type="submit" name="status" value="draft" class="btn btn-outline-secondary">
                                <i class="ri-draft-line me-1"></i> Simpan sebagai Draft
                            </button>
                            <button type="submit" name="status" value="pending_approval" class="btn btn-gradient-primary">
                                <i class="ri-send-plane-line me-1"></i> Kirim untuk Persetujuan
                            </button>
                        </div>
                        <hr>
                        <div class="d-flex gap-2">
                            <a href="{{ route('user.letters.show', $letter) }}" class="btn btn-soft-info flex-grow-1">
                                <i class="ri-eye-line me-1"></i> Lihat
                            </a>
                            <a href="{{ route('user.letters.index') }}" class="btn btn-link text-muted flex-grow-1">
                                <i class="ri-arrow-left-line me-1"></i> Kembali
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
/* Card Modern */
.card-modern {
    border: none;
    border-radius: 16px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}

/* Avatar */
.avatar-md {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}
.avatar-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

/* Form Modern */
.form-control-modern, .form-select-modern {
    border-radius: 10px;
    border-color: #e5e7eb;
    padding: 0.65rem 1rem;
}
.form-control-modern:focus, .form-select-modern:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Letter Number Display */
.letter-number-display {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    padding: 1rem;
    text-align: center;
}
.letter-number-display code {
    color: #667eea;
    font-weight: 600;
}

/* Button Gradient */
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

/* Status Badge */
.badge-status {
    padding: 0.4rem 0.75rem;
    border-radius: 20px;
    font-weight: 500;
    font-size: 0.75rem;
}
.badge-status-draft {
    background: #e2e8f0;
    color: #64748b;
}
.badge-status-pending_approval, .badge-status-submitted {
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    color: #78350f;
}
.badge-status-approved {
    background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
    color: white;
}
.badge-status-signed {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
}
.badge-status-rejected {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
}
</style>
@endsection
