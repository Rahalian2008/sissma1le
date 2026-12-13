# Aturan Otomatis Update & Push ke GitHub

Setiap pembaruan aplikasi di workspace `sissma1le` **wajib** selalu langsung di-update ke GitHub (`origin main`) begitu perubahan selesai dan terverifikasi:

1. **Verifikasi Sebelum Commit:**
   - Pastikan seluruh berkas `.php` yang diubah lolos `php vendor/bin/pint --dirty --format agent` dan test fitur terkait lolos (`php artisan test ... --compact`).

2. **Commit Selektif & Push Otomatis (`http.sslBackend=openssl`):**
   - Repo ini menggunakan `.git/config` lokal `http.sslBackend = openssl` (untuk menghindari galat Windows `schannel: SEC_E_UNTRUSTED_ROOT`) dan `.git/hooks/post-commit` yang otomatis mengirim setiap commit ke `origin`.
   - Stage **hanya** berkas perubahan tugas yang relevan (jangan men-stage file sensitif `.env*`, log, file scratch root, atau penghapusan file SQL/panduan yang tidak terkait), lalu jalankan `git commit -m "..."` sehingga hook `post-commit` langsung mem-push ke `origin main`, **atau** jalankan `php artisan git:sync --message="..."`.

3. **Jangan Biarkan Perubahan Tertinggal Lokal:**
   - Pada akhir setiap sesi tugas pengkodean, pastikan `git rev-list --left-right --count origin/main...main` menunjukkan commit tugas sudah berada di `origin/main` sehingga siap dideploy ke Hostinger.
