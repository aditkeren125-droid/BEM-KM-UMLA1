<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
  <title>Bulban Admin - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #0D6EFD; 
      --success: #198754;
      --warning: #FFC107;
      --danger: #DC3545;
      --dark: #212529;
      --gray: #6C757D;
      --border: #E5E7EB;
      --bg: #F5F6F8;
      --white: #FFFFFF;
      --sidebar-w: 220px;
      --sidebar-collapsed-w: 55px;
      --navbar-h: 60px;
      --footer-h: 45px;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--dark);
      font-size: 0.875rem;
      line-height: 1.5;
      min-width: 1366px;
    }
    a { color: inherit; text-decoration: none; }
    
    /* SIDEBAR */
    .sidebar {
      position: fixed; top: 0; left: 0; bottom: 0;
      width: var(--sidebar-w); background: var(--dark); color: #ccc;
      overflow-y: auto; overflow-x: hidden; z-index: 100;
      transition: width 0.2s ease;
    }
    .sidebar.collapsed { width: var(--sidebar-collapsed-w); }
    .sidebar .logo {
      padding: 1rem; font-weight: 700; font-size: 1.1rem; color: white;
      border-bottom: 1px solid rgba(255,255,255,0.1);
      display: flex; align-items: center; justify-content: space-between;
      white-space: nowrap;
    }
    .sidebar.collapsed .logo { justify-content: center; padding: 1rem 0.5rem; }
    .sidebar.collapsed .logo span { display: none; }
    .sidebar .collapse-btn {
      background: none; border: none; color: #aaa; cursor: pointer;
      font-size: 1.2rem; padding: 0; line-height: 1; transition: none;
    }
    .sidebar .collapse-btn:hover { color: white; }
    .sidebar.collapsed .collapse-btn { margin: 0 auto; }
    .sidebar .nav-link {
      color: #aaa; padding: 0.55rem 1rem; font-size: 0.8rem;
      display: flex; align-items: center; gap: 0.6rem; border-left: 3px solid transparent;
      transition: none; white-space: nowrap; overflow: hidden;
    }
    .sidebar.collapsed .nav-link { padding: 0.55rem 0.5rem; justify-content: center; }
    .sidebar.collapsed .nav-link span { display: none; }
    .sidebar .nav-link:hover, .sidebar .nav-link.active {
      color: white; background: rgba(255,255,255,0.06); border-left-color: var(--primary);
    }
    .sidebar .nav-link i { font-size: 1.1rem; min-width: 20px; text-align: center; }
    .sidebar .section-title {
      font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.8px;
      color: #666; padding: 1rem 1rem 0.4rem; white-space: nowrap; overflow: hidden;
    }
    .sidebar.collapsed .section-title { text-align: center; padding: 0.8rem 0.5rem 0.2rem; font-size: 0.6rem; }
    
    /* MAIN WRAPPER */
    .main-wrapper {
      margin-left: var(--sidebar-w); min-height: calc(100vh - var(--footer-h));
      transition: margin-left 0.2s ease;
    }
    .main-wrapper.expanded { margin-left: var(--sidebar-collapsed-w); }
    
    /* TOPBAR */
    .topbar {
      height: var(--navbar-h); background: var(--white); border-bottom: 1px solid var(--border);
      display: flex; align-items: center; padding: 0 1.5rem; position: sticky; top: 0; z-index: 90;
    }
    .topbar .page-title { font-weight: 600; font-size: 1rem; }
    .topbar .breadcrumb { font-size: 0.75rem; margin: 0; }
    
    /* CONTENT */
    .content-area { padding: 1.5rem; }
    .card-custom {
      background: var(--white); border: 1px solid var(--border); border-radius: 8px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.03); margin-bottom: 1.5rem;
    }
    .card-custom .card-header {
      background: var(--white); border-bottom: 1px solid var(--border);
      padding: 0.75rem 1rem; font-weight: 600; font-size: 0.85rem;
    }
    .card-custom .card-body { padding: 1rem; }
    .stat-card {
      background: var(--white); border: 1px solid var(--border); border-radius: 8px;
      padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center;
    }
    .stat-card .stat-value { font-size: 1.6rem; font-weight: 700; }
    .stat-card .stat-label { font-size: 0.75rem; color: var(--gray); }
    .table-custom { font-size: 0.8rem; margin: 0; }
    .table-custom th {
      background: var(--bg); border-bottom: 2px solid var(--border);
      font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.3px;
      color: var(--gray); padding: 0.6rem 0.75rem; white-space: nowrap;
    }
    .table-custom td { padding: 0.55rem 0.75rem; vertical-align: middle; white-space: nowrap; }
    .badge-status { font-size: 0.7rem; padding: 0.25rem 0.6rem; border-radius: 20px; font-weight: 500; }
    .form-control-sm, .form-select-sm { font-size: 0.8rem; border-radius: 6px; }
    .btn-sm-custom { font-size: 0.75rem; padding: 0.3rem 0.8rem; border-radius: 6px; }
    
    /* FOOTER */
    .footer-bar {
      height: var(--footer-h); background: var(--white); border-top: 1px solid var(--border);
      display: flex; align-items: center; padding: 0 1.5rem; font-size: 0.75rem; color: var(--gray);
      margin-left: var(--sidebar-w); transition: margin-left 0.2s ease;
    }
    .footer-bar.expanded { margin-left: var(--sidebar-collapsed-w); }
    .pagination-sm .page-link { font-size: 0.75rem; padding: 0.25rem 0.6rem; }
    
    /* LOGIN */
    .login-container {
      min-height: 100vh; display: flex; align-items: center; justify-content: center;
      background: var(--bg);
    }
    .login-card {
      background: var(--white); border: 1px solid var(--border); border-radius: 8px;
      padding: 2.5rem; width: 400px;
    }
  </style>
</head>
<body>
 
<!-- ==================== LOGIN PAGE ==================== -->
<div class="login-container" id="loginPage">
  <div class="login-card">
    <div class="text-center mb-4">
      <h4 class="fw-bold">⚡ Bulban </h4>
      <p class="text-muted small">Sign in to your dashboard</p>
    </div>
    <form onsubmit="event.preventDefault(); document.getElementById('loginPage').style.display='none'; document.getElementById('appContainer').style.display='block';">
      <div class="mb-3"><label class="form-label small fw-medium">Email</label><input type="email" class="form-control" placeholder="admin@Bulban.id" value="admin@Bulban.id"></div>
      <div class="mb-3"><label class="form-label small fw-medium">Password</label><input type="password" class="form-control" placeholder="••••••••" value="password"></div>
      <div class="d-flex justify-content-between align-items-center mb-3"><div class="form-check"><input class="form-check-input" type="checkbox" checked><label class="form-check-label small">Remember me</label></div><a href="#" class="small">Forgot password?</a></div>
      <button type="submit" class="btn btn-primary w-100">Sign In</button>
    </form>
  </div>
</div>

<!-- ==================== APP CONTAINER ==================== -->
<div id="appContainer" style="display:none;">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="logo sticky-top bg-dark"> 
    <span>⚡ Bulban </span>
    <button class="collapse-btn" onclick="toggleSidebar()" title="Toggle Sidebar">
      <i class="bi bi-chevron-double-left" id="sidebarToggleIcon"></i>
    </button>
  </div>
  <nav>
    <a href="#" class="nav-link active"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
    <a href="#" class="nav-link"><i class="bi bi-cart3"></i> <span>Orders</span></a>
    <a href="#" class="nav-link"><i class="bi bi-box-seam"></i> <span>Products</span></a>
    <a href="#" class="nav-link"><i class="bi bi-grid"></i> <span>Categories</span></a>
    <a href="#" class="nav-link"><i class="bi bi-tag"></i> <span>Brands</span></a>
    <div class="section-title">Inventory</div>
    <a href="#" class="nav-link"><i class="bi bi-clipboard-data"></i> <span>Inventory</span></a>
    <a href="#" class="nav-link"><i class="bi bi-arrow-left-right"></i> <span>Stock Adjustment</span></a>
    <a href="#" class="nav-link"><i class="bi bi-building"></i> <span>Warehouse</span></a>
    <a href="#" class="nav-link"><i class="bi bi-truck"></i> <span>Suppliers</span></a>
    <div class="section-title">Sales</div>
    <a href="#" class="nav-link"><i class="bi bi-people"></i> <span>Customers</span></a>
    <a href="#" class="nav-link"><i class="bi bi-percent"></i> <span>Promotions</span></a>
    <a href="#" class="nav-link"><i class="bi bi-ticket-perforated"></i> <span>Coupons</span></a>
    <a href="#" class="nav-link"><i class="bi bi-lightning-charge"></i> <span>Flash Sale</span></a>
    <div class="section-title">Finance</div>
    <a href="#" class="nav-link"><i class="bi bi-cash-stack"></i> <span>Transactions</span></a>
    <a href="#" class="nav-link"><i class="bi bi-receipt"></i> <span>Invoices</span></a>
    <a href="#" class="nav-link"><i class="bi bi-credit-card"></i> <span>Payments</span></a>
    <a href="#" class="nav-link"><i class="bi bi-truck"></i> <span>Shipping</span></a>
    <div class="section-title">Reports</div>
    <a href="#" class="nav-link"><i class="bi bi-graph-up"></i> <span>Sales Reports</span></a>
    <a href="#" class="nav-link"><i class="bi bi-boxes"></i> <span>Inventory Reports</span></a>
    <a href="#" class="nav-link"><i class="bi bi-pie-chart"></i> <span>Finance Reports</span></a>
    <div class="section-title">Content</div>
    <a href="#" class="nav-link"><i class="bi bi-file-text"></i> <span>Articles</span></a>
    <a href="#" class="nav-link"><i class="bi bi-newspaper"></i> <span>News</span></a>
    <a href="#" class="nav-link"><i class="bi bi-images"></i> <span>Media Library</span></a>
    <div class="section-title">System</div>
    <a href="#" class="nav-link"><i class="bi bi-shield-lock"></i> <span>Users & Roles</span></a>
    <a href="#" class="nav-link"><i class="bi bi-activity"></i> <span>Activity Logs</span></a>
    <a href="#" class="nav-link"><i class="bi bi-gear"></i> <span>Settings</span></a>
    <a href="#" class="nav-link text-danger" onclick="document.getElementById('appContainer').style.display='none'; document.getElementById('loginPage').style.display='flex';"><i class="bi bi-box-arrow-right"></i> <span>Logout</span></a>
  </nav>
</aside>

<!-- MAIN -->
<div class="main-wrapper" id="mainWrapper">
  <!-- TOPBAR -->
  <div class="topbar">
    <div>
      <span class="page-title">Dashboard</span>
      <nav class="breadcrumb small text-muted"><span class="breadcrumb-item">Home</span><span class="breadcrumb-item active">Dashboard</span></nav>
    </div>
    <div class="ms-auto d-flex align-items-center gap-3">
      <input type="text" class="form-control form-control-sm" placeholder="Search..." style="width:200px;">
      <i class="bi bi-bell text-muted fs-5"></i>
      <i class="bi bi-envelope text-muted fs-5"></i>
      <span class="small text-muted">🇮🇩 ID</span>
      <div class="d-flex align-items-center gap-2"><div class="rounded-circle bg-secondary" style="width:30px;height:30px;"></div><span class="small fw-medium">Admin</span></div>
      <span class="small text-muted">Mon, 22 Jul 2025</span>
    </div>
  </div>

  <!-- CONTENT -->
  <div class="content-area">

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
      <div class="col-md-2"><div class="stat-card"><div><div class="stat-label">Sales Today</div><div class="stat-value text-primary">Rp 12.5M</div></div><i class="bi bi-graph-up fs-3 text-primary opacity-50"></i></div></div>
      <div class="col-md-2"><div class="stat-card"><div><div class="stat-label">Orders</div><div class="stat-value">156</div></div><i class="bi bi-cart3 fs-3 text-success opacity-50"></i></div></div>
      <div class="col-md-2"><div class="stat-card"><div><div class="stat-label">Pending</div><div class="stat-value text-warning">23</div></div><i class="bi bi-clock fs-3 text-warning opacity-50"></i></div></div>
      <div class="col-md-2"><div class="stat-card"><div><div class="stat-label">Revenue</div><div class="stat-value text-success">Rp 185M</div></div><i class="bi bi-cash-stack fs-3 text-success opacity-50"></i></div></div>
      <div class="col-md-2"><div class="stat-card"><div><div class="stat-label">Low Stock</div><div class="stat-value text-danger">12</div></div><i class="bi bi-exclamation-triangle fs-3 text-danger opacity-50"></i></div></div>
      <div class="col-md-2"><div class="stat-card"><div><div class="stat-label">Returns</div><div class="stat-value">5</div></div><i class="bi bi-arrow-repeat fs-3 text-secondary opacity-50"></i></div></div>
    </div>

    <!-- Sales Chart + Recent Orders -->
    <div class="row g-3 mb-4">
      <div class="col-lg-8">
        <div class="card-custom">
          <div class="card-header">Monthly Sales Overview</div>
          <div class="card-body">
            <div class="d-flex align-items-end gap-2" style="height:200px;">
              <div style="width:7%;height:60%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:80%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:45%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:70%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:90%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:55%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:75%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:85%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:65%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:50%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:95%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
              <div style="width:7%;height:40%;background:var(--primary);border-radius:4px 4px 0 0;"></div>
            </div>
            <div class="d-flex justify-content-between small text-muted mt-2"><span>Jan</span><span>Feb</span><span>Mar</span><span>Apr</span><span>Mei</span><span>Jun</span><span>Jul</span><span>Agu</span><span>Sep</span><span>Okt</span><span>Nov</span><span>Des</span></div>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card-custom"><div class="card-header">Top Selling Products</div>
          <div class="card-body p-0">
            <table class="table table-custom mb-0"><thead><tr><th>Product</th><th>Sold</th><th>Revenue</th></tr></thead><tbody>
              <tr><td>RTX 4070 Super</td><td>45</td><td>Rp 405M</td></tr>
              <tr><td>Samsung 990 Pro</td><td>120</td><td>Rp 378M</td></tr>
              <tr><td>Ryzen 7 7800X3D</td><td>65</td><td>Rp 380M</td></tr>
              <tr><td>Corsair RM850x</td><td>90</td><td>Rp 108M</td></tr>
              <tr><td>ASUS TUF Monitor</td><td>35</td><td>Rp 148M</td></tr>
            </tbody></table>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Orders + Low Stock -->
    <div class="row g-3 mb-4">
      <div class="col-lg-8">
        <div class="card-custom"><div class="card-header d-flex justify-content-between align-items-center">Recent Orders <a href="#" class="small text-primary">View All</a></div>
          <div class="card-body p-0">
            <table class="table table-custom mb-0"><thead><tr><th>#Order</th><th>Customer</th><th>Status</th><th>Payment</th><th>Total</th><th>Date</th><th></th></tr></thead><tbody>
              <tr><td>#INV-0892</td><td>Andi Pratama</td><td><span class="badge-status bg-success text-white">Completed</span></td><td>Paid</td><td>Rp 8.999K</td><td>22 Jul</td><td><button class="btn btn-sm-custom btn-outline-primary">View</button></td></tr>
              <tr><td>#INV-0891</td><td>Rina Amelia</td><td><span class="badge-status bg-warning text-dark">Pending</span></td><td>Unpaid</td><td>Rp 5.850K</td><td>22 Jul</td><td><button class="btn btn-sm-custom btn-outline-primary">View</button></td></tr>
              <tr><td>#INV-0890</td><td>Budi Hartono</td><td><span class="badge-status bg-primary text-white">Processing</span></td><td>Paid</td><td>Rp 3.150K</td><td>21 Jul</td><td><button class="btn btn-sm-custom btn-outline-primary">View</button></td></tr>
              <tr><td>#INV-0889</td><td>Sari Dewi</td><td><span class="badge-status bg-success text-white">Completed</span></td><td>Paid</td><td>Rp 4.250K</td><td>21 Jul</td><td><button class="btn btn-sm-custom btn-outline-primary">View</button></td></tr>
              <tr><td>#INV-0888</td><td>Fajar Setiawan</td><td><span class="badge-status bg-danger text-white">Cancelled</span></td><td>Refunded</td><td>Rp 1.850K</td><td>20 Jul</td><td><button class="btn btn-sm-custom btn-outline-primary">View</button></td></tr>
            </tbody></table>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card-custom"><div class="card-header d-flex justify-content-between align-items-center">Low Stock Alert <span class="badge bg-danger small">12 Items</span></div>
          <div class="card-body p-0">
            <table class="table table-custom mb-0"><thead><tr><th>Product</th><th>Stock</th><th>Min</th></tr></thead><tbody>
              <tr><td>RTX 4090 24GB</td><td class="text-danger fw-bold">2</td><td>5</td></tr>
              <tr><td>Ryzen 9 7950X</td><td class="text-danger fw-bold">1</td><td>5</td></tr>
              <tr><td>DDR5 64GB Kit</td><td class="text-warning fw-bold">4</td><td>5</td></tr>
              <tr><td>NZXT H9 Flow</td><td class="text-warning fw-bold">3</td><td>5</td></tr>
              <tr><td>Arctic Liquid III</td><td class="text-danger fw-bold">0</td><td>5</td></tr>
            </tbody></table>
          </div>
        </div>
      </div>
    </div>

    <!-- Latest Customers + Stock Value -->
    <div class="row g-3 mb-4">
      <div class="col-lg-6">
        <div class="card-custom"><div class="card-header">Latest Customers</div>
          <div class="card-body p-0">
            <table class="table table-custom mb-0"><thead><tr><th>Name</th><th>Email</th><th>Orders</th><th>Joined</th></tr></thead><tbody>
              <tr><td>Andi Pratama</td><td>andi@email.com</td><td>12</td><td>Jan 2025</td></tr>
              <tr><td>Rina Amelia</td><td>rina@email.com</td><td>8</td><td>Feb 2025</td></tr>
              <tr><td>Budi Hartono</td><td>budi@email.com</td><td>15</td><td>Mar 2025</td></tr>
              <tr><td>Sari Dewi</td><td>sari@email.com</td><td>5</td><td>Apr 2025</td></tr>
            </tbody></table>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card-custom"><div class="card-header">Stock Value by Warehouse</div>
          <div class="card-body p-0">
            <table class="table table-custom mb-0"><thead><tr><th>Warehouse</th><th>Items</th><th>Value</th></tr></thead><tbody>
              <tr><td>Main - Surabaya</td><td>1,250</td><td>Rp 2.8B</td></tr>
              <tr><td>Branch - Jakarta</td><td>850</td><td>Rp 1.5B</td></tr>
              <tr><td>Branch - Bandung</td><td>450</td><td>Rp 780M</td></tr>
            </tbody></table>
          </div>
        </div>
      </div>
    </div>

    <!-- Product Management Table -->
    <div class="card-custom mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        Product Management
        <div class="d-flex gap-2">
          <input type="text" class="form-control form-control-sm" placeholder="Search products..." style="width:250px;">
          <select class="form-select form-select-sm" style="width:150px;"><option>All Categories</option><option>CPU</option><option>GPU</option></select>
          <button class="btn btn-sm-custom btn-outline-primary">Export</button>
          <button class="btn btn-sm-custom btn-primary">+ Add Product</button>
        </div>
      </div>
      <div class="card-body p-0">
        <table class="table table-custom mb-0"><thead><tr><th><input type="checkbox"></th><th>Image</th><th>SKU</th><th>Product</th><th>Category</th><th>Brand</th><th>Price</th><th>Stock</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
          <tr><td><input type="checkbox"></td><td><div style="width:40px;height:40px;background:var(--bg);border-radius:4px;"></div></td><td>GPU-001</td><td>RTX 4070 Super</td><td>Graphics Card</td><td>NVIDIA</td><td>Rp 8.999K</td><td>25</td><td><span class="badge-status bg-success text-white">Active</span></td><td>20 Jul</td><td><button class="btn btn-sm-custom btn-outline-primary">Edit</button></td></tr>
          <tr><td><input type="checkbox"></td><td><div style="width:40px;height:40px;background:var(--bg);border-radius:4px;"></div></td><td>CPU-002</td><td>Ryzen 7 7800X3D</td><td>Processor</td><td>AMD</td><td>Rp 5.850K</td><td>18</td><td><span class="badge-status bg-success text-white">Active</span></td><td>18 Jul</td><td><button class="btn btn-sm-custom btn-outline-primary">Edit</button></td></tr>
          <tr><td><input type="checkbox"></td><td><div style="width:40px;height:40px;background:var(--bg);border-radius:4px;"></div></td><td>SSD-003</td><td>Samsung 990 Pro</td><td>Storage</td><td>Samsung</td><td>Rp 3.150K</td><td>45</td><td><span class="badge-status bg-success text-white">Active</span></td><td>15 Jul</td><td><button class="btn btn-sm-custom btn-outline-primary">Edit</button></td></tr>
        </tbody></table>
      </div>
      <div class="card-body border-top d-flex justify-content-between align-items-center">
        <span class="small text-muted">Showing 1-3 of 156 products</span>
        <nav><ul class="pagination pagination-sm mb-0"><li class="page-item active"><span class="page-link">1</span></li><li class="page-item"><a class="page-link" href="#">2</a></li><li class="page-item"><a class="page-link" href="#">3</a></li><li class="page-item"><a class="page-link" href="#">Next</a></li></ul></nav>
      </div>
    </div>

    <!-- Product Form -->
    <div class="card-custom mb-4">
      <div class="card-header">Add New Product</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label small fw-medium">Product Name</label><input type="text" class="form-control form-control-sm" placeholder="Enter product name"></div>
          <div class="col-md-3"><label class="form-label small fw-medium">SKU</label><input type="text" class="form-control form-control-sm" placeholder="Auto-generated"></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Barcode</label><input type="text" class="form-control form-control-sm" placeholder="Barcode"></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Brand</label><select class="form-select form-select-sm"><option>Select Brand</option><option>NVIDIA</option><option>AMD</option></select></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Category</label><select class="form-select form-select-sm"><option>Select Category</option><option>Graphics Card</option></select></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Price (Rp)</label><input type="number" class="form-control form-control-sm" placeholder="0"></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Stock</label><input type="number" class="form-control form-control-sm" placeholder="0"></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Min Stock</label><input type="number" class="form-control form-control-sm" placeholder="5"></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Weight (kg)</label><input type="text" class="form-control form-control-sm" placeholder="0.5"></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Warranty</label><select class="form-select form-select-sm"><option>1 Year</option><option>2 Years</option></select></div>
          <div class="col-md-3"><label class="form-label small fw-medium">Status</label><select class="form-select form-select-sm"><option>Active</option><option>Draft</option></select></div>
          <div class="col-12"><label class="form-label small fw-medium">Description</label><textarea class="form-control form-control-sm" rows="3" placeholder="Product description"></textarea></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Meta Title (SEO)</label><input type="text" class="form-control form-control-sm" placeholder="Meta title"></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Meta Description</label><input type="text" class="form-control form-control-sm" placeholder="Meta description"></div>
          <div class="col-12"><label class="form-label small fw-medium">Upload Images</label><input type="file" class="form-control form-control-sm" multiple></div>
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-sm btn-primary">Save Product</button><button class="btn btn-sm btn-outline-secondary">Cancel</button></div>
      </div>
    </div>

    <!-- Orders + Suppliers -->
    <div class="row g-3 mb-4">
      <div class="col-lg-6">
        <div class="card-custom"><div class="card-header">Suppliers</div><div class="card-body p-0">
          <table class="table table-custom mb-0"><thead><tr><th>Supplier</th><th>Contact</th><th>Balance</th><th>Status</th></tr></thead><tbody>
            <tr><td>PT Distributor Utama</td><td>0812-1111-2222</td><td>Rp 0</td><td><span class="badge-status bg-success text-white">Active</span></td></tr>
            <tr><td>CV Sumber Komputer</td><td>0813-3333-4444</td><td>Rp 25M</td><td><span class="badge-status bg-warning text-dark">Pending</span></td></tr>
          </tbody></table>
        </div></div>
      </div>
      <div class="col-lg-6">
        <div class="card-custom"><div class="card-header">Warehouse Stock</div><div class="card-body p-0">
          <table class="table table-custom mb-0"><thead><tr><th>Warehouse</th><th>Items</th><th>Last Update</th></tr></thead><tbody>
            <tr><td>Main Warehouse - Surabaya</td><td>1,250</td><td>22 Jul 2025</td></tr>
            <tr><td>Branch - Jakarta</td><td>850</td><td>21 Jul 2025</td></tr>
          </tbody></table>
        </div></div>
      </div>
    </div>

    <!-- Settings -->
    <div class="card-custom mb-4">
      <div class="card-header">Store Settings</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label small fw-medium">Store Name</label><input type="text" class="form-control form-control-sm" value="Bulban Parts"></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Company Email</label><input type="email" class="form-control form-control-sm" value="support@Bulban.id"></div>
          <div class="col-md-4"><label class="form-label small fw-medium">Phone</label><input type="text" class="form-control form-control-sm" value="0812-3456-7890"></div>
          <div class="col-md-4"><label class="form-label small fw-medium">Currency</label><select class="form-select form-select-sm"><option>IDR (Rp)</option></select></div>
          <div class="col-md-4"><label class="form-label small fw-medium">Tax (%)</label><input type="number" class="form-control form-control-sm" value="11"></div>
          <div class="col-12"><label class="form-label small fw-medium">Address</label><textarea class="form-control form-control-sm" rows="2">Jl. Teknologi No. 10, Surabaya</textarea></div>
        </div>
        <button class="btn btn-sm btn-primary mt-3">Save Settings</button>
      </div>
    </div>

  </div>
</div>

<!-- FOOTER -->
<div class="footer-bar" id="footerBar">
  <span>© 2025 Bulban Parts Admin. All rights reserved.</span>
  <span class="ms-auto">v2.1.0 • Server Time: 14:30 WIB</span>
</div>

</div>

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