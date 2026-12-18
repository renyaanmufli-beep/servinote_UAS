servisnote\_UTS

selanjutnya kita masuk ke UAS

Ambil satu fungsi yang memiliki percabangan dari aplikasi UTS. Tulis perilaku yang seharusnya dihasilkan fungsi itu, lalu uji jalur eksekusinya.

1. Gambarkan graf alur kontrol (*Control Flow Graph* atau CFG) dari kode fungsi. Hitung kompleksitas siklomatik dan daftarkan jalur independennya.  
   Buatkan gambarnya jelas usahakan saya mengerti saat melihat gambarnya dan tanpa simbol-simbol aneh, jelaskan juga fungsi yang di pakai kemudian Hitung kompleksitas siklomatik dan daftarkan jalur independennya.  
2. Tentukan masukan dan hasil yang diharapkan untuk setiap jalur yang bisa dijalankan. Jalankan uji, lalu catat hasil aktual dan tunjukkan cabang yang dilewati. Jika suatu jalur tidak dapat dijalankan, jelaskan alasannya berdasarkan kondisi pada kode.  
3. Jelaskan perilaku fungsi yang berhasil Anda periksa. Jika menemukan cacat, jelaskan penyebabnya, perbaiki kode, dan tunjukkan hasil uji ulang.

Kumpulkan satu **laporan PDF**. Jika memakai LLM untuk UAS, sertakan lampiran sesi chat yang digunakan.

\#\#\# Struktur laporan UAS

1. **Identitas, aplikasi, dan fungsi.** Tulis nama, NIM, kelas, tautan aplikasi di InfinityFree, serta tautan repositori GitHub. Sebutkan nama fungsi, letak kodenya, dan perilaku yang diharapkan.  
2. **Graf alur kontrol dan kompleksitas.** Beri label pada simpul CFG agar urutan jalur bisa dirujuk. Tampilkan perhitungan kompleksitas siklomatik.  
3. **Jalur dan hasil uji.** Sajikan urutan simpul, masukan, hasil yang diharapkan, hasil aktual, serta bukti eksekusi setiap jalur yang diuji. Jelaskan alasannya jika suatu jalur tidak bisa dijalankan.  
4. **Kesimpulan dan tindak lanjut.** Jelaskan perilaku fungsi yang berhasil diperiksa. Jika ada cacat, sertakan penyebab, perbaikan, dan hasil uji ulang.

Jika file sesi chat terlalu besar untuk dilampirkan, cantumkan tautan langsung ke file tersebut di GitHub yang dapat dibuka dosen. Samarkan kata sandi dan token akses pada salinan sesi chat.

Saya akan buka isi aplikasi UTS Anda dulu, lalu memilih fungsi bercabang yang cocok untuk diuji dan menyusun laporannya.

Laporan PDF sudah jadi, beserta `index.php` yang sudah diperbaiki dan skrip uji `uji_jalur.php`.

Fungsi yang saya pilih adalah **`hitung_status()`**, yang menentukan status servis: Belum ada data, Terlambat, Segera, atau Aman.

* **CFG:** 18 simpul, 25 garis, kompleksitas siklomatik **9**.  
* **Jalur:** ada 9 jalur independen dan semuanya lulus. Ada juga 12 jalur yang mustahil dijalankan, dan alasannya dijelaskan di laporan.  
* **Cacat:** servis tanggal 30 November ditambah 3 bulan menjadi **2 Maret**, padahal seharusnya 28 Februari. Akibatnya status bisa salah. Setelah diperbaiki, uji ulang lulus 12 dari 12\.

Aturan "pakai hari terakhir bulan" adalah asumsi saya tentang perilaku yang benar, karena README Anda tidak mengaturnya. Pastikan Anda setuju.

**Yang perlu Anda lakukan sebelum dikumpulkan:**

1. Isi **nama, NIM, kelas, dan tautan InfinityFree**. Kalau Anda kirim datanya ke saya, saya isikan.  
2. Unggah `index.php` baru ke **InfinityFree dan GitHub**, serta `uji_jalur.php` ke GitHub.  
3. Jalankan `php uji_jalur.php index.php` di komputer Anda dan pahami hasilnya. Pengujian di laporan saya jalankan di lingkungan saya (PHP 8.3), jadi tambahkan tangkapan layar Anda sendiri jika dosen memintanya.  
4. Simpan sesi chat ini, samarkan kata sandi atau token bila ada, unggah ke GitHub, lalu cantumkan tautannya di bagian Lampiran.

Satu hal dari UTS: di "Tabel kasus uji.pdf", kasus nomor 3 (50.000.001) tertulis **GAGAL**, padahal hasil aktualnya sesuai harapan (ditolak). Kalau tabel itu masih bisa direvisi, statusnya seharusnya **LULUS**.

Laporan UAS ServisNote  
Dokumen·PDF  
Index  
Kode·PHP  
Uji jalur  
Kode·PHP

fungsi apa yang digambarkan

Yang digambarkan di CFG adalah fungsi **`hitung_status()`**, ada di `index.php` baris 146 sampai 188 (versi UTS).

Fungsinya **menentukan apakah suatu jenis servis motor sudah waktunya dikerjakan**, misalnya ganti oli atau aki. Tampilannya di aplikasi ada pada panel "Servis yang perlu diperhatikan".

**Yang dibutuhkan fungsi:**

* jenis servis  
* catatan servis terakhir (tanggal dan km)  
* km motor sekarang  
* tanggal hari ini

**Hasilnya salah satu dari empat status:**

| Status | Kapan muncul | Simpul di gambar |
| ----- | ----- | ----- |
| Belum ada data | Servis itu belum pernah dicatat | 3 |
| Terlambat | Tanggal jatuh tempo sudah lewat, atau sisa km 0 atau kurang | 11 |
| Segera | Sisa 14 hari atau kurang, atau sisa 500 km atau kurang | 15 |
| Aman | Selain kondisi di atas | 16 |

**Contoh:** ganti oli berlaku setiap 2.500 km atau 3 bulan. Jika oli terakhir diganti di 7.000 km dan motor sekarang sudah 10.000 km, jaraknya 3.000 km. Itu melewati batas 2.500 km, jadi statusnya **Terlambat**, walaupun belum 3 bulan.

Kalau dosen bertanya, Anda bisa menjawab singkat: "Fungsi `hitung_status` menentukan status jatuh tempo servis berdasarkan waktu dan kilometer, mana yang tercapai lebih dulu."

