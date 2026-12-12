// RELAY — global JS: dark/light mode toggle
(function () {
    var saved = localStorage.getItem('relay-theme') || 'dark';
    document.documentElement.setAttribute('data-bs-theme', saved);

    document.addEventListener('DOMContentLoaded', function () {
        var btn = document.getElementById('theme-toggle');
        if (!btn) return;

        setIcon(saved);

        btn.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            localStorage.setItem('relay-theme', next);
            setIcon(next);
        });

        function setIcon(theme) {
            var icon = btn.querySelector('i');
            if (!icon) return;
            if (theme === 'dark') {
                icon.className = 'bi bi-sun-fill';
            } else {
                icon.className = 'bi bi-moon-stars-fill';
            }
        }
    });
})();
