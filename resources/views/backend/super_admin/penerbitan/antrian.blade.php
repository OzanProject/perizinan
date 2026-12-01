@extends('layouts.backend')

@section('title', 'Antrian Penerbitan Sertifikat')
@section('breadcrumb', 'Antrian Penerbitan')

@section('content')
  <div class="container-fluid">
    <!-- Stats Row -->
    <div class="row">
      <div class="col-lg-4 col-6">
        <div class="small-box bg-info shadow-sm border-0">
          <div class="inner">
            <h3>{{ $perizinans->count() }}</h3>
            <p>Total Antrian</p>
          </div>
          <div class="icon">
            <i class="fas fa-list-ol"></i>
          </div>
        </div>
      </div>
      <div class="col-lg-4 col-6">
        <div class="small-box bg-warning shadow-sm border-0">
          <div class="inner">
            <h3 class="text-white">{{ $perizinans->count() }}</h3>
            <p class="text-white">Siap Cetak</p>
          </div>
          <div class="icon">
            <i class="fas fa-print"></i>
          </div>
        </div>
      </div>
      <div class="col-lg-4 col-12">
        <div class="small-box bg-success shadow-sm border-0">
          <div class="inner">
            <h3>0</h3>
            <p>Terkirim Hari Ini</p>
          </div>
          <div class="icon">
            <i class="fas fa-paper-plane"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content Card -->
    <div class="row mt-2">
      <div class="col-md-12">
        <div class="card card-outline card-primary shadow-sm border-0">
          <div class="card-header bg-white border-0 py-3">
            <h3 class="card-title font-weight-bold text-dark"><i class="fas fa-file-signature mr-2 text-primary"></i>
              Daftar Antrian Penerbitan</h3>
            <div class="card-tools">
              <button type="button" class="btn btn-default btn-sm shadow-sm font-weight-bold mr-2">
                <i class="fas fa-download mr-1"></i> Export Data
              </button>
            </div>
          </div>
          <div class="card-body p-0">
            <div class="p-3 bg-light border-bottom">
              <div class="row justify-content-end">
                <div class="col-md-4">
                  <div class="input-group input-group-sm">
                    <input type="text" class="form-control" placeholder="Cari Nama/No. Tiket...">
                    <div class="input-group-append">
                      <button class="btn btn-primary" type="button">
                        <i class="fas fa-search"></i>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="table-responsive">
              <table class="table table-hover table-striped mb-0">
                <thead class="bg-light">
                  <tr>
                    <th class="text-center" style="width: 50px;">
                      <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="checkAll">
                        <label class="custom-control-label" for="checkAll"></label>
                      </div>
                    </th>
                    <th>No. Antrian</th>
                    <th>Lembaga & Pemohon</th>
                    <th>Jenis Perizinan</th>
                    <th>Tanggal Disetujui</th>
                    <th class="text-right px-4">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($perizinans as $perizinan)
                    <tr>
                      <td class="text-center align-middle">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" class="custom-control-input" id="check-{{ $perizinan->id }}">
                          <label class="custom-control-label" for="check-{{ $perizinan->id }}"></label>
                        </div>
                      </td>
                      <td class="align-middle font-weight-bold text-dark">#REQ-{{ $perizinan->id }}</td>
                      <td class="align-middle">
                        <div class="d-flex align-items-center">
                          <div
                            class="bg-primary-soft text-primary rounded-circle d-flex align-items-center justify-center mr-3 font-weight-bold"
                            style="width: 35px; height: 35px; background-color: rgba(0,123,255,0.1);">
                            {{ strtoupper(substr($perizinan->lembaga->nama_lembaga, 0, 1)) }}
                          </div>
                          <div>
                            <div class="font-weight-bold">{{ $perizinan->lembaga->nama_lembaga }}</div>
                            <div class="small text-muted">{{ $perizinan->lembaga->npsn }}</div>
                          </div>
                        </div>
                      </td>
                      <td class="align-middle text-muted">{{ $perizinan->jenisPerizinan->nama ?? '-' }}</td>
                      <td class="align-middle">{{ $perizinan->updated_at->format('d M Y') }}</td>
                      <td class="text-right align-middle px-4">
                        <div class="d-inline-flex align-items-center">
                          <button type="button"
                            onclick="openCancelApprovalModal({{ $perizinan->id }}, @json($perizinan->lembaga->nama_lembaga), @json($perizinan->nomor_surat))"
                            class="btn btn-sm btn-outline-danger font-weight-bold px-3 mr-2"
                            title="Batalkan Persetujuan">
                            <i class="fas fa-undo-alt mr-1"></i> Batalkan
                          </button>
                          <button type="button" onclick="confirmFinalisasi({{ $perizinan->id }})"
                            class="btn btn-sm btn-success shadow-sm shadow-success font-weight-bold px-3">
                            <i class="fas fa-certificate mr-1"></i> Generate Sertifikat
                          </button>
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="text-center py-5">
                        <i class="fas fa-hourglass-half fa-3x mb-3 text-light"></i>
                        <p class="text-muted font-italic">Tidak ada antrian penerbitan saat ini.</p>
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

  <!-- Modal Batalkan Persetujuan -->
  <div class="modal fade" id="modalCancelApproval" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">
        <div class="modal-header bg-danger text-white py-3">
          <h5 class="modal-title font-weight-bold"><i class="fas fa-undo-alt mr-2"></i> Batalkan Persetujuan</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="formCancelApproval" method="POST">
          @csrf
          <div class="modal-body p-4">
            <div class="alert alert-warning small border-warning mb-3">
              <i class="fas fa-exclamation-triangle mr-1"></i>
              Pembatalan persetujuan untuk <strong id="cancelLembagaName"></strong>
              <span id="cancelNomorSuratInfo"></span> akan menghapus nomor surat sementara dan mencatat ke riwayat status.
            </div>

            <div class="form-group">
              <label class="font-weight-bold text-muted small text-uppercase mb-2 d-block">Tujuan Status Setelah Dibatalkan</label>
              <div class="custom-control custom-radio mb-2">
                <input type="radio" id="antrianTargetDiajukan" name="target_status" value="diajukan" class="custom-control-input" checked>
                <label class="custom-control-label font-weight-bold text-dark" for="antrianTargetDiajukan">
                  Kembalikan ke Antrian Verifikasi (Diajukan)
                </label>
              </div>
              <div class="custom-control custom-radio">
                <input type="radio" id="antrianTargetPerbaikan" name="target_status" value="perbaikan" class="custom-control-input">
                <label class="custom-control-label font-weight-bold text-dark" for="antrianTargetPerbaikan">
                  Minta Perbaikan ke Lembaga (Perbaikan)
                </label>
              </div>
            </div>

            <div class="form-group mb-0">
              <label class="font-weight-bold text-muted small text-uppercase mb-2">Alasan Pembatalan <span class="text-danger">*</span></label>
              <textarea name="catatan" id="cancelCatatanInput" class="form-control bg-light" rows="4" required placeholder="Jelaskan kekeliruan atau alasan pembatalan persetujuan..."></textarea>
            </div>
          </div>
          <div class="modal-footer bg-light px-4 border-0 py-3">
            <button type="button" class="btn btn-light text-muted font-weight-bold px-4 border" data-dismiss="modal">Tutup</button>
            <button type="submit" class="btn btn-danger px-4 font-weight-bold shadow-sm">Ya, Batalkan Persetujuan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    function openCancelApprovalModal(id, lembagaName, nomorSurat) {
      const form = document.getElementById('formCancelApproval');
      form.action = `/super-admin/perizinan/${id}/cancel-approval`;
      document.getElementById('cancelLembagaName').textContent = lembagaName || 'Lembaga';
      document.getElementById('cancelNomorSuratInfo').textContent = nomorSurat ? ` (No. Surat: ${nomorSurat})` : '';
      document.getElementById('cancelCatatanInput').value = '';
      document.getElementById('antrianTargetDiajukan').checked = true;
      $('#modalCancelApproval').modal('show');
    }

    function confirmFinalisasi(id) {
      Swal.fire({
        title: 'Finalisasi Sertifikat?',
        text: "Sertifikat akan dibuat permanen dan status akan berubah menjadi Siap Diambil.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Finalisasi!',
        cancelButtonText: 'Batal',
        showLoaderOnConfirm: true,
        preConfirm: () => {
          return fetch(`/super-admin/penerbitan/${id}/finalisasi`)
            .then(response => {
              if (!response.ok) {
                if (response.status === 403) {
                  throw new Error("Anda tidak memiliki akses untuk melakukan tindakan ini.");
                }
                throw new Error("Gagal menghubungi server.")
              }
              return response.json()
            })
            .catch(error => {
              Swal.showValidationMessage(
                `Request failed: ${error}`
              )
            })
        },
        allowOutsideClick: () => !Swal.isLoading()
      }).then((result) => {
        if (result.isConfirmed) {
          if (result.value && result.value.success) {
            Swal.fire({
              icon: 'success',
              title: 'Berhasil',
              text: result.value.message,
              timer: 2000,
              showConfirmButton: false
            }).then(() => {
              window.location.reload();
            });
          } else if (result.value) {
            Swal.fire('Gagal', result.value.message || 'Terjadi kesalahan', 'error');
          }
        }
      })
    }
  </script>
@endpush