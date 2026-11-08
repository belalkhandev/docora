{{-- Applies the visitor's saved theme (dark | light | system) before first paint. --}}
<script>
(function () {
    var root = document.documentElement, key = 'docora-theme', media = window.matchMedia('(prefers-color-scheme: dark)');
    function mode() { try { return localStorage.getItem(key) || 'system'; } catch (e) { return 'system'; } }
    function apply() { var v = mode(); root.classList.toggle('theme-dark', v === 'dark' || (v === 'system' && media.matches)); }
    window.docoraTheme = {
        get: mode,
        set: function (v) { try { v === 'system' ? localStorage.removeItem(key) : localStorage.setItem(key, v); } catch (e) {} apply(); }
    };
    media.addEventListener('change', apply);
    apply();
})();
</script>
