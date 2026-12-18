<script>
    try {
        const theme = localStorage.getItem('waks-theme');
        document.documentElement.dataset.theme = theme === 'light' ? 'light' : 'dark';
    } catch {
        document.documentElement.dataset.theme = 'dark';
    }
</script>
