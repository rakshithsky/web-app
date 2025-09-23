<?php
// sidebar.php - Complete standalone sidebar component
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2a7f62;
            --secondary-color: #3bb78f;
            --danger-color: #dc3545;
            --accent-color: #f9a825;
            --sidebar-width: 280px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            display: flex;
            min-height: 100vh;
            background-color: #f5f7fa;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color), #1a5c46);
            color: white;
            height: 100vh;
            position: fixed;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            z-index: 100;
            transition: transform 0.3s ease;
        }
        
        .sidebar-header {
            padding: 20px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h2 {
            font-size: 20px;
            font-weight: 600;
        }
        
        .sidebar-menu {
            padding: 20px 0;
            height: calc(100vh - 150px);
            overflow-y: auto;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-item a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .nav-item a:hover, .nav-item a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .nav-item a i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        
        .dropdown-btn {
            display: flex;
            align-items: center;
            width: 100%;
            padding: 12px 20px;
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.8);
            text-align: left;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .dropdown-btn:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .dropdown-btn i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        
        .dropdown-content {
            max-height: 0;
            overflow: hidden;
            background-color: rgba(0, 0, 0, 0.1);
            transition: max-height 0.3s ease-out;
        }
        
        .dropdown-content a {
            padding: 10px 20px 10px 50px;
            font-size: 14px;
            display: block;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .dropdown-content a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .dropdown-btn::after {
            content: '\f078';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            margin-left: auto;
            transition: transform 0.3s;
        }
        
        .dropdown-btn.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .dropdown-btn.active::after {
            transform: rotate(180deg);
        }
        
        .dropdown-btn.active + .dropdown-content {
            max-height: 500px;
        }
        
        .logout-btn {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 15px 20px;
            background-color: rgba(0, 0, 0, 0.2);
        }
        
        .logout-btn button {
            width: 100%;
            padding: 10px;
            background-color: var(--danger-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s;
        }
        
        .logout-btn button:hover {
            background-color: #c82333;
        }
        
        .logout-btn button i {
            margin-right: 8px;
        }
        
        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 101;
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .mobile-menu-btn:hover {
            background: #1a5c46;
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .mobile-menu-btn {
                display: block;
            }
        }
        
        /* Pharmacy Logo SVG - Exact dimensions preserved */
        .pharmacy-logo {
            width: 100px;  /* Exact width preserved */
            height: 100px; /* Exact height preserved */
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Button (visible only on small screens) -->
    <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <svg class="pharmacy-logo" viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">
                <!-- Define shadow filter -->
                <defs>
                    <filter id="white-shadow" x="-50%" y="-50%" width="200%" height="200%">
                        <feDropShadow dx="0" dy="0" stdDeviation="2" flood-color="white" flood-opacity="0.7"/>
                    </filter>
                    <filter id="yellow-glow" x="-50%" y="-50%" width="200%" height="200%">
                        <feDropShadow dx="0" dy="0" stdDeviation="2" flood-color="#f9a825" flood-opacity="0.8"/>
                    </filter>
                </defs>
                
                <!-- White cross with shadow -->
                <rect x="130" y="80" width="40" height="140" rx="5" fill="#fff" filter="url(#white-shadow)" />
                <rect x="80" y="130" width="140" height="40" rx="5" fill="#fff" filter="url(#white-shadow)" />
                       
                <!-- Heart pulse line with glow -->
                <path d="M50 170 Q100 126 120 160 Q140 200 160 140 Q180 80 200 160 Q220 240 240 150" 
                      stroke="#f9a825" stroke-width="8" fill="none" stroke-linecap="round" filter="url(#yellow-glow)" />
            </svg>
            <h2>PharmaCare</h2>
        </div>
        
        <div class="sidebar-menu">
            <!-- Dashboard Link (no dropdown) -->
            <div class="nav-item">
                <a href="home.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </div>
            
            <div class="nav-item">
                <button class="dropdown-btn">
                    <i class="fas fa-file-invoice"></i> Invoices
                </button>
                <div class="dropdown-content">
                    <a href="new_invoice.php"><i class="fas fa-plus-circle"></i> New Invoice</a>
                    <a href="manage_invoice.php"><i class="fas fa-list-ul"></i> Manage Invoice</a>
                </div>
            </div>
            
            <div class="nav-item">
                <button class="dropdown-btn">
                    <i class="fas fa-users"></i> Customers
                </button>
                <div class="dropdown-content">
                    <a href="add_customer.php"><i class="fas fa-user-plus"></i> New Customer</a>
                    <a href="manage_customer.php"><i class="fas fa-user-cog"></i> Manage Customer</a>
                </div>
            </div>
            
            <div class="nav-item">
                <button class="dropdown-btn">
                    <i class="fas fa-pills"></i> Medicine
                </button>
                <div class="dropdown-content">
                    <a href="add_medicine.php"><i class="fas fa-plus"></i> New Medicine</a>
                    <a href="manage_medicine.php"><i class="fas fa-edit"></i> Manage Medicine</a>
                    <a href="add_medicinestock.php"><i class="fas fa-cubes"></i> Add Stock</a>
                    <a href="manage_stock.php"><i class="fas fa-boxes"></i> Manage Stocks</a>
                </div>
            </div>
            
            <div class="nav-item">
                <button class="dropdown-btn">
                    <i class="fas fa-truck"></i> Suppliers
                </button>
                <div class="dropdown-content">
                    <a href="add_supplier.php"><i class="fas fa-plus"></i> Add Supplier</a>
                    <a href="manage_supplier.php"><i class="fas fa-cog"></i> Manage Supplier</a>
                </div>
            </div>
            
            <div class="nav-item">
                <button class="dropdown-btn">
                    <i class="fas fa-shopping-cart"></i> Purchase
                </button>
                <div class="dropdown-content">
                    <a href="add_purchase.php"><i class="fas fa-plus"></i> Add Purchase</a>
                    <a href="manage_purchase.php"><i class="fas fa-list"></i> Manage Purchase</a>
                </div>
            </div>
            
            <div class="nav-item">
                <button class="dropdown-btn">
                    <i class="fas fa-chart-bar"></i> Reports
                </button>
                <div class="dropdown-content">
                    <a href="sales_report.php"><i class="fas fa-chart-line"></i> Sales Report</a>
                    <a href="purchase_report.php"><i class="fas fa-chart-pie"></i> Purchase Report</a>
                </div>
            </div>
        </div>
        
        <div class="logout-btn">
            <form action="logout.php" method="POST">
                <button type="submit"><i class="fas fa-sign-out-alt"></i> Logout</button>
            </form>
        </div>
    </div>

    <script>
        // Toggle dropdown menus with auto-close others
        document.querySelectorAll('.dropdown-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Close all other dropdowns
                document.querySelectorAll('.dropdown-btn').forEach(otherBtn => {
                    if (otherBtn !== this) {
                        otherBtn.classList.remove('active');
                        otherBtn.nextElementSibling.style.maxHeight = '0';
                    }
                });
                
                // Toggle current dropdown
                this.classList.toggle('active');
                const content = this.nextElementSibling;
                content.style.maxHeight = this.classList.contains('active') ? content.scrollHeight + 'px' : '0';
            });
        });

        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        
        function checkScreenSize() {
            if (window.innerWidth <= 768) {
                mobileMenuBtn.style.display = 'block';
                if (!sidebar.classList.contains('active')) {
                    sidebar.style.transform = 'translateX(-100%)';
                }
            } else {
                mobileMenuBtn.style.display = 'none';
                sidebar.style.transform = 'translateX(0)';
            }
        }
        
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebar.style.transform = sidebar.classList.contains('active') ? 'translateX(0)' : 'translateX(-100%)';
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768 && 
                !sidebar.contains(e.target) && 
                e.target !== mobileMenuBtn) {
                sidebar.classList.remove('active');
                sidebar.style.transform = 'translateX(-100%)';
            }
        });
        
        window.addEventListener('resize', checkScreenSize);
        checkScreenSize(); // Initial check
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.dropdown-btn') && !e.target.closest('.dropdown-content')) {
                document.querySelectorAll('.dropdown-btn').forEach(btn => {
                    btn.classList.remove('active');
                    btn.nextElementSibling.style.maxHeight = '0';
                });
            }
        });
    </script>
</body>
</html>