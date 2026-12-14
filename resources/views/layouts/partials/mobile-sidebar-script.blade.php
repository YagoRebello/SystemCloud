<script>
(function () {
    function isMobileNav() {
        return window.matchMedia('(max-width: 1023.98px)').matches;
    }

    function setOpen(open) {
        var sidebar = document.querySelector('[data-sidebar]');
        var overlay = document.querySelector('[data-sidebar-overlay]');
        var toggle = document.querySelector('[data-sidebar-toggle]');
        if (!sidebar || !overlay) {
            return;
        }

        if (!isMobileNav()) {
            overlay.classList.add('hidden');
            document.documentElement.classList.remove('overflow-hidden');
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
            }

            return;
        }

        sidebar.classList.toggle('-translate-x-full', !open);
        overlay.classList.toggle('hidden', !open);
        document.documentElement.classList.toggle('overflow-hidden', open);
        if (toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }

    function toggleSidebar(event) {
        if (event) {
            event.preventDefault();
        }
        if (!isMobileNav()) {
            return;
        }
        var sidebar = document.querySelector('[data-sidebar]');
        if (!sidebar) {
            return;
        }
        var opening = sidebar.classList.contains('-translate-x-full');
        setOpen(opening);
    }

    function bindMobileSidebar() {
        var toggle = document.querySelector('[data-sidebar-toggle]');
        if (!toggle || toggle.dataset.sidebarBound === '1') {
            return;
        }
        toggle.dataset.sidebarBound = '1';

        var overlay = document.querySelector('[data-sidebar-overlay]');
        var sidebar = document.querySelector('[data-sidebar]');

        toggle.addEventListener('click', toggleSidebar);
        overlay?.addEventListener('click', function () {
            setOpen(false);
        });

        sidebar?.querySelectorAll('nav a[href]').forEach(function (link) {
            link.addEventListener('click', function () {
                setOpen(false);
            });
        });

        window.matchMedia('(max-width: 1023.98px)').addEventListener('change', function () {
            setOpen(false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        });
    }

    bindMobileSidebar();
})();
</script>