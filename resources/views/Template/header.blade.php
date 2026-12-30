<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Accounting & Budget</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-collapsed-width: 80px;
            --primary-gradient: linear-gradient(180deg, #003f88 0%, #00509d 60%, #d62828 100%);
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f7fb;
            overflow-x: hidden;
            font-size: 14px;
        }

        /* =========================
           SIDEBAR STYLING
        ========================= */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--primary-gradient);
            padding: 20px 15px;
            transition: width 0.3s ease;
            z-index: 1000;
            box-shadow: 4px 0 18px rgba(0,0,0,0.12);
            overflow-y: auto;
        }

        .sidebar.close {
            width: var(--sidebar-collapsed-width);
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }

        /* Logo Section */
        .logo-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .logo {
            max-width: 140px;
            background: white;
            padding: 6px 10px;
            border-radius: 10px;
            transition: 0.3s;
        }

        .sidebar.close .logo {
            display: none;
        }

        .toggle-btn {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 8px;
            background: rgba(255,255,255,0.15);
            color: white;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-btn:hover {
            background: rgba(255,255,255,0.25);
        }

        /* Menu Items */
        .menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding-bottom: 80px;
        }

        .menu a, .dropdown-btn, .submenu-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: white;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            background: transparent;
            border: none;
            width: 100%;
            text-align: left;
            transition: 0.2s ease;
            cursor: pointer;
        }

        .menu a:hover, .dropdown-btn:hover, .submenu-btn:hover {
            background: rgba(255,255,255,0.12);
        }

        .menu a.active {
            background: white;
            color: #003f88;
        }

        /* Submenus */
        .submenu, .submenu-child {
            display: none;
            flex-direction: column;
            margin-top: 4px;
            margin-left: 12px;
            gap: 4px;
        }

        .submenu.show, .submenu-child.show {
            display: flex;
        }

        .arrow, .arrow-small {
            margin-left: auto;
            transition: transform 0.3s ease;
        }

        .rotate {
            transform: rotate(180deg);
        }

        /* Collapse View Handling */
        .sidebar.close .menu-text,
        .sidebar.close .arrow,
        .sidebar.close .arrow-small,
        .sidebar.close .user-section {
            display: none !important;
        }

        .sidebar.close .submenu,
        .sidebar.close .submenu-child {
            display: none !important;
        }

        /* User Section */
        .user-section {
            position: fixed;
            bottom: 15px;
            left: 15px;
            width: 230px;
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(0,0,0,0.2);
            padding: 10px;
            border-radius: 12px;
            color: white;
        }

        .user-section img {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 2px solid white;
        }

        .logout-btn {
            border: none;
            background: transparent;
            color: white;
            padding: 6px 8px;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.2);
        }

        /* =========================
           MAIN CONTENT AREA
        ========================= */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            transition: margin-left 0.3s ease;
        }

        .main-content.expand {
            margin-left: var(--sidebar-collapsed-width);
        }
    </style>
</head>
<body>

@php
    // Susun menu 3 level: SUB_MENU -> SUB_MENU_2 -> SUB_MENU_3
    $menus = [];
    $activeAlias = request()->is('report/*') ? request()->segment(3) : null;
    $openSub1 = null;
    $openSub2 = null;

    foreach (($menu ?? []) as $row) {
        $menus[$row->SUB_MENU_NAME][$row->SUB_MENU_2_NAME][] = [
            'name'  => $row->SUB_MENU_3_NAME,
            'alias' => $row->SUB_MENU_3_ALIAS,
        ];

        // Menu yang sedang dibuka ikut terbuka otomatis
        if ($activeAlias && $row->SUB_MENU_3_ALIAS === $activeAlias) {
            $openSub1 = (string) $row->SUB_MENU_NAME;
            $openSub2 = (string) $row->SUB_MENU_2_NAME;
        }
    }
@endphp

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">

    <!-- LOGO -->
    <div class="logo-section">
        <img src="{{ asset('public/img/suzukifinance.png') }}" class="logo" alt="Logo">
        <button class="toggle-btn" id="toggleBtn" type="button">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>

    <!-- MENU -->
    <div class="menu">

        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-chart-line fa-fw"></i>
            <span class="menu-text">Dashboard</span>
        </a>

        @foreach ($menus as $sub1 => $sub2List)
            @php $sub1Open = ((string) $sub1 === $openSub1); @endphp

            <div class="menu-dropdown">
                <button class="dropdown-btn" type="button" onclick="toggleMainMenu(this)">
                    <i class="fa-solid fa-folder fa-fw"></i>
                    <span class="menu-text">{{ $sub1 }}</span>
                    <i class="fa-solid fa-chevron-down arrow {{ $sub1Open ? 'rotate' : '' }}"></i>
                </button>

                <div class="submenu {{ $sub1Open ? 'show' : '' }}">
                    @foreach ($sub2List as $sub2 => $sub3List)
                        @php $sub2Open = $sub1Open && ((string) $sub2 === $openSub2); @endphp

                        <div class="submenu-dropdown">
                            <button class="submenu-btn" type="button" onclick="toggleSubmenu(this)">
                                <i class="fa-regular fa-folder fa-fw"></i>
                                <span class="menu-text">{{ $sub2 }}</span>
                                <i class="fa-solid fa-chevron-down arrow-small {{ $sub2Open ? 'rotate' : '' }}"></i>
                            </button>

                            <div class="submenu-child {{ $sub2Open ? 'show' : '' }}">
                                @foreach ($sub3List as $sub3)
                                    <a href="{{ url('report/' . $sub3['alias']) }}"
                                       class="{{ $activeAlias === $sub3['alias'] ? 'active' : '' }}"
                                       style="font-size: 13px; padding: 8px 12px;">
                                        <i class="fa-solid fa-file-lines fa-fw"></i>
                                        <span class="menu-text">{{ $sub3['name'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <!-- USER -->
    <div class="user-section" id="userSection">
        <img src="{{ asset('/public/img/user.png') }}" alt="User">

        <div class="overflow-hidden">
            <div class="fw-bold text-truncate" style="font-size: 13px;">{{ session('USERNAME', 'Guest') }}</div>
            <small class="text-white-50 text-truncate d-block" style="font-size: 11px;">{{ session('role', 'User') }}</small>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="ms-auto m-0">
            @csrf
            <button type="submit" class="logout-btn" title="Logout">
                <i class="fa-solid fa-right-from-bracket"></i>
            </button>
        </form>
    </div>
</div>

<!-- MAIN CONTENT WRAPPER -->
<div class="main-content" id="mainContent">