<footer class="app-footer">
    <span>Sufiportal V2 - Established in 2026 by IT DWH.</span>
</footer>
<script>
    // =========================
    // SIDEBAR TOGGLE
    // =========================
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('close');
            mainContent.classList.toggle('expand');
        });
    }

    // =========================
    // MAIN MENU
    // =========================
    function toggleMainMenu(button) {
        const submenu = button.nextElementSibling;
        const arrow = button.querySelector('.arrow');

        if (submenu) submenu.classList.toggle('show');
        if (arrow) arrow.classList.toggle('rotate');
    }

    // =========================
    // SUB MENU (Versi Optimal & Otomatis Tutup Menu Lain)
    // =========================
    function toggleSubmenu(button) {
        const currentSubmenu = button.nextElementSibling;
        const currentArrow = button.querySelector('.arrow-small');

        if (!currentSubmenu) return;

        // Cari parent submenu
        const parentMenu = button.closest('.submenu');

        if (parentMenu) {
            // Tutup semua submenu lain
            parentMenu.querySelectorAll('.submenu-child').forEach(function(item){
                if(item !== currentSubmenu){
                    item.classList.remove('show');
                }
            });

            // Reset arrow lain
            parentMenu.querySelectorAll('.arrow-small').forEach(function(item){
                if(item !== currentArrow){
                    item.classList.remove('rotate');
                }
            });
        }

        // Toggle submenu yang dipilih
        currentSubmenu.classList.toggle('show');
        if (currentArrow) currentArrow.classList.toggle('rotate');
    }
</script>