@php($unit = $department ?? null)
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Organisasi <span class="text-danger">*</span></label>
        <select name="organization_id" id="organization_id" class="form-select @error('organization_id') is-invalid @enderror" required>
            <option value="">-- Pilih Organisasi --</option>
            @foreach($organizations as $org)
            <option value="{{ $org->id }}" @selected(old('organization_id', $unit?->organization_id) == $org->id)>{{ $org->short_name }} ({{ $org->code }})</option>
            @endforeach
        </select>
        @error('organization_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Level <span class="text-danger">*</span></label>
        <select name="level" id="level" class="form-select @error('level') is-invalid @enderror" required>
            @foreach(\App\Models\Department::LEVELS as $value => $label)
            <option value="{{ $value }}" @selected(old('level', $unit?->level ?? 'division') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('level')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12" id="parent-field">
        <label class="form-label">Induk <span class="text-danger">*</span></label>
        <select name="parent_id" id="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
            <option value="">-- Pilih Induk --</option>
            @foreach($parents as $parent)
            <option value="{{ $parent->id }}" data-org="{{ $parent->organization_id }}" data-level="{{ $parent->level }}" @selected(old('parent_id', $unit?->parent_id) == $parent->id)>{{ $parent->code_path }} - {{ $parent->full_path }}</option>
            @endforeach
        </select>
        @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Departemen berinduk ke divisi, sub departemen berinduk ke departemen.</small>
    </div>

    <div class="col-md-4">
        <label class="form-label">Kode <span class="text-danger">*</span></label>
        <input type="text" name="code" class="form-control text-uppercase @error('code') is-invalid @enderror" value="{{ old('code', $unit?->code) }}" maxlength="10" placeholder="ICT" required>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Huruf dan angka, tercetak di nomor surat</small>
    </div>

    <div class="col-md-4">
        <label class="form-label">Nama <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $unit?->name) }}" maxlength="100" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Management Code</label>
        <input type="text" name="management_code" class="form-control text-uppercase @error('management_code') is-invalid @enderror" value="{{ old('management_code', $unit?->management_code) }}" maxlength="40">
        @error('management_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Opsional, untuk pelacakan internal</small>
    </div>

    <div class="col-12">
        <label class="form-label">Deskripsi</label>
        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="2">{{ old('description', $unit?->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @if($unit)
    <div class="col-12">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch">
            <input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input @error('is_active') is-invalid @enderror" @checked(old('is_active', $unit->is_active))>
            <label class="form-check-label" for="is_active">Unit aktif</label>
            @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <small class="text-muted">Mengubah kode atau induk hanya berlaku untuk nomor surat berikutnya. Nomor lama tidak berubah.</small>
    </div>
    @endif
</div>
