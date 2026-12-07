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
            <h3>{{ $totalCount ?? $perizinans->total() }}</h3>
            <p>Total Antrian Menunggu Terbit</p>
          </div>
          <div class="icon">
            <i class="fas fa-list-ol"></i>
          </div>
        </div>
      </div>
      <div class="col-lg-4 col-6">
        <div class="small-box bg-warning shadow-sm border-0">
          <div class="inner">
            <h3 class="text-white">{{ $siapRilisCount ?? 0 }}</h3>
            <p class="text-white">Sudah Bernomor Surat</p>
          </div>
          <div class="icon">
            <i class="fas fa-file-signature"></i>
          </div>
        </div>
      </div>
      <div class="col-lg-4 col-12">
        <div class="small-box bg-success shadow-sm border-0">
          <div class="inner">
            <h3>{{ $diterbitkanHariIni ?? 0 }}</h3>
            <p>Diterbitkan Hari Ini</p>
          </div>
          <div class="icon">
            <i class="fas fa-check-double"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content Card -->
    <div class="row mt-2">
      <div class="col-md-12">
        <div class="card card-outline card-primary shadow-sm border-0">
          <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <h3 class="card-title font-weight-bold text-dark mb-0">
              <i class="fas fa-file-signature mr-2 text-primary"></i> Daftar Antrian Penerbitan
            </h3>
            <div class="card-tools d-flex align-items-center" style="gap: 6px;">
              <a href="{{ route('super_admin.penerbitan.pusat_cetak') }}" class="btn btn-outline-primary btn-sm shadow-sm font-weight-bold">
                <i class="fas fa-print mr-1"></i> Pusat Cetak
              </a>
              <a href="{{ route('super_admin.penerbitan.riwayat') }}" class="btn btn-outline-secondary btn-sm shadow-sm font-weight-bold">
                <i class="fas fa-history mr-1"></i> Riwayat Terbit
              </a>
            </div>
          </div>

          <div class="card-body p-0">
            <!-- Filter & Search Toolbar -->
            <form action="{{ route('super_admin.penerbitan.antrian') }}" method="GET" class="p-3 bg-light border-top border-bottom">
              <div class="row align-items-end">
                <div class="col-lg-4 col-md-6 mb-2 mb-lg-0">
                  <label class="small font-weight-bold text-muted text-uppercase">Cari Antrian</label>
                  <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                    placeholder="Nama Lembaga, NPSN, No. Surat, atau #REQ-ID...">
                </div>
                <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                  <label class="small font-weight-bold text-muted text-uppercase">Jenis Perizinan</label>
                  <select name="jenis_perizinan_id" class="form-control form-control-sm">
                    <option value="">Semua Jenis Izin</option>
                    @php
                      /** @var iterable<\App\Models\JenisPerizinan> $jenisPerizinanItems */
                      $jenisPerizinanItems = $jenisPerizinans ?? [];
                    @endphp
                    @foreach($jenisPerizinanItems as $jp)
                      <option value="{{ $jp->id }}" {{ (string) request('jenis_perizinan_id') === (string) $jp->id ? 'selected' : '' }}>
                        {{ $jp->nama }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-lg-5 col-md-12">
                  <label class="small font-weight-bold text-muted text-uppercase">Urutkan & Tampil</label>
                  <div class="d-flex" style="gap: 4px;">
                    <select name="sort" class="form-control form-control-sm">
                      <option value="fifo" {{ ($sort ?? 'fifo') === 'fifo' ? 'selected' : '' }}>Terlama Disetujui (FIFO)</option>
                      <option value="terbaru" {{ ($sort ?? '') === 'terbaru' ? 'selected' : '' }}>Terbaru Disetujui</option>
                    </select>
                    <select name="per_page" class="form-control form-control-sm" style="max-width: 78px;" title="Baris per halaman">
                      @foreach([10, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" {{ (int) ($perPage ?? 10) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                      @endforeach
                    </select>
                    <button class="btn btn-primary btn-sm px-3" type="submit" title="Terapkan Filter">
                      <i class="fas fa-search"></i>
                    </button>
                    @if(request()->anyFilled(['search', 'jenis_perizinan_id', 'sort', 'per_page']))
                      <a href="{{ route('super_admin.penerbitan.antrian') }}" class="btn btn-outline-secondary btn-sm px-2" title="Reset Filter">
                        <i class="fas fa-undo"></i>
                      </a>
                    @endif
                  </div>
                </div>
              </div>
            </form>

            <div class="table-responsive">
              <table class="table table-hover table-striped mb-0">
                <thead class="bg-light">
                  <tr>
                    <th class="text-center" style="width: 50px;">No</th>
                    <th>Tiket & No. Surat</th>
                    <th>Lembaga</th>
                    <th>Jenis Perizinan</th>
                    <th>Tanggal Disetujui</th>
                    <th class="text-right px-4">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($perizinans as $index => $perizinan)
                    @php
                      $namaLembaga = $perizinan->lembaga?->nama_lembaga ?? 'Lembaga Tidak Tersedia';
                      $npsn = $perizinan->lembaga?->npsn ?? '-';
                      $approvedDate = $perizinan->approved_at ?? $perizinan->updated_at;
                    @endphp
                    <tr>
                      <td class="text-center align-middle text-muted">
                        {{ ($perizinans->firstItem() ?? 0) + $index }}
                      </td>
                      <td class="align-middle">
                        <div class="font-weight-bold text-dark">#REQ-{{ $perizinan->id }}</div>
                        @if($perizinan->nomor_surat)
                          <div class="small text-success font-weight-bold">
                            <i class="fas fa-hashtag mr-1"></i>{{ $perizinan->nomor_surat }}
                          </div>
                        @else
                          <div class="small text-warning font-italic">
                            <i class="fas fa-exclamation-circle mr-1"></i>Belum bernomor surat
                          </div>
                        @endif
                      </td>
                      <td class="align-middle">
                        <div class="d-flex align-items-center">
                          <div
                            class="text-primary rounded-circle d-flex align-items-center justify-content-center mr-3 font-weight-bold flex-shrink-0"
                            style="width: 36px; height: 36px; background-color: rgba(0,123,255,0.1);">
                            {{ strtoupper(substr($namaLembaga, 0, 1)) }}
                          </div>
                          <div>
                            <div class="font-weight-bold text-dark">{{ $namaLembaga }}</div>
                            <div class="small text-muted">
                              NPSN: {{ $npsn }}
                              @if($perizinan->lembaga?->jenjang)
                                <span class="badge badge-light border ml-1">{{ $perizinan->lembaga->jenjang }}</span>
                              @endif
                            </div>
                          </div>
                        </div>
                      </td>
                      <td class="align-middle text-muted">{{ $perizinan->jenisPerizinan?->nama ?? '-' }}</td>
                      <td class="align-middle">
                        <div class="text-dark small font-weight-bold">{{ $approvedDate?->format('d M Y, H:i') ?? '-' }}</div>
                        @if($approvedDate)
                          <div class="text-muted" style="font-size: 11px;">{{ $approvedDate->diffForHumans() }}</div>
                        @endif
                      </td>
                      <td class="text-right align-middle px-4">
                        <div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 6px;">
                          <a href="{{ route('super_admin.perizinan.finalisasi', $perizinan) }}"
                            class="btn btn-sm btn-primary shadow-sm font-weight-bold px-3"
                            title="Review data, cek preview F4, dan terbitkan SK">
                            <i class="fas fa-eye mr-1"></i> Review &amp; Finalisasi
                          </a>
                          <button type="button" onclick="confirmFinalisasi({{ $perizinan->id }}, @json($namaLembaga))"
                            class="btn btn-sm btn-success shadow-sm font-weight-bold px-3"
                            title="Langsung rilis SK permanen ke status Siap Diambil">
                            <i class="fas fa-certificate mr-1"></i> Rilis Cepat
                          </button>
                          <button type="button"
                            onclick="openCancelApprovalModal({{ $perizinan->id }}, @json($namaLembaga), @json($perizinan->nomor_surat))"
                            class="btn btn-sm btn-outline-danger font-weight-bold px-2"
                            title="Batalkan Persetujuan">
                            <i class="fas fa-undo-alt"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="text-center py-5">
                        <i class="fas fa-hourglass-half fa-3x mb-3 text-muted opacity-25"></i>
                        <p class="text-muted font-italic mb-0">Tidak ada antrian penerbitan yang sesuai filter saat ini.</p>
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <div class="card-footer bg-white border-top">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
              <small class="text-muted mb-2 mb-md-0">
                Menampilkan <b>{{ $perizinans->firstItem() ?? 0 }}</b> - <b>{{ $perizinans->lastItem() ?? 0 }}</b> dari <b>{{ $perizinans->total() }}</b> antrian
              </small>
              <div>
                {{ $perizinans->links('pagination::bootstrap-4') }}
              </div>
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
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    const csrfToken = @json(csrf_token());

    function openCancelApprovalModal(id, lembagaName, nomorSurat) {
      const form = document.getElementById('formCancelApproval');
      form.action = `/super-admin/perizinan/${id}/cancel-approval`;
      document.getElementById('cancelLembagaName').textContent = lembagaName || 'Lembaga';
      document.getElementById('cancelNomorSuratInfo').textContent = nomorSurat ? ` (No. Surat: ${nomorSurat})` : '';
      document.getElementById('cancelCatatanInput').value = '';
      document.getElementById('antrianTargetDiajukan').checked = true;
      $('#modalCancelApproval').modal('show');
    }

    function confirmFinalisasi(id, lembagaName) {
      Swal.fire({
        title: 'Rilis Sertifikat Permanen?',
        html: `Sertifikat untuk <strong>${lembagaName || 'Lembaga'}</strong> akan dikunci (<em>immutable</em>) dan status berubah menjadi <strong>Siap Diambil</strong>.<br><small class="text-muted">Disarankan cek dulu lewat tombol "Review &amp; Finalisasi" bila belum memeriksa preview.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Rilis Sekarang',
        cancelButtonText: 'Batal',
        showLoaderOnConfirm: true,
        preConfirm: () => {
          return fetch(`/super-admin/penerbitan/${id}/finalisasi`, {
            method: 'POST',
            headers: {
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest'
            }
          })
            .then(async response => {
              let data = null;
              try {
                data = await response.json();
              } catch (e) {}

              if (!response.ok) {
                if (response.status === 403) {
                  throw new Error(data?.message || 'Anda tidak memiliki akses untuk melakukan tindakan ini.');
                }
                if (response.status === 419) {
                  throw new Error('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                }
                throw new Error(data?.message || 'Gagal memproses finalisasi sertifikat.');
              }

              return data;
            })
            .catch(error => {
              Swal.showValidationMessage(error.message || 'Terjadi kesalahan saat menghubungi server.');
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
      }).then((result) => {
        if (result.isConfirmed && result.value) {
          if (result.value.success) {
            Swal.fire({
              icon: 'success',
              title: 'Berhasil',
              text: result.value.message,
              timer: 1800,
              showConfirmButton: false
            }).then(() => {
              window.location.reload();
            });
          } else {
            Swal.fire('Gagal', result.value.message || 'Terjadi kesalahan', 'error');
          }
        }
      });
    }
  </script>
@endpush
