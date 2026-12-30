<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Accounting &amp; Budget</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('public/css/shared.css') }}">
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