<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terjadi kesalahan di sistem · Tunika Farm</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="container py-5">
        <div class="card card-body mx-auto" style="max-width: 560px">
            <h1 class="h3">Terjadi kesalahan di sistem</h1>
            <p class="text-muted">Permintaanmu belum bisa diproses. Coba lagi beberapa saat. Jika sudah membayar, cek menu Pesanan Saya sebelum mengirim ulang.</p>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="button" onclick="history.back()">Kembali</button>
                <a class="btn btn-outline-secondary" href="{{ url('/') }}">Ke halaman utama</a>
            </div>
        </div>
    </main>
</body>
</html>
