// =====================================================
// RELAY — Global JavaScript
// Handles dark/light mode toggle on every page.
// =====================================================

(function () {
    // Apply theme immediately (also done inline in <head> to avoid flash)
    var saved = localStorage.getItem('relay-theme') || 'dark';
    document.documentElement.setAttribute('data-bs-theme', saved);

    document.addEventListener('DOMContentLoaded', function () {
        var btn = document.getElementById('theme-toggle');
        if (!btn) return;

        updateIcon(saved);

        btn.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-bs-theme');
            var next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            localStorage.setItem('relay-theme', next);
            updateIcon(next);
        });

        function updateIcon(theme) {
            var icon = btn.querySelector('i');
            if (!icon) return;
            if (theme === 'dark') {
                icon.className = 'bi bi-sun-fill';      // dark mode → show sun (click to go light)
                btn.title = 'Passer en mode clair';
            } else {
                icon.className = 'bi bi-moon-stars-fill'; // light mode → show moon (click to go dark)
                btn.title = 'Passer en mode sombre';
            }
        }
    });
})();
