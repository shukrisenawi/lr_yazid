# Penghantaran invois pembelian

- E-mel bayaran berjaya melampirkan invois HTML (boleh dibuka, dicetak atau disimpan sebagai PDF melalui pelayar).
- Invois dijana automatik oleh pekerja `commerce-notices` selepas bayaran disahkan oleh gateway, bukan berdasarkan halaman pulangan pelayar.
- Bayaran gagal atau memerlukan semakan tidak menerima invois. Akaun mesti mempunyai e-mel yang disahkan dan tidak berubah sejak notis dibariskan.
- Rekod invois dan penghantaran sedia ada digunakan semula semasa retry; invois automatik mempunyai `issued_by = null`.

## Keperluan pelayan

1. Jalankan `php artisan migrate --force`.
2. Aktifkan invois dan lengkapkan nama, alamat serta e-mel penjual di tetapan invois admin.
3. Konfigurasi mailer sebenar (contohnya SMTP) serta alamat penghantar. Mailer `log` atau `array` tidak menghantar e-mel sebenar.
4. Pastikan pekerja `php artisan queue:work database --queue=commerce-notices --tries=3` berjalan di bawah process supervisor.
5. Restart pekerja selepas deployment: `php artisan queue:restart`.

Jika maklumat penjual belum lengkap, bayaran kekal berjaya tetapi job e-mel gagal tanpa menghantar e-mel tanpa invois. Selepas pembetulan, semak `php artisan queue:failed` dan retry job berkaitan menggunakan `php artisan queue:retry <id>`. Semak status penghantaran di direktori notis perdagangan admin.

Pengujian menggunakan mailer `array` mengesahkan penerima dan lampiran tanpa menghantar e-mel sebenar. Penerimaan peti masuk sebenar memerlukan ujian SMTP pada pelayan deployment.
