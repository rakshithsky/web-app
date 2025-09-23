<?php
include('db_connection.php');

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    mysqli_query($conn, "DELETE FROM invoices WHERE INVOICE_ID = '$delete_id'");
    header("Location: manage_invoice.php");
    exit();
}

// Search functionality
$search = '';
$where = '';
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where = "WHERE (i.INVOICE_ID LIKE '%$search%' OR c.NAME LIKE '%$search%' OR i.INVOICE_DATE LIKE '%$search%')";
}

// Fetch invoices with customer names
$query = "SELECT i.*, c.NAME AS CUSTOMER_NAME 
          FROM invoices i 
          LEFT JOIN customer c ON i.CUSTOMER_ID = c.ID 
          $where 
          ORDER BY i.INVOICE_DATE DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Invoices - Pharmacy Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #2a7f62;
            --secondary-color: #3bb78f;
            --accent-color: #f9a825;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --success-color: #28a745;
            --sidebar-width: 280px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: #333;
            display: flex;
            min-height: 100vh;
        }
        
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
            background-color: #f5f7fa;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .header h1 {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 28px;
            display: flex;
            align-items: center;
        }
        
        .header h1 i {
            margin-right: 15px;
            color: var(--accent-color);
        }
        
        /* Search Bar */
        .search-bar {
            display: flex;
            margin-bottom: 20px;
        }
        
        .search-bar input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px 0 0 6px;
            font-family: 'Poppins', sans-serif;
        }
        
        .search-bar button {
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 0 6px 6px 0;
            cursor: pointer;
        }
        
        /* Invoice Table */
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .invoice-table th {
            background-color: var(--primary-color);
            color: white;
            padding: 12px 15px;
            text-align: left;
            font-weight: 500;
        }
        
        .invoice-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        .invoice-table tr:hover {
            background-color: #f5f5f5;
        }
        
        /* Action Buttons */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            margin: 0 3px;
            transition: all 0.2s;
        }
        
        .print-btn {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .delete-btn {
            background-color: var(--danger-color);
            color: white;
        }
        
        .action-btn:hover {
            transform: scale(1.1);
        }
        
        /* Print Styles */
        @media print {
            body * {
                visibility: hidden;
            }
            .print-section, .print-section * {
                visibility: visible;
            }
            .print-section {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 20px;
            }
            .no-print {
                display: none !important;
            }
            .print-logo {
                text-align: center;
                margin-bottom: 20px;
            }
            .print-logo svg {
                width: 80px;
                height: 80px;
            }
            .print-title {
                text-align: center;
                color: #2a7f62;
                margin-bottom: 10px;
            }
            .print-date {
                text-align: right;
                margin-bottom: 20px;
                font-size: 14px;
                color: #666;
            }
            .invoice-table {
                width: 100%;
                border-collapse: collapse;
            }
            .invoice-table th {
                background-color: #2a7f62 !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .invoice-table td, .invoice-table th {
                padding: 8px;
                border: 1px solid #ddd;
            }
        }
        
        .btn-back {
            padding: 8px 16px;
            background-color: #236a52;
            border: 1px solid #ccc;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            color: #e0e0e0;
            font-size: 14px;
            margin-top: 20px;
            display: inline-block;
        }
        
        .btn-back:hover {
            background-color: #1a5c46;
        }
    </style>
</head>
<body>
<?php include('sidebar.php'); ?>

<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-file-invoice"></i> Manage Invoices</h1>
        <button class="action-btn print-btn no-print" onclick="printAllInvoices()">
            <i class="fas fa-print"></i>
        </button>
    </div>
    
    <!-- Search Bar -->
    <div class="search-bar no-print">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Search by ID, Customer Name or Date" value="<?= htmlspecialchars($search) ?>">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
            <?php if ($search): ?>
                <a href="manage_invoice.php" style="margin-left: 10px; color: var(--danger-color); text-decoration: none;">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
    
    <!-- Invoices Table -->
    <div class="print-section">
        <table class="invoice-table">
            <thead>
                <tr>
                    <th>Invoice ID</th>
                    <th>Customer Name</th>
                    <th>Date</th>
                    <th>Total Amount</th>
                    <th>Discount</th>
                    <th>Net Total</th>
                    <th>Payment Type</th>
                    <th class="no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($invoice = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $invoice['INVOICE_ID'] ?></td>
                        <td><?= htmlspecialchars($invoice['CUSTOMER_NAME']) ?></td>
                        <td><?= date('d M Y', strtotime($invoice['INVOICE_DATE'])) ?></td>
                        <td>₹<?= number_format($invoice['TOTAL_AMOUNT'], 2) ?></td>
                        <td>₹<?= number_format($invoice['TOTAL_DISCOUNT'], 2) ?></td>
                        <td>₹<?= number_format($invoice['NET_TOTAL'], 2) ?></td>
                        <td><?= ucfirst($invoice['PAYMENT_TYPE']) ?></td>
                        <td class="no-print">
                            <button class="action-btn print-btn" onclick="printSingleInvoice('<?= $invoice['INVOICE_ID'] ?>')">
                                <i class="fas fa-print"></i>
                            </button>
                            <button class="action-btn delete-btn" onclick="confirmDelete('<?= $invoice['INVOICE_ID'] ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <a href="home.php" class="btn-back no-print">Go Back</a>
</div>

<script>
// Print all invoices
function printAllInvoices() {
    const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>All Invoices - PharmaCare</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .print-logo { text-align: center; margin-bottom: 20px; }
                .print-logo svg { width: 80px; height: 80px; }
                .print-title { text-align: center; color: #2a7f62; margin-bottom: 10px; }
                .print-date { text-align: right; margin-bottom: 20px; font-size: 14px; color: #666; }
                .invoice-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                .invoice-table th { background-color: #2a7f62; color: white; padding: 8px; text-align: left; }
                .invoice-table td { padding: 8px; border: 1px solid #ddd; }
                @page { size: auto; margin: 10mm; }
            </style>
        </head>
        <body>
            <div class="print-logo">
                <svg viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="150" cy="150" r="140" fill="#2a7f62" />
                    <rect x="130" y="80" width="40" height="140" rx="5" fill="#fff" />
                    <rect x="80" y="130" width="140" height="40" rx="5" fill="#fff" />
                    <path d="M50 170 Q100 126 120 160 Q140 200 160 140 Q180 80 200 160 Q220 240 240 150" 
                          stroke="#f9a825" stroke-width="8" fill="none" stroke-linecap="round" />
                </svg>
            </div>
            <h2 class="print-title">PharmaCare - All Invoices</h2>
            <div class="print-date">Printed on: ${new Date().toLocaleDateString()}</div>
            
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Invoice ID</th>
                        <th>Customer Name</th>
                        <th>Date</th>
                        <th>Total Amount</th>
                        <th>Discount</th>
                        <th>Net Total</th>
                        <th>Payment Type</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($result, 0); // Reset result pointer
                    while ($invoice = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= $invoice['INVOICE_ID'] ?></td>
                            <td><?= htmlspecialchars($invoice['CUSTOMER_NAME']) ?></td>
                            <td><?= date('d M Y', strtotime($invoice['INVOICE_DATE'])) ?></td>
                            <td>₹<?= number_format($invoice['TOTAL_AMOUNT'], 2) ?></td>
                            <td>₹<?= number_format($invoice['TOTAL_DISCOUNT'], 2) ?></td>
                            <td>₹<?= number_format($invoice['NET_TOTAL'], 2) ?></td>
                            <td><?= ucfirst($invoice['PAYMENT_TYPE']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    
    // Wait for content to load before printing
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

// Print single invoice
function printSingleInvoice(invoiceId) {
    // Find the invoice row
    const rows = document.querySelectorAll('.invoice-table tbody tr');
    let invoiceData = null;
    
    rows.forEach(row => {
        if (row.cells[0].textContent === invoiceId) {
            invoiceData = {
                id: row.cells[0].textContent,
                customer: row.cells[1].textContent,
                date: row.cells[2].textContent,
                amount: row.cells[3].textContent,
                discount: row.cells[4].textContent,
                netTotal: row.cells[5].textContent,
                paymentType: row.cells[6].textContent
            };
        }
    });
    
    if (!invoiceData) return;
    
    const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invoice #${invoiceId} - PharmaCare</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .print-logo { text-align: center; margin-bottom: 20px; }
                .print-logo svg { width: 80px; height: 80px; }
                .print-title { text-align: center; color: #2a7f62; margin-bottom: 10px; }
                .print-date { text-align: right; margin-bottom: 20px; font-size: 14px; color: #666; }
                .invoice-details { width: 100%; border-collapse: collapse; margin-top: 30px; }
                .invoice-details th { background-color: #2a7f62; color: white; padding: 8px; text-align: left; }
                .invoice-details td { padding: 8px; border: 1px solid #ddd; }
                .detail-label { font-weight: bold; width: 30%; }
                @page { size: auto; margin: 10mm; }
            </style>
        </head>
        <body>
            <div class="print-logo">
                <svg viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="150" cy="150" r="140" fill="#2a7f62" />
                    <rect x="130" y="80" width="40" height="140" rx="5" fill="#fff" />
                    <rect x="80" y="130" width="140" height="40" rx="5" fill="#fff" />
                    <path d="M50 170 Q100 126 120 160 Q140 200 160 140 Q180 80 200 160 Q220 240 240 150" 
                          stroke="#f9a825" stroke-width="8" fill="none" stroke-linecap="round" />
                </svg>
            </div>
            <h2 class="print-title">PharmaCare - Invoice #${invoiceId}</h2>
            <div class="print-date">Printed on: ${new Date().toLocaleDateString()}</div>
            
            <table class="invoice-details">
                <tr>
                    <th colspan="2" style="text-align: center;">Invoice Details</th>
                </tr>
                <tr>
                    <td class="detail-label">Invoice ID:</td>
                    <td>${invoiceData.id}</td>
                </tr>
                <tr>
                    <td class="detail-label">Customer Name:</td>
                    <td>${invoiceData.customer}</td>
                </tr>
                <tr>
                    <td class="detail-label">Date:</td>
                    <td>${invoiceData.date}</td>
                </tr>
                <tr>
                    <td class="detail-label">Total Amount:</td>
                    <td>${invoiceData.amount}</td>
                </tr>
                <tr>
                    <td class="detail-label">Discount:</td>
                    <td>${invoiceData.discount}</td>
                </tr>
                <tr>
                    <td class="detail-label">Net Total:</td>
                    <td>${invoiceData.netTotal}</td>
                </tr>
                <tr>
                    <td class="detail-label">Payment Type:</td>
                    <td>${invoiceData.paymentType}</td>
                </tr>
            </table>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    
    // Wait for content to load before printing
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

// Confirm delete function
function confirmDelete(invoiceId) {
    if (confirm('Are you sure you want to delete this invoice?')) {
        window.location.href = `manage_invoice.php?delete_id=${invoiceId}`;
    }
}
</script>

</body>
</html>