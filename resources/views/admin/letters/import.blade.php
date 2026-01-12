@extends('partials.layouts.master')

@section('title', 'Import Surat | NoSurat v4.0')
@section('sub-title', 'Surat')
@section('pagetitle', 'Import')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card card-modern">
            <div class="card-header border-bottom-0 pt-4 px-4">
                <h5 class="card-title fw-bold mb-1">Import Surat dari Excel</h5>
                <p class="text-muted mb-0">Upload file Excel data surat lama untuk generate nomor otomatis.</p>
            </div>
            
            <div class="card-body p-4">
                {{-- Upload Section --}}
                <div class="upload-section text-center p-5 mb-4 border rounded-3 bg-light dashed-border" id="uploadArea">
                    <input type="file" id="fileInput" class="d-none" accept=".xlsx, .xls">
                    <div class="mb-3">
                        <i class="ri-file-excel-2-line fs-1 text-success"></i>
                    </div>
                    <h6>Drag & Drop file Excel di sini atau <button class="btn btn-link p-0 text-primary fw-bold" onclick="document.getElementById('fileInput').click()">Pilih File</button></h6>
                    <p class="text-xs text-muted mt-2">Format file: Excel (.xlsx, .xls) only</p>
                    <p class="text-xs text-muted">Kolom: Tanggal, Perihal, Tujuan, Kode Jenis, Kode Dept</p>
                    <div id="fileInfo" class="mt-3 text-success fw-bold" style="display:none;"></div>
                </div>

                <div class="text-center" id="loadingDiv" style="display:none;">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">Memproses Preview...</p>
                </div>

                {{-- Preview Section --}}
                <div id="previewSection" style="display:none;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">Preview Data & Generate Nomor</h6>
                        <span class="badge bg-warning-subtle text-warning" id="previewCount">0 Data</span>
                    </div>

                    <div class="table-responsive mb-4" style="max-height: 400px;">
                        <table class="table table-modern table-sm">
                            <thead class="sticky-top bg-white">
                                <tr>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Perihal</th>
                                    <th>Tujuan</th>
                                    <th>Simulasi Nomor</th>
                                </tr>
                            </thead>
                            <tbody id="previewTableBody">
                                <!-- Data rows -->
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button class="btn btn-light" onclick="resetUpload()">Batal</button>
                        <button class="btn btn-primary" onclick="processImport()">
                            <i class="ri-save-line me-1"></i> Proses Import
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dashed-border { border: 2px dashed #cbd5e1; transition: all 0.2s; }
.dashed-border:hover { border-color: #667eea; background-color: #f8fafc; }
.table-modern thead th { background: #f8fafc; position: sticky; top: 0; z-index: 10; }
</style>
@endsection

@section('scripts')
<script>
let parsedData = [];

document.getElementById('fileInput').addEventListener('change', function(e) {
    if (e.target.files.length > 0) {
        handleFile(e.target.files[0]);
    }
});

function handleFile(file) {
    document.getElementById('fileInfo').innerText = 'File: ' + file.name;
    document.getElementById('fileInfo').style.display = 'block';
    
    // Upload & Preview
    let formData = new FormData();
    formData.append('file', file);
    formData.append('_token', '{{ csrf_token() }}');

    document.getElementById('loadingDiv').style.display = 'block';
    document.getElementById('uploadArea').style.display = 'none';

    fetch('{{ route("admin.letters.import.preview") }}', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        document.getElementById('loadingDiv').style.display = 'none';
        if (data.success) {
            showPreview(data.data);
        } else {
            alert('Gagal: ' + data.message);
            resetUpload();
        }
    })
    .catch(err => {
        alert('Error: ' + err);
        resetUpload();
    });
}

function showPreview(data) {
    parsedData = data.filter(item => item.status === 'valid');
    document.getElementById('previewSection').style.display = 'block';
    document.getElementById('previewCount').innerText = parsedData.length + ' Valid / ' + data.length + ' Total';

    let tbody = document.getElementById('previewTableBody');
    tbody.innerHTML = '';

    data.forEach(row => {
        let tr = document.createElement('tr');
        if (row.status === 'error') {
            tr.innerHTML = `
                <td><span class="badge bg-danger">Error</span></td>
                <td colspan="4" class="text-danger small">${row.message} (Row ${row.row})</td>
            `;
        } else {
            let details = row.details;
            tr.innerHTML = `
                <td><span class="badge bg-success">Valid</span></td>
                <td>${details.date}</td>
                <td class="text-truncate" style="max-width: 200px;">${details.subject}</td>
                <td>${details.to}</td>
                <td class="fw-bold text-primary">${row.generated_number}</td>
            `;
        }
        tbody.appendChild(tr);
    });
}

function processImport() {
    if (parsedData.length === 0) return alert('Tidak ada data valid untuk diimport');

    if (!confirm('Apakah Anda yakin ingin mengimport ' + parsedData.length + ' surat? Nomor surat akan digenerate sesuai preview.')) return;

    fetch('{{ route("admin.letters.import.store") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ data: parsedData })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Berhasil mengimport ' + data.count + ' surat!');
            window.location.href = "{{ route('admin.letters.import.index') }}"; // Reload
        } else {
            alert('Gagal: ' + data.message);
        }
    });
}

function resetUpload() {
    document.getElementById('fileInput').value = '';
    document.getElementById('uploadArea').style.display = 'block';
    document.getElementById('previewSection').style.display = 'none';
    document.getElementById('fileInfo').style.display = 'none';
    document.getElementById('loadingDiv').style.display = 'none';
    parsedData = [];
}
</script>
@endsection
