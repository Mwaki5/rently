<script>
    (function () {
        try {
            const stored = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const isDark = stored ? stored === 'dark' : prefersDark;

            document.documentElement.classList.toggle('dark', isDark);
        } catch (error) {
            // localStorage can be unavailable in private or restricted contexts.
        }
    })();
</script>
