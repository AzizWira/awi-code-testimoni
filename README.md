# Testimoni Awi Code

Galeri publik untuk testimoni yang diterbitkan melalui Invoice & Receipt Manager. Halaman ini membaca katalog dan foto publik dari invoice. Seluruh data testimoni berada di database invoice.

Galeri menggunakan pagination server, tema terang/gelap, dan thumbnail WebP yang diminta saat mendekati viewport. Foto ukuran penuh baru diminta ketika kartu dibuka. Tanggal pembuatan dan pembaruan ditampilkan dalam WIB.

## Menjalankan

PHP 8.3+ dengan cURL dan mbstring.

    php -S 127.0.0.1:8081 -t public

Sumber data default adalah https://invoice.awicode.com. Isi variabel lingkungan TESTIMONIAL_INVOICE_ORIGIN jika memakai instance invoice lain untuk pengujian.

## Deployment Hostinger

Checkout repo di luar document root, kemudian salin isi folder public, termasuk .htaccess, ke document root testimoni.awicode.com. Deploy pembaruan aplikasi invoice dan migrasinya terlebih dahulu. Verifikasi katalog serta salah satu foto terbit dari galeri. File konfigurasi dan rahasia database hanya berada di aplikasi invoice.
