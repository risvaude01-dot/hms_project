</div> <script>
        // Tambahkan script JS global di sini jika diperlukan
        
        // Contoh: Logika untuk menampilkan alert yang hilang setelah beberapa detik
        document.addEventListener('DOMContentLoaded', function() {
            const alert = document.querySelector('.alert');
            if (alert) {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => alert.remove(), 500);
                }, 4000); 
            }
        });
    </script>
</body>
</html>