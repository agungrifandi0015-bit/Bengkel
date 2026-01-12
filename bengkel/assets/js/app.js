// Transaksi Management Functions
async function loadTransaksi() {
    return `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold">Manajemen Transaksi</h6>
                <div class="d-flex">
                    <div class="input-group input-group-sm me-2" style="width: 200px;">
                        <input type="date" class="form-control" id="filterDate" 
                               value="${new Date().toISOString().split('T')[0]}">
                    </div>
                    <select class="form-select form-select-sm me-2" id="filterStatus" style="width: 150px;">
                        <option value="">Semua Status</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="diproses">Diproses</option>
                        <option value="selesai">Selesai</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                    <button class="btn btn-primary btn-sm" onclick="loadTransaksiData()">
                        <i class="bi bi-filter"></i> Filter
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Kode</th>
                                <th>Kendaraan</th>
                                <th>Pelanggan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="transaksiTable">
                            <tr><td colspan="7" class="text-center py-5">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

async function loadTransaksiData() {
    try {
        const date = document.getElementById('filterDate').value;
        const status = document.getElementById('filterStatus').value;
        
        let url = 'transaksi.php';
        const params = [];
        if (date) params.push(`start_date=${date}`);
        if (status) params.push(`status=${status}`);
        if (params.length > 0) url += '?' + params.join('&');
        
        const data = await apiFetch(url);
        
        const tbody = document.getElementById('transaksiTable');
        if (data.success && data.data) {
            tbody.innerHTML = data.data.data.map(t => `
                <tr>
                    <td>
                        <strong>${t.kode_transaksi}</strong>
                        <small class="d-block text-muted">${t.nama_mekanik || '-'}</small>
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="me-2">
                                <i class="bi ${t.merk_kendaraan ? 'bi-truck' : 'bi-question-circle'}"></i>
                            </div>
                            <div>
                                <div>${t.nomor_plat || '-'}</div>
                                <small class="text-muted">${t.merk_kendaraan || ''} ${t.model_kendaraan || ''}</small>
                            </div>
                        </div>
                    </td>
                    <td>${t.nama_pelanggan || '-'}</td>
                    <td>
                        <small class="d-block">${t.tanggal_masuk}</small>
                        <small class="text-muted">${t.tanggal_selesai || 'Belum selesai'}</small>
                    </td>
                    <td>Rp ${(t.total_bayar || 0).toLocaleString('id-ID')}</td>
                    <td>
                        <span class="badge bg-${getStatusColor(t.status)}">
                            ${t.status}
                        </span>
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-info" onclick="viewTransaksi(${t.id})" title="Detail">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="btn btn-warning" onclick="editTransaksi(${t.id})" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            ${t.status !== 'selesai' ? `
                            <button class="btn btn-danger" onclick="deleteTransaksi(${t.id})" title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5">Tidak ada data</td></tr>';
        }
    } catch (error) {
        console.error('Error loading transaksi:', error);
        showError('Gagal memuat data transaksi');
    }
}

async function viewTransaksi(id) {
    try {
        const data = await apiFetch(`transaksi.php?id=${id}`);
        
        if (data.success) {
            const transaksi = data.data;
            
            const modalContent = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Informasi Transaksi</h6>
                        <table class="table table-sm">
                            <tr>
                                <th width="120">Kode Transaksi:</th>
                                <td>${transaksi.kode_transaksi}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Masuk:</th>
                                <td>${transaksi.tanggal_masuk}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Selesai:</th>
                                <td>${transaksi.tanggal_selesai || 'Belum selesai'}</td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td><span class="badge bg-${getStatusColor(transaksi.status)}">${transaksi.status}</span></td>
                            </tr>
                            <tr>
                                <th>Mekanik:</th>
                                <td>${transaksi.nama_mekanik || '-'}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Informasi Kendaraan</h6>
                        <table class="table table-sm">
                            <tr>
                                <th width="120">Nomor Plat:</th>
                                <td>${transaksi.nomor_plat || '-'}</td>
                            </tr>
                            <tr>
                                <th>Merk/Model:</th>
                                <td>${transaksi.merk_kendaraan || ''} ${transaksi.model_kendaraan || ''}</td>
                            </tr>
                            <tr>
                                <th>Pelanggan:</th>
                                <td>${transaksi.nama_pelanggan || '-'}</td>
                            </tr>
                            <tr>
                                <th>Telepon:</th>
                                <td>${transaksi.telp_pelanggan || '-'}</td>
                            </tr>
                            <tr>
                                <th>Keluhan:</th>
                                <td>${transaksi.keluhan || '-'}</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <h6 class="mt-4">Detail Transaksi</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Jenis</th>
                                <th>Item</th>
                                <th>Jumlah</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${transaksi.details && transaksi.details.length > 0 ? 
                                transaksi.details.map(d => `
                                    <tr>
                                        <td>${d.jenis}</td>
                                        <td>${d.nama_layanan || d.nama_part || '-'}</td>
                                        <td>${d.jumlah}</td>
                                        <td>Rp ${(d.harga_satuan || 0).toLocaleString('id-ID')}</td>
                                        <td>Rp ${(d.subtotal || 0).toLocaleString('id-ID')}</td>
                                    </tr>
                                `).join('') : 
                                '<tr><td colspan="5" class="text-center">Tidak ada detail</td></tr>'
                            }
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Total Biaya:</th>
                                <th>Rp ${(transaksi.total_biaya || 0).toLocaleString('id-ID')}</th>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-end">Diskon:</th>
                                <td>Rp ${(transaksi.diskon || 0).toLocaleString('id-ID')}</td>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-end">Pajak:</th>
                                <td>Rp ${(transaksi.pajak || 0).toLocaleString('id-ID')}</td>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-end">Total Bayar:</th>
                                <th>Rp ${(transaksi.total_bayar || 0).toLocaleString('id-ID')}</th>
                            </tr>
                            ${transaksi.sudah_bayar ? `
                                <tr>
                                    <th colspan="4" class="text-end">Sudah Bayar:</th>
                                    <td>Rp ${transaksi.sudah_bayar.toLocaleString('id-ID')}</td>
                                </tr>
                                <tr>
                                    <th colspan="4" class="text-end">Kembalian:</th>
                                    <td>Rp ${(transaksi.kembalian || 0).toLocaleString('id-ID')}</td>
                                </tr>
                            ` : ''}
                        </tfoot>
                    </table>
                </div>
                
                ${transaksi.diagnosa ? `
                    <h6 class="mt-4">Diagnosa</h6>
                    <div class="alert alert-info">${transaksi.diagnosa}</div>
                ` : ''}
                
                ${transaksi.tindakan ? `
                    <h6 class="mt-4">Tindakan</h6>
                    <div class="alert alert-warning">${transaksi.tindakan}</div>
                ` : ''}
                
                ${transaksi.keterangan ? `
                    <h6 class="mt-4">Keterangan</h6>
                    <div class="alert alert-secondary">${transaksi.keterangan}</div>
                ` : ''}
                
                <div class="mt-4 text-end">
                    ${transaksi.status === 'selesai' && !transaksi.sudah_bayar ? `
                        <button class="btn btn-success" onclick="processPayment(${transaksi.id})">
                            <i class="bi bi-cash"></i> Proses Pembayaran
                        </button>
                    ` : ''}
                    
                    ${transaksi.status === 'diproses' ? `
                        <button class="btn btn-primary" onclick="updateStatus(${transaksi.id}, 'selesai')">
                            <i class="bi bi-check-circle"></i> Tandai Selesai
                        </button>
                    ` : ''}
                    
                    ${transaksi.status === 'menunggu' ? `
                        <button class="btn btn-info" onclick="updateStatus(${transaksi.id}, 'diproses')">
                            <i class="bi bi-gear"></i> Mulai Proses
                        </button>
                    ` : ''}
                </div>
            `;
            
            showModal(`Detail Transaksi: ${transaksi.kode_transaksi}`, modalContent, 'modal-xl');
        }
    } catch (error) {
        console.error('Error viewing transaksi:', error);
        showError('Gagal memuat detail transaksi');
    }
}

async function updateStatus(transaksiId, status) {
    try {
        const confirmed = await showConfirm(`Ubah status transaksi menjadi ${status}?`);
        if (!confirmed) return;
        
        const response = await apiFetch(`transaksi.php?id=${transaksiId}`, {
            method: 'PUT',
            body: JSON.stringify({ status })
        });
        
        if (response.success) {
            showSuccess('Status berhasil diupdate');
            loadTransaksiData();
            // Close modal if open
            const modal = bootstrap.Modal.getInstance(document.getElementById('dynamicModal'));
            if (modal) modal.hide();
        } else {
            showError(response.message || 'Gagal mengupdate status');
        }
    } catch (error) {
        console.error('Error updating status:', error);
        showError('Gagal mengupdate status');
    }
}

async function deleteTransaksi(id) {
    try {
        const confirmed = await showConfirm('Apakah Anda yakin ingin menghapus transaksi ini?');
        if (!confirmed) return;
        
        const response = await apiFetch(`transaksi.php?id=${id}`, {
            method: 'DELETE'
        });
        
        if (response.success) {
            showSuccess('Transaksi berhasil dihapus');
            loadTransaksiData();
        } else {
            showError(response.message || 'Gagal menghapus transaksi');
        }
    } catch (error) {
        console.error('Error deleting transaksi:', error);
        showError('Gagal menghapus transaksi');
    }
}

// Sparepart Management Functions
async function loadSparepart() {
    return `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold">Manajemen Sparepart</h6>
                <div>
                    <button class="btn btn-primary btn-sm" onclick="showAddSparepart()">
                        <i class="bi bi-plus-circle"></i> Tambah Sparepart
                    </button>
                    <button class="btn btn-warning btn-sm ms-2" onclick="showStockAdjustment()">
                        <i class="bi bi-box-arrow-in-down"></i> Adjust Stok
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Part</th>
                                <th>Merk/Tipe</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="sparepartTable">
                            <tr><td colspan="7" class="text-center py-5">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

async function loadSparepartData() {
    try {
        const data = await apiFetch('sparepart.php?active_only=true');
        
        const tbody = document.getElementById('sparepartTable');
        if (data.success && data.data) {
            tbody.innerHTML = data.data.data.map(item => `
                <tr class="${item.status_stok === 'rendah' || item.status_stok === 'habis' ? 'table-warning' : ''}">
                    <td>
                        <strong>${item.kode_part}</strong>
                        <small class="d-block text-muted">${item.lokasi_rak || '-'}</small>
                    </td>
                    <td>
                        <div>${item.nama_part}</div>
                        <small class="text-muted">${item.tipe || ''}</small>
                    </td>
                    <td>${item.merk || '-'}</td>
                    <td>
                        <div>Rp ${item.harga_jual.toLocaleString('id-ID')}</div>
                        <small class="text-muted">Beli: Rp ${item.harga.toLocaleString('id-ID')}</small>
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="me-2">
                                <span class="badge bg-${item.status_color}">
                                    ${item.stok} ${item.satuan}
                                </span>
                            </div>
                            <div>
                                <small class="text-muted">Min: ${item.minimal_stok}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge bg-${item.status_color}">
                            ${item.status_stok}
                        </span>
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-info" onclick="viewSparepart(${item.id})" title="Detail">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="btn btn-warning" onclick="editSparepart(${item.id})" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-danger" onclick="deleteSparepart(${item.id})" title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5">Tidak ada data</td></tr>';
        }
    } catch (error) {
        console.error('Error loading sparepart:', error);
        showError('Gagal memuat data sparepart');
    }
}

function showAddSparepart() {
    const modalContent = `
        <form id="sparepartForm" onsubmit="return saveSparepart()">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Kode Part *</label>
                        <input type="text" class="form-control" name="kode_part" 
                               placeholder="Akan digenerate otomatis" required>
                        <small class="text-muted">Biarkan kosong untuk generate otomatis</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Part *</label>
                        <input type="text" class="form-control" name="nama_part" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Merk</label>
                        <input type="text" class="form-control" name="merk">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipe</label>
                        <input type="text" class="form-control" name="tipe">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Harga Beli *</label>
                        <input type="number" class="form-control" name="harga" required min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga Jual *</label>
                        <input type="number" class="form-control" name="harga_jual" required min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stok Awal</label>
                        <input type="number" class="form-control" name="stok" value="0" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Satuan</label>
                        <input type="text" class="form-control" name="satuan" value="pcs">
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Minimal Stok</label>
                        <input type="number" class="form-control" name="minimal_stok" value="5" min="0">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Lokasi Rak</label>
                        <input type="text" class="form-control" name="lokasi_rak">
                    </div>
                </div>
            </div>
            <div class="text-end mt-3">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    `;
    
    showModal('Tambah Sparepart Baru', modalContent);
}

async function saveSparepart() {
    try {
        const form = document.getElementById('sparepartForm');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        // Convert numbers
        data.harga = parseFloat(data.harga);
        data.harga_jual = parseFloat(data.harga_jual);
        data.stok = parseInt(data.stok);
        data.minimal_stok = parseInt(data.minimal_stok);
        
        const response = await apiFetch('sparepart.php', {
            method: 'POST',
            body: JSON.stringify(data)
        });
        
        if (response.success) {
            showSuccess('Sparepart berhasil ditambahkan');
            loadSparepartData();
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('dynamicModal'));
            if (modal) modal.hide();
        } else {
            showError(response.message || 'Gagal menambahkan sparepart');
        }
    } catch (error) {
        console.error('Error saving sparepart:', error);
        showError('Gagal menyimpan sparepart');
    }
    
    return false;
}

// Kendaraan Management Functions
async function loadKendaraan() {
    return `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold">Manajemen Kendaraan</h6>
                <div>
                    <button class="btn btn-primary btn-sm" onclick="showAddKendaraan()">
                        <i class="bi bi-plus-circle"></i> Tambah Kendaraan
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Nomor Plat</th>
                                <th>Merk/Model</th>
                                <th>Tahun</th>
                                <th>Jenis</th>
                                <th>Pemilik</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="kendaraanTable">
                            <tr><td colspan="6" class="text-center py-5">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

async function loadKendaraanData() {
    try {
        const data = await apiFetch('kendaraan.php');
        
        const tbody = document.getElementById('kendaraanTable');
        if (data.success && data.data) {
            tbody.innerHTML = data.data.data.map(k => `
                <tr>
                    <td>
                        <strong>${k.nomor_plat}</strong>
                        <small class="d-block text-muted">${k.nomor_rangka || '-'}</small>
                    </td>
                    <td>
                        <div>${k.merk} ${k.model}</div>
                        <small class="text-muted">${k.warna || ''}</small>
                    </td>
                    <td>${k.tahun || '-'}</td>
                    <td>
                        <span class="badge bg-info">${k.jenis_kendaraan}</span>
                    </td>
                    <td>
                        <div>${k.nama_pelanggan || '-'}</div>
                        <small class="text-muted">${k.telepon || '-'}</small>
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-info" onclick="viewKendaraan(${k.id})" title="Detail">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="btn btn-warning" onclick="editKendaraan(${k.id})" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-danger" onclick="deleteKendaraan(${k.id})" title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-5">Tidak ada data</td></tr>';
        }
    } catch (error) {
        console.error('Error loading kendaraan:', error);
        showError('Gagal memuat data kendaraan');
    }
}

// Layanan Management Functions
async function loadLayanan() {
    return `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold">Manajemen Layanan</h6>
                <div>
                    <button class="btn btn-primary btn-sm" onclick="showAddLayanan()">
                        <i class="bi bi-plus-circle"></i> Tambah Layanan
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Layanan</th>
                                <th>Kategori</th>
                                <th>Estimasi</th>
                                <th>Harga</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="layananTable">
                            <tr><td colspan="6" class="text-center py-5">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

async function loadLayananData() {
    try {
        const data = await apiFetch('layanan.php?active_only=true');
        
        const tbody = document.getElementById('layananTable');
        if (data.success && data.data) {
            tbody.innerHTML = data.data.map(l => `
                <tr>
                    <td>
                        <strong>${l.kode_layanan}</strong>
                    </td>
                    <td>
                        <div>${l.nama_layanan}</div>
                        <small class="text-muted">${l.deskripsi || 'Tidak ada deskripsi'}</small>
                    </td>
                    <td>
                        <span class="badge bg-info">${l.kategori}</span>
                    </td>
                    <td>${l.estimasi_waktu || 0} menit</td>
                    <td>Rp ${l.harga.toLocaleString('id-ID')}</td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-warning" onclick="editLayanan(${l.id})" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-danger" onclick="deleteLayanan(${l.id})" title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-5">Tidak ada data</td></tr>';
        }
    } catch (error) {
        console.error('Error loading layanan:', error);
        showError('Gagal memuat data layanan');
    }
}

// Transaksi Baru Function
async function loadTransaksiBaru() {
    try {
        // Get data for dropdowns
        const [mekanikRes, layananRes, sparepartRes] = await Promise.all([
            apiFetch('users.php?role=mekanik'),
            apiFetch('layanan.php?active_only=true'),
            apiFetch('sparepart.php?active_only=true')
        ]);
        
        const mekanikOptions = mekanikRes.success ? 
            mekanikRes.data.map(m => `<option value="${m.id}">${m.nama}</option>`).join('') : '';
        
        let layananOptions = '';
        if (layananRes.success) {
            layananOptions = layananRes.data.map(l => `
                <div class="list-group-item">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" 
                               value="${l.id}" data-price="${l.harga}" 
                               data-name="${l.nama_layanan}" data-type="layanan">
                        <label class="form-check-label">
                            <div>${l.nama_layanan}</div>
                            <small class="text-muted">Rp ${l.harga.toLocaleString('id-ID')} • ${l.estimasi_waktu || 0} menit</small>
                        </label>
                    </div>
                </div>
            `).join('');
        }
        
        let sparepartOptions = '';
        if (sparepartRes.success) {
            sparepartOptions = sparepartRes.data.data.filter(s => s.stok > 0).map(s => `
                <div class="list-group-item">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" 
                               value="${s.id}" data-price="${s.harga_jual}" 
                               data-name="${s.nama_part}" data-type="sparepart">
                        <label class="form-check-label">
                            <div>${s.nama_part}</div>
                            <small class="text-muted">Rp ${s.harga_jual.toLocaleString('id-ID')} • Stok: ${s.stok} ${s.satuan}</small>
                        </label>
                    </div>
                </div>
            `).join('');
        }
        
        return `
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">Buat Transaksi Baru</h6>
                </div>
                <div class="card-body">
                    <form id="newTransactionForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Pilih Kendaraan *</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="searchVehicle" 
                                               placeholder="Cari dengan nomor plat...">
                                        <button class="btn btn-outline-secondary" type="button" 
                                                onclick="searchVehicle()">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </div>
                                    <div id="vehicleResults" class="mt-2" style="max-height: 200px; overflow-y: auto;"></div>
                                    <input type="hidden" id="selectedVehicleId">
                                    <input type="hidden" id="selectedCustomerId">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Keluhan</label>
                                    <textarea class="form-control" id="keluhan" rows="3" 
                                              placeholder="Keluhan dari pelanggan..."></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Mekanik *</label>
                                    <select class="form-select" id="mekanik_id" required>
                                        <option value="">Pilih Mekanik</option>
                                        ${mekanikOptions}
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Pilih Layanan</label>
                                    <div style="max-height: 200px; overflow-y: auto;" class="border rounded">
                                        <div class="list-group list-group-flush">
                                            ${layananOptions || '<div class="list-group-item text-center py-3">Tidak ada layanan</div>'}
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Pilih Sparepart</label>
                                    <div style="max-height: 200px; overflow-y: auto;" class="border rounded">
                                        <div class="list-group list-group-flush">
                                            ${sparepartOptions || '<div class="list-group-item text-center py-3">Tidak ada sparepart</div>'}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6>Detail Transaksi</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm" id="transactionItems">
                                        <thead>
                                            <tr>
                                                <th>Jenis</th>
                                                <th>Item</th>
                                                <th>Jumlah</th>
                                                <th>Harga</th>
                                                <th>Subtotal</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="transactionItemsBody">
                                            <tr id="noItems">
                                                <td colspan="6" class="text-center py-3">
                                                    Belum ada item yang dipilih
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="4" class="text-end">Total:</th>
                                                <th id="totalAmount">Rp 0</th>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-end mt-4">
                            <button type="button" class="btn btn-secondary" onclick="loadPage('transaksi')">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Simpan Transaksi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <script>
                // Initialize transaction items
                let transactionItems = [];
                
                // Search vehicle function
                async function searchVehicle() {
                    const searchTerm = document.getElementById('searchVehicle').value;
                    if (!searchTerm) return;
                    
                    try {
                        const data = await apiFetch(\`kendaraan.php?search=\${encodeURIComponent(searchTerm)}\`);
                        const resultsDiv = document.getElementById('vehicleResults');
                        
                        if (data.success && data.data.data.length > 0) {
                            resultsDiv.innerHTML = data.data.data.map(vehicle => \`
                                <div class="card mb-2 cursor-pointer" 
                                     onclick="selectVehicle(\${vehicle.id}, '\${vehicle.nomor_plat}', \${vehicle.pelanggan_id}, '\${vehicle.nama_pelanggan}')">
                                    <div class="card-body p-2">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <strong>\${vehicle.nomor_plat}</strong>
                                                <div class="small">\${vehicle.merk} \${vehicle.model} • \${vehicle.warna}</div>
                                            </div>
                                            <div class="text-end">
                                                <div class="small">\${vehicle.nama_pelanggan || 'Tidak ada pemilik'}</div>
                                                <div class="small text-muted">\${vehicle.telepon || ''}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            \`).join('');
                        } else {
                            resultsDiv.innerHTML = \`
                                <div class="alert alert-warning">
                                    Kendaraan tidak ditemukan. 
                                    <a href="#" onclick="showAddKendaraan()" class="alert-link">Tambah kendaraan baru?</a>
                                </div>
                            \`;
                        }
                    } catch (error) {
                        console.error('Error searching vehicle:', error);
                        showError('Gagal mencari kendaraan');
                    }
                }
                
                function selectVehicle(vehicleId, plat, customerId, customerName) {
                    document.getElementById('selectedVehicleId').value = vehicleId;
                    document.getElementById('selectedCustomerId').value = customerId;
                    document.getElementById('searchVehicle').value = \`\${plat} (\${customerName})\`;
                    document.getElementById('vehicleResults').innerHTML = '';
                }
                
                // Handle checkbox changes
                document.addEventListener('change', function(e) {
                    if (e.target.type === 'checkbox' && e.target.closest('#newTransactionForm')) {
                        const checkbox = e.target;
                        const itemId = parseInt(checkbox.value);
                        const itemType = checkbox.dataset.type;
                        const itemName = checkbox.dataset.name;
                        const itemPrice = parseFloat(checkbox.dataset.price);
                        
                        if (checkbox.checked) {
                            // Add item
                            const item = {
                                id: itemId,
                                type: itemType,
                                name: itemName,
                                price: itemPrice,
                                quantity: 1,
                                subtotal: itemPrice
                            };
                            transactionItems.push(item);
                        } else {
                            // Remove item
                            transactionItems = transactionItems.filter(item => 
                                !(item.id === itemId && item.type === itemType)
                            );
                        }
                        
                        updateTransactionItemsTable();
                    }
                });
                
                function updateTransactionItemsTable() {
                    const tbody = document.getElementById('transactionItemsBody');
                    
                    if (transactionItems.length === 0) {
                        tbody.innerHTML = \`
                            <tr id="noItems">
                                <td colspan="6" class="text-center py-3">
                                    Belum ada item yang dipilih
                                </td>
                            </tr>
                        \`;
                        document.getElementById('totalAmount').textContent = 'Rp 0';
                        return;
                    }
                    
                    let total = 0;
                    tbody.innerHTML = transactionItems.map((item, index) => {
                        const subtotal = item.price * item.quantity;
                        total += subtotal;
                        
                        return \`
                            <tr>
                                <td>\${item.type === 'layanan' ? 'Layanan' : 'Sparepart'}</td>
                                <td>\${item.name}</td>
                                <td>
                                    <input type="number" class="form-control form-control-sm" 
                                           style="width: 80px;" min="1" 
                                           value="\${item.quantity}"
                                           onchange="updateQuantity(\${index}, this.value)">
                                </td>
                                <td>Rp \${item.price.toLocaleString('id-ID')}</td>
                                <td>Rp \${subtotal.toLocaleString('id-ID')}</td>
                                <td>
                                    <button type="button" class="btn btn-danger btn-sm" 
                                            onclick="removeItem(\${index})">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        \`;
                    }).join('');
                    
                    document.getElementById('totalAmount').textContent = \`Rp \${total.toLocaleString('id-ID')}\`;
                }
                
                function updateQuantity(index, quantity) {
                    const qty = parseInt(quantity) || 1;
                    transactionItems[index].quantity = qty;
                    transactionItems[index].subtotal = transactionItems[index].price * qty;
                    updateTransactionItemsTable();
                }
                
                function removeItem(index) {
                    // Uncheck the corresponding checkbox
                    const item = transactionItems[index];
                    const checkbox = document.querySelector(\`input[value="\${item.id}"][data-type="\${item.type}"]\`);
                    if (checkbox) {
                        checkbox.checked = false;
                    }
                    
                    transactionItems.splice(index, 1);
                    updateTransactionItemsTable();
                }
                
                // Handle form submission
                document.getElementById('newTransactionForm').addEventListener('submit', async function(e) {
                    e.preventDefault();
                    
                    const vehicleId = document.getElementById('selectedVehicleId').value;
                    const mekanikId = document.getElementById('mekanik_id').value;
                    const keluhan = document.getElementById('keluhan').value;
                    
                    if (!vehicleId || !mekanikId) {
                        showError('Harap pilih kendaraan dan mekanik');
                        return;
                    }
                    
                    if (transactionItems.length === 0) {
                        const confirmed = await showConfirm('Tidak ada item yang dipilih. Buat transaksi kosong?');
                        if (!confirmed) return;
                    }
                    
                    try {
                        const transactionData = {
                            kendaraan_id: parseInt(vehicleId),
                            mekanik_id: parseInt(mekanikId),
                            keluhan: keluhan
                        };
                        
                        if (transactionItems.length > 0) {
                            transactionData.details = transactionItems.map(item => ({
                                jenis: item.type,
                                item_id: item.id,
                                harga: item.price,
                                jumlah: item.quantity
                            }));
                        }
                        
                        const response = await apiFetch('transaksi.php', {
                            method: 'POST',
                            body: JSON.stringify(transactionData)
                        });
                        
                        if (response.success) {
                            showSuccess('Transaksi berhasil dibuat');
                            loadPage('transaksi');
                        } else {
                            showError(response.message || 'Gagal membuat transaksi');
                        }
                    } catch (error) {
                        console.error('Error creating transaction:', error);
                        showError('Gagal membuat transaksi');
                    }
                });
            </script>
        `;
    } catch (error) {
        console.error('Error loading transaksi baru form:', error);
        return '<div class="alert alert-danger">Gagal memuat form transaksi: ' + error.message + '</div>';
    }
}

// Add other page functions (pelanggan, laporan, pengguna) similarly...

// Initialize when dashboard is loaded
window.addEventListener('DOMContentLoaded', function() {
    // Set active page based on URL hash
    const hash = window.location.hash.substring(1) || 'dashboard';
    loadPage(hash);
});