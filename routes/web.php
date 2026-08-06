<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GuruBankAccountController as AdminGuruBankAccountController;
use App\Http\Controllers\Admin\GuruController as AdminGuruController;
use App\Http\Controllers\Admin\GuruSalaryComponentController as AdminGuruSalaryComponentController;
use App\Http\Controllers\Admin\LeaveRequestController as AdminLeaveRequestController;
use App\Http\Controllers\Admin\PayslipController as AdminPayslipController;
use App\Http\Controllers\Admin\PayslipDetailController as AdminPayslipDetailController;
use App\Http\Controllers\Admin\SalaryComponentController as AdminSalaryComponentController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Guru\AttendanceController;
use App\Http\Controllers\Guru\DashboardController;
use App\Http\Controllers\Guru\FaceIdController;
use App\Http\Controllers\Guru\LeaveRequestController;
use App\Http\Controllers\Guru\PayslipController;
use App\Http\Controllers\Guru\ScheduleController;
use App\Http\Controllers\Kepsek\DashboardController as KepsekDashboardController;
use App\Http\Controllers\Kepsek\PayslipApprovalController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController as PortalProfileController;
use App\Http\Controllers\SensitiveFileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::get('guru/login', fn () => redirect()->route('login'))->name('guru.login');
Route::get('admin/login', fn () => redirect()->route('login'))->name('admin.login.legacy');
Route::get('kepsek/login', fn () => redirect()->route('login'))->name('kepsek.login.legacy');

Route::middleware('auth')->group(function (): void {
    Route::get('/', PortalController::class)->name('home');
    Route::get('portal', PortalController::class)->name('portal');
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('files/leaves/{leaveRequest}/attachment', [SensitiveFileController::class, 'leaveAttachment'])
        ->name('files.leaves.attachment');
    Route::get('files/payslips/{payslip}/payment-proof', [SensitiveFileController::class, 'paymentProof'])
        ->name('files.payslips.payment-proof');
    Route::get('files/attendances/{attendance}/bukti-pulang-awal', [SensitiveFileController::class, 'buktiPulangAwal'])
        ->name('files.attendances.bukti-pulang-awal');
    Route::get('files/attendances/{attendance}/{kind}', [SensitiveFileController::class, 'attendancePhoto'])
        ->name('files.attendances.photo');
    Route::middleware(['role:admin,kepsek,guru', 'face.id'])->group(function (): void {
        Route::get('profil', [PortalProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profil', [PortalProfileController::class, 'update'])->name('profile.update');
        Route::put('profil/password', [PortalProfileController::class, 'password'])->name('profile.password');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::redirect('jadwal-mengajar', '/admin/schedules')->name('legacy.schedules');
        Route::redirect('rekap-presensi', '/admin/attendances')->name('legacy.attendances');
        Route::redirect('pengajuan-izin', '/admin/leave-requests')->name('legacy.leave-requests');
        Route::redirect('komponen-gaji', '/admin/salary-components')->name('legacy.salary-components');
        Route::redirect('nominal-khusus-guru', '/admin/guru-salary-components')->name('legacy.guru-salary-components');
        Route::redirect('slip-gaji', '/admin/payslips')->name('legacy.payslips');
        Route::redirect('pengaturan-sistem', '/admin/settings')->name('legacy.settings');

        Route::post('gurus/{guru}/invite', [AdminGuruController::class, 'invite'])->name('gurus.invite');
        Route::resource('gurus', AdminGuruController::class)->except('show');
        Route::get('bank-accounts', [AdminGuruBankAccountController::class, 'index'])->name('bank-accounts.index');

        Route::resource('schedules', AdminScheduleController::class)->except('show');
        Route::get('attendances/export', [AdminAttendanceController::class, 'export'])->name('attendances.export');
        Route::resource('attendances', AdminAttendanceController::class)->except('show');

        Route::patch('leave-requests/{leaveRequest}/approve', [AdminLeaveRequestController::class, 'approve'])->name('leave-requests.approve');
        Route::patch('leave-requests/{leaveRequest}/reject', [AdminLeaveRequestController::class, 'reject'])->name('leave-requests.reject');
        Route::resource('leave-requests', AdminLeaveRequestController::class)->except('show');

        Route::resource('salary-components', AdminSalaryComponentController::class)->except('show');
        Route::resource('guru-salary-components', AdminGuruSalaryComponentController::class)->except('show');

        Route::get('payslips/export', [AdminPayslipController::class, 'export'])->name('payslips.export');
        Route::post('payslips/generate', [AdminPayslipController::class, 'generate'])->name('payslips.generate');
        Route::patch('payslips/{payslip}/submit', [AdminPayslipController::class, 'submit'])->name('payslips.submit');
        Route::patch('payslips/{payslip}/approve', [AdminPayslipController::class, 'approve'])->name('payslips.approve');
        Route::post('payslips/{payslip}/payment', [AdminPayslipController::class, 'uploadPaymentProof'])->name('payslips.payment');
        Route::resource('payslips', AdminPayslipController::class)->except('show');
        Route::resource('payslip-details', AdminPayslipDetailController::class)->except('show');

        Route::get('settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::get('settings/{setting}/edit', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings/{setting}', [AdminSettingController::class, 'update'])->name('settings.update');
    });

    // Presensi & Face ID berlaku untuk semua pegawai pengajar: guru dan
    // kepala sekolah (guru dengan tugas tambahan). Admin adalah operator
    // sistem dan bukan objek penggajian.
    Route::prefix('guru')->name('guru.')->middleware('role:guru,kepsek')->group(function (): void {
        Route::get('face-id', [FaceIdController::class, 'create'])->name('face-id.create');
        Route::post('face-id', [FaceIdController::class, 'store'])->name('face-id.store');

        Route::middleware('face.id')->group(function (): void {
            Route::get('presensi', [AttendanceController::class, 'create'])->name('attendance.create');
            Route::post('presensi', [AttendanceController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('attendance.store');
            Route::get('riwayat-presensi', [AttendanceController::class, 'index'])->name('attendance.index');
        });
    });

    Route::prefix('kepsek')->name('kepsek.')->middleware(['role:kepsek', 'face.id'])->group(function (): void {
        Route::get('/', KepsekDashboardController::class)->name('dashboard');
        Route::redirect('persetujuan-gaji', '/kepsek/payslips')->name('legacy.payslips');
        Route::get('payslips', [PayslipApprovalController::class, 'index'])->name('payslips.index');
        Route::get('payslips/{payslip}', [PayslipApprovalController::class, 'show'])->name('payslips.show');
        Route::patch('payslips/{payslip}/approve', [PayslipApprovalController::class, 'approve'])->name('payslips.approve');
        Route::patch('payslips/{payslip}/reject', [PayslipApprovalController::class, 'reject'])->name('payslips.reject');
    });

    Route::prefix('guru')->name('guru.')->middleware(['role:guru', 'face.id'])->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('jadwal-mengajar', ScheduleController::class)->name('schedules.index');
        Route::get('slip-gaji', [PayslipController::class, 'index'])->name('payslips.index');
        Route::post('slip-gaji/{payslip}/follow-up', [PayslipController::class, 'followUp'])->name('payslips.follow-up');
        Route::get('slip-gaji/{payslip}/pdf', [PayslipController::class, 'pdf'])->name('payslips.pdf');
        Route::get('slip-gaji/{payslip}', [PayslipController::class, 'show'])->name('payslips.show');

        Route::get('pengajuan-izin', [LeaveRequestController::class, 'index'])->name('leaves.index');
        Route::get('pengajuan-izin/buat', [LeaveRequestController::class, 'create'])->name('leaves.create');
        Route::post('pengajuan-izin', [LeaveRequestController::class, 'store'])->name('leaves.store');

        Route::get('profil', [PortalProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profil', [PortalProfileController::class, 'update'])->name('profile.update');
        Route::put('profil/password', [PortalProfileController::class, 'password'])->name('profile.password');
    });
});
