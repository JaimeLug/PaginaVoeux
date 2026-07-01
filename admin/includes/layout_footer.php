            </main>
        </div>
    </div>

    <script>
        // Sidebar como menú deslizable en pantallas chicas.
        (function () {
            var toggle = document.getElementById('admin-menu-toggle');
            var sidebar = document.getElementById('admin-sidebar');
            var overlay = document.getElementById('admin-overlay');
            if (!toggle || !sidebar) return;
            function close() { sidebar.classList.remove('is-open'); if (overlay) overlay.classList.remove('is-visible'); }
            toggle.addEventListener('click', function () {
                sidebar.classList.toggle('is-open');
                if (overlay) overlay.classList.toggle('is-visible');
            });
            if (overlay) overlay.addEventListener('click', close);
        })();
    </script>
</body>
</html>
