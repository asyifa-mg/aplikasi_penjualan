<?php
// Tentukan base path otomatis
$basePath = (basename(dirname($_SERVER['PHP_SELF'])) == 'pages') ? '../' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Aplikasi Penjualan Enterprise</title>

  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

  <style>
    /* CSS Variables modern palette */
    :root {
      --primary: #4A8BDF;
      --primary-hover: #3a70b8;
      --accent: #A0006D;
      --accent-hover: #80005a;
      --dark-sidebar: #1a1a2e;
      --dark-sidebar-hover: #2a2a45;
      --bg-color: #EFFAFD;
      --card-bg: #ffffff;
      --text-main: #1f2937;
      --text-muted: #6b7280;
      --shadow-sm: 0 1px 3px rgba(74,139,223,0.08);
      --shadow-md: 0 4px 6px -1px rgba(74,139,223,0.1), 0 2px 4px -1px rgba(74,139,223,0.06);
      --shadow-hover: 0 10px 15px -3px rgba(160,0,109,0.1), 0 4px 6px -2px rgba(160,0,109,0.05);
      --radius-card: 16px;
      --radius-btn: 8px;
    }

    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background-color: var(--bg-color);
      color: var(--text-main);
      overflow-x: hidden;
      margin: 0;
      line-height: 1.6;
    }

    /* ==== LAYOUT UTAMA ==== */
    .app-container {
      display: flex;
      min-height: 100vh;
      width: 100%;
    }

    .sidebar {
      width: 250px;
      background: var(--dark-sidebar);
      color: #fff;
      display: flex;
      flex-direction: column;
      position: fixed;
      top: 0;
      left: 0;
      bottom: 0;
      z-index: 1040;
      box-shadow: 4px 0 15px rgba(0,0,0,0.05);
      transition: all 0.3s ease;
    }

    .content {
      flex: 1;
      padding: 30px;
      margin-left: 250px;
      width: calc(100% - 250px);
      min-height: 100vh;
      background-color: var(--bg-color);
      transition: all 0.3s ease;
    }

    /* ==== KOMPONEN GLOBAL ==== */
    h1, h2, h3, h4, h5, h6 {
      font-weight: 700;
      color: #1a1a2e;
      letter-spacing: -0.02em;
    }
    h2 {
      font-weight: 800;
      color: #1a1a2e;
      letter-spacing: -0.5px;
    }

    .card {
      border: none;
      border-radius: var(--radius-card);
      box-shadow: var(--shadow-md);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      background: var(--card-bg);
      margin-bottom: 24px;
    }

    .card:hover {
      box-shadow: var(--shadow-hover);
    }
    
    .card-header {
      background-color: transparent;
      border-bottom: 1px solid #f3f4f6;
      padding: 1.2rem 1.5rem;
      font-weight: 700;
      color: #374151;
      font-size: 1.1rem;
    }

    .btn {
      border-radius: var(--radius-btn);
      font-weight: 600;
      padding: 0.5rem 1.2rem;
      transition: all 0.2s ease;
      margin: 4px; /* Added margin to prevent buttons from cramming together */
    }

    .btn-primary { background-color: var(--primary); border-color: var(--primary); }
    .btn-primary:hover { background-color: var(--primary-hover); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(74, 139, 223, 0.3); }

    .btn-accent { background-color: var(--accent); border-color: var(--accent); color: #fff; }
    .btn-accent:hover { background-color: var(--accent-hover); color: #fff; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(160, 0, 109, 0.3); }

    .table { margin-bottom: 0; border-collapse: separate; border-spacing: 0; }
    .table th {
      font-weight: 600;
      text-transform: uppercase;
      font-size: 0.8rem;
      letter-spacing: 0.05em;
      color: var(--text-muted);
      border-top: none;
      border-bottom: 2px solid #e5e7eb;
      padding: 1rem;
      background-color: #f9fafb;
    }
    .table td {
      padding: 1rem;
      vertical-align: middle;
      border-bottom: 1px solid #f3f4f6;
    }
    
    .form-control, .form-select {
      border-radius: 8px;
      padding: 0.6rem 1rem;
      border: 1px solid #d1d5db;
      background-color: #f9fafb;
      transition: all 0.2s;
    }
    .form-control:focus, .form-select:focus {
      background-color: #fff;
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(74, 139, 223, 0.15);
    }

    /* Icon Utility */
    .icon-box {
      width: 40px;
      height: 40px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 12px;
      margin-right: 12px;
      font-size: 1.2rem;
    }
    .icon-box-primary { background: rgba(74,139,223,0.1); color: var(--primary); }
    .icon-box-accent { background: rgba(160,0,109,0.1); color: var(--accent); }

    /* Custom Badge */
    .badge-soft-primary { background: rgba(74,139,223,0.1); color: var(--primary); border: 1px solid rgba(74,139,223,0.2); }
    .badge-soft-accent { background: rgba(160,0,109,0.1); color: var(--accent); border: 1px solid rgba(160,0,109,0.2); }
    .badge-soft-success { background: rgba(25,135,84,0.1); color: #198754; border: 1px solid rgba(25,135,84,0.2); }
    .badge-soft-danger { background: rgba(220,53,69,0.1); color: #dc3545; border: 1px solid rgba(220,53,69,0.2); }

    /* ==== RESPONSIVE (MOBILE) ==== */
    @media (max-width: 768px) {
      .sidebar {
        transform: translateX(-100%);
      }
      .content {
        margin-left: 0;
        width: 100%;
        padding: 5px; /* Reduced paddings for tighter mobile display */
        padding-top: 80px; /* Offset mobile topnav */
      }
      .card-header {
        padding: 1rem;
        font-size: 1rem;
      }
      .table td, .table th {
        padding: 0.75rem;
      }
    }
  </style>

  <!-- jQuery & JS Global dipindah ke atas agar script per-halaman jalan lancar -->
  <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <!-- DataTables -->
  <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
</head>
<body>