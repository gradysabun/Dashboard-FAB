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
                                       class="submenu-link {{ $activeAlias === $sub3['alias'] ? 'active' : '' }}">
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
            <div class="user-name fw-bold text-truncate">{{ session('USERNAME', 'Guest') }}</div>
            <small class="user-role text-white-50 text-truncate d-block">{{ session('role', 'User') }}</small>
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