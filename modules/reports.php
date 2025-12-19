<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/utils.php';
require_once __DIR__ . '/../controllers/reportController.php';

requireLogin();

$user_id = getCurrentUserId();
$report_controller = new ReportController();

// Handle export
if ($_GET['export'] ?? null) {
    $export_type = $_GET['export'];
    $year = $_GET['year'] ?? date('Y');
    $month = $_GET['month'] ?? date('m');
    
    if ($export_type === 'pdf') {
        // For PDF export, we'll generate a downloadable file
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="budget_report_' . date('Y-m-d') . '.pdf"');
        
        // Get report data
        $report = $report_controller->getMonthlyReport($user_id, $year, $month);
        $breakdown = $report_controller->getMonthlyBreakdown($user_id, $year, $month);
        
        // Create simple PDF content (you can use a library like TCPDF for better formatting)
        $pdf_content = "Budget Report - " . $report['period'] . "\n";
        $pdf_content .= "Total Income: $" . number_format($report['total_income'], 2) . "\n";
        $pdf_content .= "Total Expenses: $" . number_format($report['total_expense'], 2) . "\n";
        $pdf_content .= "Net Savings: $" . number_format($report['net_savings'], 2) . "\n";
        
        // For now, send as text that can be opened in any text editor
        echo $pdf_content;
        exit();
    } elseif ($export_type === 'csv') {
        // CSV export
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="budget_report_' . date('Y-m-d') . '.csv"');
        
        $year = $_GET['year'] ?? date('Y');
        $month = $_GET['month'] ?? date('m');
        
        $start_date = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
        $end_date = date('Y-m-t', strtotime($start_date));
        
        $transactions = $report_controller->getTransactionDetails($user_id, $start_date, $end_date);
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Date', 'Description', 'Category', 'Amount', 'Type']);
        
        foreach ($transactions as $trans) {
            fputcsv($output, [
                $trans['date'],
                $trans['description'],
                $trans['category'],
                $trans['amount'],
                $trans['type']
            ]);
        }
        fclose($output);
        exit();
    }
}

$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');
$view_type = $_GET['view'] ?? 'monthly';

// Get report data
if ($view_type === 'yearly') {
    $report = $report_controller->getYearlyReport($user_id, $year);
} else {
    $report = $report_controller->getMonthlyReport($user_id, $year, $month);
}

$breakdown = $report_controller->getMonthlyBreakdown($user_id, $year, $month);
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="content-area">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="page-header mb-4">
                <h1 class="page-title">
                    <i class="fas fa-chart-bar"></i> Reports
                </h1>
                <p class="text-muted">Analyze your financial data</p>
            </div>

            <!-- Report Controls -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-2">
                                    <label for="view_type" class="form-label">View Type</label>
                                    <select class="form-select" id="view_type" onchange="changeView()">
                                        <option value="monthly" <?php echo $view_type === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                        <option value="yearly" <?php echo $view_type === 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                                    </select>
                                </div>

                                <div class="col-md-2" id="month_control">
                                    <label for="month" class="form-label">Month</label>
                                    <select class="form-select" id="month" onchange="updateReport()">
                                        <?php for ($m = 1; $m <= 12; $m++): ?>
                                            <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label for="year" class="form-label">Year</label>
                                    <select class="form-select" id="year" onchange="updateReport()">
                                        <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                            <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                                <?php echo $y; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Export</label>
                                    <div class="btn-group w-100" role="group">
                                        <a href="/Personal-budget-dashboard/modules/reports.php?export=csv&year=<?php echo $year; ?>&month=<?php echo $month; ?>&view=<?php echo $view_type; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-file-csv"></i> CSV
                                        </a>
                                        <a href="/Personal-budget-dashboard/modules/reports.php?export=pdf&year=<?php echo $year; ?>&month=<?php echo $month; ?>&view=<?php echo $view_type; ?>" class="btn btn-outline-danger">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="summary-card income-card">
                        <div class="card-icon">
                            <i class="fas fa-arrow-up"></i>
                        </div>
                        <div class="card-content">
                            <h6 class="card-title">Total Income</h6>
                            <h3 class="card-value"><?php echo formatCurrency($report['total_income']); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="summary-card expense-card">
                        <div class="card-icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                        <div class="card-content">
                            <h6 class="card-title">Total Expenses</h6>
                            <h3 class="card-value"><?php echo formatCurrency($report['total_expense']); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="summary-card savings-card">
                        <div class="card-icon">
                            <i class="fas fa-piggy-bank"></i>
                        </div>
                        <div class="card-content">
                            <h6 class="card-title">Net Savings</h6>
                            <h3 class="card-value"><?php echo formatCurrency($report['net_savings']); ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category Breakdown -->
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list"></i> Income by Category</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th class="text-end">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($breakdown['income'])): ?>
                                            <tr>
                                                <td colspan="2" class="text-center text-muted">No income data</td>
                                            </tr>
                                        <?php else:
                                            foreach ($breakdown['income'] as $item):
                                        ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['name'] ?? 'Other'); ?></td>
                                                <td class="text-end"><strong><?php echo formatCurrency($item['amount']); ?></strong></td>
                                            </tr>
                                        <?php
                                            endforeach;
                                        endif;
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list"></i> Expenses by Category</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th class="text-end">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($breakdown['expenses'])): ?>
                                            <tr>
                                                <td colspan="2" class="text-center text-muted">No expense data</td>
                                            </tr>
                                        <?php else:
                                            foreach ($breakdown['expenses'] as $item):
                                        ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['name'] ?? 'Other'); ?></td>
                                                <td class="text-end"><strong><?php echo formatCurrency($item['amount']); ?></strong></td>
                                            </tr>
                                        <?php
                                            endforeach;
                                        endif;
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function changeView() {
    const view = document.getElementById('view_type').value;
    const month_control = document.getElementById('month_control');
    
    if (view === 'yearly') {
        month_control.style.display = 'none';
    } else {
        month_control.style.display = 'block';
    }
}

function updateReport() {
    const year = document.getElementById('year').value;
    const month = document.getElementById('month').value;
    const view = document.getElementById('view_type').value;
    
    window.location.href = `/Personal-budget-dashboard/modules/reports.php?year=${year}&month=${month}&view=${view}`;
}

// Initial setup - show/hide month control based on view type
changeView();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
