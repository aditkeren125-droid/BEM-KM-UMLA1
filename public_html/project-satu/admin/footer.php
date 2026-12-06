</div>
<!-- FOOTER -->
<div class="footer-bar" id="footerBar">
  <span>© 2025 PojokLogika Parts Admin. All rights reserved.</span>
  <span class="ms-auto">v2.1.0 • Server Time: 14:30 WIB</span>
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
    const icon = document.getElementById('sidebarToggleIcon');
    
    sidebar.classList.toggle('collapsed');
    mainWrapper.classList.toggle('expanded');
    footerBar.classList.toggle('expanded');
    
    // Toggle icon direction
    if (sidebar.classList.contains('collapsed')) {
      icon.classList.remove('bi-chevron-double-left');
      icon.classList.add('bi-chevron-double-right');
    } else {
      icon.classList.remove('bi-chevron-double-right');
      icon.classList.add('bi-chevron-double-left');
    }
  }
</script>
</body>
</html>