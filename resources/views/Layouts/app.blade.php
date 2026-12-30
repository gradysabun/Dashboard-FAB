<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard FAB</title>
    <!-- Masukkan CSS / Asset di sini -->
</head>
<body>

    <!-- 1. Panggil Header -->
    @include('Template.header')

    <!-- 2. Bagian Konten Utama (Module / Page) yang Berubah-ubah -->
    <div class="content-wrapper">
        @yield('content')
    </div>

    <!-- 3. Panggil Footer -->
    @include('Template.footer')

</body>
</html>