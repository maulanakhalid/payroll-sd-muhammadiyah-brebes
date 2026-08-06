# Alur Sistem Penggajian Guru

## Role

### Admin / TU
- Mengelola akun guru dan kepala sekolah.
- Mengelola jadwal mengajar dan JTM.
- Mengelola setting presensi, termasuk radius lokasi, jam masuk, dan denda terlambat.
- Mengelola komponen gaji.
- Menghitung gaji bulanan.
- Mengajukan slip gaji ke kepala sekolah.
- Upload bukti transfer setelah pembayaran manual.

### Guru
- Presensi masuk dan pulang menggunakan kamera dan GPS.
- Melihat riwayat presensi melalui tabel Filament.
- Mengajukan izin, sakit, atau cuti melalui form Filament.
- Melihat jadwal mengajar melalui tabel Filament.
- Melihat slip gaji yang sudah disetujui atau dibayar melalui tabel Filament.
- Melihat bukti transfer jika payroll sudah dibayar.

### Kepala Sekolah
- Melihat payroll yang menunggu approval melalui tabel Filament.
- Menyetujui atau menolak payroll melalui action Filament.
- Melihat riwayat payroll berdasarkan filter status.

## Alur Penggajian

1. Admin melengkapi data guru, jadwal, dan komponen gaji.
2. Guru melakukan presensi harian.
3. Sistem memberi status `Hadir` atau `Terlambat` berdasarkan setting `attendance_start_time`.
4. Admin membuka menu Slip Gaji lalu menjalankan `Hitung Gaji Bulanan`.
5. Sistem membuat slip gaji status `DRAFT`.
6. Admin mengajukan slip ke kepala sekolah.
7. Status berubah menjadi menunggu persetujuan.
8. Kepala sekolah menyetujui atau menolak.
9. Jika disetujui, status menjadi disetujui.
10. Admin melakukan transfer manual.
11. Admin upload bukti transfer.
12. Status menjadi dibayar.
13. Guru dapat melihat slip gaji dan bukti transfer.

## Alur Pengajuan Izin

1. Guru membuka menu Pengajuan Izin.
2. Guru mengisi jenis izin, tanggal, dan alasan.
3. Pengajuan masuk dengan status menunggu persetujuan.
4. Admin membuka menu Pengajuan Izin.
5. Admin menyetujui atau menolak pengajuan.

## Urutan Demo

1. Login admin di `/admin`.
2. Tampilkan data guru, jadwal, komponen gaji, dan setting.
3. Login guru di `/guru`.
4. Tampilkan presensi, resource riwayat presensi, pengajuan izin, jadwal, dan slip gaji.
5. Login admin lagi, generate payroll, lalu ajukan payroll.
6. Login kepala sekolah di `/kepsek`.
7. Setujui gaji dari menu Persetujuan Gaji.
8. Login admin, upload bukti transfer.
9. Login guru, lihat slip gaji dan bukti transfer.
