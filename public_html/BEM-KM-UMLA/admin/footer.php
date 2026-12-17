</div>
<!-- FOOTER -->
<div class="footer-bar" id="footerBar">
  <span>© <?php echo date('Y'); ?> <b>BEM-KM-UMLA</b> · Kabinet Satu Arah 2026/2027</span>
  <span class="ms-auto">Panel Admin</span>
</div>
<!-- end appcontainer -->
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Toggle Sidebar Collapse
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainWrapper = document.getElementById('mainWrapper');
    const footerBar = document.getElementById('footerBar');
    const label = document.getElementById('sidebarToggleLabel');
    
    sidebar.classList.toggle('collapsed');
    mainWrapper.classList.toggle('expanded');
    footerBar.classList.toggle('expanded');
    
    if (sidebar.classList.contains('collapsed')) {
      label.textContent = 'Buka';
    } else {
      label.textContent = 'Ciutkan';
    }
  }
</script>
<script>
  // Batas 300 KB untuk SEMUA input unggah gambar di admin (pengecekan di browser;
  // server tetap memeriksa ulang). Input yang sudah punya pengecekan sendiri dilewati.
  document.addEventListener('change', function (ev) {
    const el = ev.target;
    if (!el || el.type !== 'file' || el.id === 'inputGambar' || el.hasAttribute('onchange')) return;
    const MAKS = 300 * 1024;
    for (const f of el.files) {
      if (f.size > MAKS) {
        alert('Ukuran file ' + (f.size / 1024).toFixed(1) + ' KB. Batas maksimal adalah 300 KB!');
        el.value = '';
        return;
      }
    }
  });
</script>
</body>
</html>