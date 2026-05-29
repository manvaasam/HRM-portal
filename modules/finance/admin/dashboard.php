<?php
// modules/finance/admin/dashboard.php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';

if (!isAdminLoggedIn()) {
    redirect('admin/login.php');
}
?>
<?php include_once '../../../includes/header.php'; ?>
<link rel="stylesheet" href="<?= url('modules/finance/assets/css/finance.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
    <h1 style="margin: 0;"><i class="fas fa-wallet" style="color: var(--primary-green); margin-right: 8px;"></i>Finance Dashboard</h1>
    <div style="display: flex; gap: 15px; align-items: center;">
        <button class="btn btn-outline" onclick="openModal('reportModal')" style="padding: 8px 18px; font-size: 0.9rem;">
            <i class="fas fa-file-pdf"></i> Generate Reports
        </button>
        <div style="color: #666; font-size: 0.9rem;">
            <i class="far fa-calendar-alt"></i> Today: <?= date('d M, Y') ?>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="finance-stats">
    <div class="stat-card income-card">
        <div class="stat-icon"><i class="fas fa-arrow-down"></i></div>
        <div class="stat-info">
            <h4>Total Income</h4>
            <p id="totalIncome">₹0</p>
        </div>
    </div>
    <div class="stat-card expense-card">
        <div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
        <div class="stat-info">
            <h4>Total Expense</h4>
            <p id="totalExpense">₹0</p>
        </div>
    </div>
    <div class="stat-card profit-card">
        <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
        <div class="stat-info">
            <h4>Net Profit</h4>
            <p id="netProfit">₹0</p>
        </div>
    </div>
</div>

<div class="finance-grid">
    <!-- Left: Chart -->
    <div class="finance-chart-container">
        <div class="chart-header">
            <h3 style="margin:0; font-size:1.1rem;"><i class="fas fa-chart-area" style="color:#666; margin-right:8px;"></i>Finance Overview</h3>
            <div class="chart-filters">
                <button class="filter-btn" data-filter="today">Today</button>
                <button class="filter-btn active" data-filter="7days">7D</button>
                <button class="filter-btn" data-filter="30days">30D</button>
                <button class="filter-btn" data-filter="year">1Y</button>
            </div>
        </div>
        <div style="height: 350px; position: relative; margin-bottom: 50px;">
            <canvas id="financeChart"></canvas>
        </div>

        <!-- Grouped Report Table -->
        <div id="groupedReportContainer" style="margin-bottom: 40px;">
            <h4 style="color:#64748b; font-size:0.9rem; margin-bottom:15px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">
                <i class="fas fa-file-invoice-dollar" style="margin-right:8px;"></i> Period Summary Report
            </h4>
            <div class="table-responsive">
                <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                    <thead>
                        <tr style="text-align: left; background: #f8fafc;">
                            <th style="padding: 12px 15px; color: #475569; border-bottom: 2px solid #e2e8f0;">Period</th>
                            <th style="padding: 12px 15px; color: #1e8731; border-bottom: 2px solid #e2e8f0;">Income</th>
                            <th style="padding: 12px 15px; color: #ef4444; border-bottom: 2px solid #e2e8f0;">Expense</th>
                            <th style="padding: 12px 15px; color: #1e293b; border-bottom: 2px solid #e2e8f0;">Net Profit</th>
                        </tr>
                    </thead>
                    <tbody id="groupedReportBody">
                        <!-- Grouped data will be loaded via JS -->
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Expense Breakdown Section -->
        <div style="border-top: 1px solid #f1f5f9; padding-top: 25px;">
            <h3 class="form-title" style="margin-bottom: 20px;"><i class="fas fa-chart-pie" style="color:#666;"></i>Expense Breakdown</h3>
            <div style="height: 250px; position: relative;">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Right: Add Transaction Form -->
    <div class="transaction-form-card">
        <h3 class="form-title"><i class="fas fa-plus-circle" style="color:var(--primary-green);"></i>New Transaction</h3>
        <form id="addTransactionForm">
            <div class="form-group">
                <label>Transaction Type</label>
                <select name="type" id="transType" class="form-input" required>
                    <option value="">Select Type</option>
                    <option value="income">Income</option>
                    <option value="expense">Expense</option>
                </select>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category" id="transCategory" class="form-input" required>
                    <option value="">Select Category</option>
                </select>
            </div>
            <div class="form-group">
                <label>Amount (₹)</label>
                <input type="number" name="amount" step="0.01" class="form-input" placeholder="0.00" required>
            </div>
            <div class="form-group">
                <label>Transaction Date</label>
                <input type="date" name="transaction_date" class="form-input" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Description (Optional)</label>
                <textarea name="description" class="form-input" rows="2" placeholder="Note..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                <i class="fas fa-save"></i> Save Transaction
            </button>
        </form>
    </div>
</div>

<!-- Recent Transactions Table -->
<div class="transaction-history-card" style="margin-top: 30px; background: #fff; padding: 25px; border-radius: 12px; box-shadow: var(--card-shadow); border: 1px solid rgba(0,0,0,0.02);">
    <div class="chart-header" style="margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
        <h3 class="form-title" style="margin:0;"><i class="fas fa-history" style="color:#666;"></i>Recent Transactions</h3>
        
        <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
            <!-- Date Filter -->
            <div style="display: flex; gap: 8px; align-items: center; background: #f8fafc; padding: 5px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <input type="date" id="tableStartDate" style="border:none; background:none; font-size:0.8rem; outline:none; color:#475569;">
                <span style="color:#94a3b8; font-size:0.8rem;">to</span>
                <input type="date" id="tableEndDate" style="border:none; background:none; font-size:0.8rem; outline:none; color:#475569;">
            </div>

            <!-- Type Filters -->
            <div class="chart-filters" id="tableTypeFilters">
                <button class="filter-btn active" data-type="all">All</button>
                <button class="filter-btn" data-type="income">Income</button>
                <button class="filter-btn" data-type="expense">Expense</button>
            </div>
            
            <!-- Search Box -->
            <div style="position: relative;">
                <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.8rem;"></i>
                <input type="text" id="tableSearch" placeholder="Search..." style="padding: 8px 12px 8px 35px; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.85rem; width: 160px; outline: none; transition: border 0.3s;">
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; border-bottom: 2px solid #f1f5f9;">
                    <th style="padding: 12px 8px; font-size: 0.85rem; color: #64748b;">Date</th>
                    <th style="padding: 12px 8px; font-size: 0.85rem; color: #64748b;">Type</th>
                    <th style="padding: 12px 8px; font-size: 0.85rem; color: #64748b;">Category</th>
                    <th style="padding: 12px 8px; font-size: 0.85rem; color: #64748b;">Amount</th>
                    <th style="padding: 12px 8px; font-size: 0.85rem; color: #64748b;">Description</th>
                </tr>
            </thead>
            <tbody id="transactionTableBody">
                <!-- Rows will be loaded via JS -->
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="tablePagination" style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 20px;">
        <div style="font-size: 0.85rem; color: #64748b;" id="paginationInfo">Showing 0 of 0 items</div>
        <div style="display: flex; gap: 5px;" id="paginationLinks">
            <!-- Page numbers will be loaded via JS -->
        </div>
    </div>
</div>

<!-- Report Generation Modal -->
<div class="modal-overlay" id="reportModal">
    <div class="modal" style="max-width: 450px;">
        <div class="modal-header">
            <h3>Generate Financial Report</h3>
            <button class="modal-close" onclick="closeModal('reportModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="reportForm">
                <div class="form-group">
                    <label>Report Type</label>
                    <select name="report_type" id="report_type" class="form-input">
                        <option value="all">Comprehensive (Income & Expense)</option>
                        <option value="income">Income Only</option>
                        <option value="expense">Expense Only</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Period</label>
                    <select name="period" id="report_period" class="form-input">
                        <option value="today">Today</option>
                        <option value="week">This Week</option>
                        <option value="month">This Month</option>
                        <option value="6months">Last 6 Months</option>
                        <option value="year">This Year</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                <div id="customRangeInputs" style="display: none; gap: 10px; margin-bottom: 20px;">
                    <div style="flex: 1;">
                        <label style="font-size: 0.8rem; font-weight: 600;">Start Date</label>
                        <input type="date" name="start_date" id="report_start" class="form-input">
                    </div>
                    <div style="flex: 1;">
                        <label style="font-size: 0.8rem; font-weight: 600;">End Date</label>
                        <input type="date" name="end_date" id="report_end" class="form-input">
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('reportModal')">Cancel</button>
            <button class="btn btn-primary" onclick="downloadReport()">
                <i class="fas fa-file-download"></i> View & Print Report
            </button>
        </div>
    </div>
</div>

<script>
    $('#report_period').on('change', function() {
        if ($(this).val() === 'custom') {
            $('#customRangeInputs').css('display', 'flex');
        } else {
            $('#customRangeInputs').hide();
        }
    });

    function downloadReport() {
        const type = $('#report_type').val();
        const period = $('#report_period').val();
        const start = $('#report_start').val();
        const end = $('#report_end').val();
        
        let url = `<?= url('modules/finance/admin/generate_report.php') ?>?type=${type}&period=${period}`;
        if (period === 'custom') {
            if (!start || !end) {
                alert('Please select both start and end dates.');
                return;
            }
            url += `&start=${start}&end=${end}`;
        }
        
        window.open(url, '_blank');
        closeModal('reportModal');
</script>
<script>
    function viewTransactionDescription(desc) {
        $('#descriptionModalBody').text(desc || 'No description available.');
        openModal('descriptionModal');
    }
</script>

<!-- Description Modal -->
<div class="modal-overlay" id="descriptionModal">
    <div class="modal" style="max-width: 400px;">
        <div class="modal-header">
            <h3>Transaction Description</h3>
            <button class="modal-close" onclick="closeModal('descriptionModal')">&times;</button>
        </div>
        <div class="modal-body" id="descriptionModalBody" style="padding: 20px; font-size: 0.95rem; line-height: 1.6; color: #475569; font-style: italic; white-space: pre-wrap; word-break: break-word;">
            <!-- Content loaded via JS -->
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeModal('descriptionModal')" style="width: 100%;">Close</button>
        </div>
    </div>
</div>

<script src="<?= url('modules/finance/assets/js/finance.js') ?>"></script>
<?php include_once '../../../includes/footer.php'; ?>
