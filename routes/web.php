<?php

use App\Models\Kategoripph;
use App\Models\MasterFungsi;
use App\Models\SourceFile;
use App\Livewire\UserProfile;
use App\Livewire\PengurutanApprovalCuti;
use App\Models\MasterJatahCuti;
use App\Livewire\UploadUserProfile;
use GuzzleHttp\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

use App\Http\Controllers\CutiController;
use App\Http\Controllers\IzinController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\TimerController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HolidaysController;
use App\Http\Controllers\KenaikanController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GajiNettoController;
use App\Http\Controllers\LevelUnitController;
use App\Http\Controllers\MasaKerjaController;
use App\Http\Controllers\OpsiAbsenController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\UnitKerjaController;
use App\Http\Controllers\ImportGajiController;
use App\Http\Controllers\MasterUmumController;
use App\Http\Controllers\PointPeranController;

use App\Http\Controllers\KategoripphController;
use App\Http\Controllers\MasterGapokController;
use App\Http\Controllers\MasterTransController;
use App\Http\Controllers\StatusAbsenController;
use App\Http\Controllers\TukarJadwalController;

use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\DataKaryawanController;
use App\Http\Controllers\GapokKontrakController;

use App\Http\Controllers\MasterFungsiController;
use App\Http\Controllers\MasterKhususController;
use App\Http\Controllers\TukinJabatanController;
use App\Http\Controllers\DetailJabatanController;
use App\Http\Controllers\JadwalAbsensiController;

use App\Http\Controllers\MasterJabatanController;
use App\Http\Controllers\DetailKaryawanController;

use App\Http\Controllers\DetailKeuanganController;
use App\Http\Controllers\MasterGolonganController;
use App\Http\Controllers\MasterPotonganController;
use App\Http\Controllers\OverrideLokasiController;
use App\Http\Controllers\KategoriJabatanController;
use App\Http\Controllers\KenaikanKontrakController;
use App\Http\Controllers\MasterJatahCutiController;
use App\Http\Controllers\MasterTunjanganController;
use App\Http\Controllers\PeranFungsionalController;
use App\Http\Controllers\AktivitasAbsensiController;
use App\Http\Controllers\DataNotifikasiController;
use App\Http\Controllers\MasterPendidikanController;
use App\Http\Controllers\PenilaianPekerjaController;
use App\Http\Controllers\PerizinanJabatanController;
use App\Http\Controllers\TunjanganKinerjaController;
use App\Http\Controllers\MasterPenyesuaianController;
use App\Http\Controllers\PeringatanKaryawanController;
use App\Http\Controllers\ProposionalitasPointController;
use App\Http\Controllers\RiwayatApprovalController;

// Controller Master Cuti dan Master Izin
use App\Http\Controllers\MasterCutiController;
use App\Http\Controllers\MasterIzinController;


Route::get('/', function () {
    return redirect()->to('/login');
});


Route::get('/logout', function () {
    Auth::guard('web')->logout();

    Session::invalidate();
    Session::regenerateToken();

    return redirect()->to('/login');
});


Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');


Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::resource('users', UsersController::class);

    Route::get('users/create', [UsersController::class, 'create'])
        ->name('users.create');

    Route::get('users/edit/{id}', [UsersController::class, 'edit'])
        ->name('users.edit');

    Route::put('users/resetPassword/{id}', [UserProfile::class, 'resetPassword'])
        ->name('users.resetPassword');

    Route::delete('users/destroy/{id}', [UserProfile::class, 'destroy'])
        ->name('users.destroy');

    Route::resource('shift', ShiftController::class);

    // Route::resource('opsi', OpsiAbsenController::class);

    Route::resource('jabatan', MasterJabatanController::class);

    Route::resource('umum', MasterUmumController::class);

    Route::resource('trans', MasterTransController::class);

    Route::resource('tunjangan', MasterTunjanganController::class)
        ->middleware('permission:tunjangan');

    Route::resource('fungsional', MasterFungsiController::class);

    Route::resource('khusus', MasterKhususController::class);

    Route::resource('gapok', MasterGapokController::class)
        ->middleware('permission:gaji-pokok');

    Route::resource('golongan', MasterGolonganController::class)
        ->middleware('permission:golongan');

    Route::resource('pendidikan', MasterPendidikanController::class)
        ->middleware('permission:pendidikan');

    Route::resource('potongan', MasterPotonganController::class)
        ->middleware('permission:potongan');

    Route::resource('peranfungsional', PeranFungsionalController::class);

    Route::resource('jabatanperizinan', PerizinanJabatanController::class)
        ->middleware('permission:hak-akses');

    Route::resource('notification', DataNotifikasiController::class);


    Route::get('/jadwal/template', [JadwalAbsensiController::class, 'export'])
        ->name('jadwal.template')
        ->middleware('permission:template-jadwal');

    Route::get('jadwal/{tipe}/{id}', [JadwalAbsensiController::class, 'create'])
        ->middleware('permission:tambah-jadwal');

    Route::resource('jadwal', JadwalAbsensiController::class);

    // Route::resource('status', StatusAbsenController::class);

    Route::resource('kenaikan', KenaikanController::class)
        ->middleware('permission:view-kenaikan');

    Route::resource('kenaikankontrak', KenaikanKontrakController::class)
        ->middleware('permission:view-kenaikan');

    Route::resource('penilaian', PenilaianPekerjaController::class)
        ->middleware('permission:view-poin-penilaian');

    Route::resource('detail', DetailJabatanController::class);


    Route::get('/datakaryawan/export', [DataKaryawanController::class, 'export'])
        ->middleware('permission:view-kepegawaian')
        ->name('datakaryawan.export');

    Route::post('/datakaryawan/import', [DataKaryawanController::class, 'import'])
        ->name('datakaryawan.import')
        ->middleware('permission:view-kepegawaian');

    Route::resource('datakaryawan', DataKaryawanController::class)
        ->middleware('permission:view-kepegawaian');

    Route::resource('detailkaryawan', DetailKaryawanController::class)
        ->middleware('permission:detail-data-karyawan');

    Route::get('editKaryawan/{id}', [DataKaryawanController::class, 'edit'])
        ->name('editKaryawan.edit')
        ->middleware('permission:edit-data-karyawan');


    Route::get('/detailkeuangan/export/{user}/{bulan}/{tahun}', [DetailKeuanganController::class, 'export'])
        ->name('detailkeuangan.export')
        ->middleware('permission:view-keuangan');

    Route::resource('detailkeuangan', DetailKeuanganController::class)
        ->middleware('permission:view-keuangan');


    Route::resource('tukin', TunjanganKinerjaController::class)
        ->middleware('tunjangan-kinerja');

    Route::resource('masakerja', MasaKerjaController::class);

    Route::resource('levelunit', LevelUnitController::class);


    Route::resource('unitkerja', UnitKerjaController::class)
        ->middleware('permission:unit-kerja');


    // Route::resource('userprofile', UserProfileController::class);
    // Route::get('/userprofile', [UserProfileController::class, 'index'])->name('userprofile');

    Route::get('/userprofile/editnomor', [UserProfileController::class, 'editNomor'])
        ->name('userprofile.editnomor');

    Route::get('/userprofile/editemail', [UserProfileController::class, 'editEmail'])
        ->name('userprofile.editemail');

    Route::get('/userprofile/editpassword', [UserProfileController::class, 'editPassword'])
        ->name('userprofile.editpassword');

    Route::get('/userprofile/editprofile', [UserProfileController::class, 'editProfile'])
        ->name('userprofile.editprofile');

    Route::get('/userprofile/editusername', action: [UserProfileController::class, 'editUsername'])
        ->name('userprofile.editusername');

    Route::get('keuangan/{user}/potongan/{bulan}/{tahun}', [KeuanganController::class, 'potongan'])
        ->name('keuangan.potongan')
        ->middleware('permission:view-keuangan');

    Route::get('/userprofile/upload', action: [UserProfileController::class, 'upload'])
        ->name('userprofile.upload');


    // Download dokumen milik user yang sedang login atau role dengan izin upload kelengkapan karyawan
    Route::get('/userprofile/download/{id}', function ($id) {
        $file = SourceFile::findOrFail($id);

        if ($file->user_id !== Auth::id() && !Auth::user()->canUploadKelengkapanKaryawan()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh dokumen ini.');
        }

        $filePath = storage_path('app/public/' . $file->path);

        if (!file_exists($filePath)) {
            abort(404, 'File tidak ditemukan.');
        }

        return response()->download(
            $filePath,
            $file->name
        );

    })->name('userprofile.download');


    Route::get('/keuangan/export', [KeuanganController::class, 'export'])
        ->name('keuangan.export')
        ->middleware('permission:view-keuangan');

    Route::get('/keuangan/tukin/export', [KeuanganController::class, 'exportTukin'])
        ->name('keuangan.tukin.export')
        ->middleware('permission:view-keuangan');

    Route::get('/keuangan/urutan/user/{jenis}', [KeuanganController::class, 'urutanUser'])
        ->name('keuangan.urutan.user')
        ->middleware('permission:view-keuangan');

    Route::resource('keuangan', KeuanganController::class)
        ->middleware('permission:view-keuangan');

    Route::get('userprofile', [UserProfileController::class, 'index'])
        ->name('userprofile.index');

    Route::resource('proposionalitas', ProposionalitasPointController::class);

    Route::resource('poinperan', PointPeranController::class)
        ->middleware('permission:view-poin-peran');

    Route::resource('tukinjabatan', TukinJabatanController::class);

    Route::resource('timer', TimerController::class)
        ->middleware('permission:timer');

    Route::resource('riwayatcuti', CutiController::class)
        ->middleware('permission:approval-cuti');

    Route::resource('riwayatizin', IzinController::class)
        ->middleware('permission:approval-izin');

    // Route::resource('cuti', CutiController::class);

    Route::resource('importgaji', ImportGajiController::class)
        ->middleware('permission:view-import-gaji');

    Route::resource('approvalcuti', CutiController::class)
        ->middleware('permission:approval-cuti');

    Route::resource('approvalizin', IzinController::class)
        ->middleware('permission:approval-izin');

    Route::resource('approvaltukar', TukarJadwalController::class)
        ->middleware('permission:approval-tukar-jadwal');

    Route::resource('riwayatapproval', RiwayatApprovalController::class);

    Route::resource('peringatan', PeringatanKaryawanController::class);

    Route::resource('slipgaji', GajiNettoController::class);

    Route::get('/slip-gaji/download/{id}', [GajiNettoController::class, 'download'])
        ->name('slipgaji.download');


    // Hapus route 'create' bawaan dari resource
    Route::resource('aktivitasabsensi', AktivitasAbsensiController::class)
        ->except(['create']);

    // Route custom untuk create dengan parameter user_id
    Route::get('/aktivitasabsensi/create/{user_id?}', [AktivitasAbsensiController::class, 'create'])
        ->name('aktivitasabsensi.create');


    Route::resource('katjab', KategoriJabatanController::class)
        ->middleware('permission:kategori-jabatan');

    Route::get('liburnasional/{tipe}/{holiday}', [HolidaysController::class, 'create']);

    Route::resource('liburnasional', HolidaysController::class);


    Route::get('jatahcuti/{tipe}/{cuti}', [MasterJatahCutiController::class, 'create'])
        ->middleware('permission:jatah-cuti');

    Route::resource('jatahcuti', MasterJatahCutiController::class)
        ->middleware('permission:jatah-cuti');

    Route::get('/pengurutan-approval-cuti', function () {
        return view('pengurutan-approval-cuti.index');
    })
        ->middleware('permission:view-kepegawaian')
        ->name('pengurutan-approval-cuti.index');

        // Master Cuti
    Route::get('/mastercuti', [MasterCutiController::class, 'index'])
        ->middleware('permission:master-cuti')
        ->name('mastercuti.index');

    Route::post('/mastercuti', [MasterCutiController::class, 'store'])
        ->middleware('permission:master-cuti')
        ->name('mastercuti.store');

    Route::put('/mastercuti/{id}', [MasterCutiController::class, 'update'])
        ->middleware('permission:master-cuti')
        ->name('mastercuti.update');

    Route::patch('/mastercuti/{id}/status', [MasterCutiController::class, 'updateStatus'])
        ->middleware('permission:master-cuti')
        ->name('mastercuti.status');


    // Master Izin
    Route::get('/masterizin', [MasterIzinController::class, 'index'])
        ->middleware('permission:master-izin')
        ->name('masterizin.index');

    Route::post('/masterizin', [MasterIzinController::class, 'store'])
        ->middleware('permission:master-izin')
        ->name('masterizin.store');

    Route::put('/masterizin/{id}', [MasterIzinController::class, 'update'])
        ->middleware('permission:master-izin')
        ->name('masterizin.update');

    Route::patch('/masterizin/{id}/status', [MasterIzinController::class, 'updateStatus'])
        ->middleware('permission:master-izin')
        ->name('masterizin.status');


    Route::get('penyesuaian/{tipe}/{penyesuaian}', [MasterPenyesuaianController::class, 'create'])
        ->middleware('permission:penyesuaian');

    Route::resource('penyesuaian', MasterPenyesuaianController::class)
        ->middleware('permission:penyesuaian');

    Route::get('gapokkontrak/{tipe}/{gapokkontrak}', [GapokKontrakController::class, 'create']);

    Route::resource('gapokkontrak', GapokKontrakController::class);
    Route::get('pengajuan/create/{tipe}', [PengajuanController::class, 'create'])->name('pengajuan.create');
    Route::get('pengajuan/create/{tipe}/{userid}', [PengajuanController::class, 'create'])->name('pengajuan.createbyid');
    Route::get('pengajuan/{tipe}', [PengajuanController::class, 'index'])->name('pengajuan.index');
    Route::get('pph/{tipe}/{pph}', [KategoripphController::class, 'create'])->middleware('permission:kategori-pph');
    Route::resource('pph', KategoripphController::class)->middleware('permission:kategori-pph');
    Route::resource('overridelokasi', OverrideLokasiController::class)->middleware('permission:override-lokasi');

    // Formulir KPI
    Route::get('/kpi/create/{userId}', function ($userId) {
        return view('kpi.create', ['userId' => $userId, 'kpiId' => null]);
    })->name('kpi.create');

    Route::get('/kpi/edit/{userId}/{kpiId}', function ($userId, $kpiId) {
        return view('kpi.create', ['userId' => $userId, 'kpiId' => $kpiId]);
    })->name('kpi.edit');
});


require __DIR__ . '/auth.php';
