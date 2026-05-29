/* modules/finance/assets/js/finance.js */
let financeChart = null;
let categoryChart = null;

$(document).ready(function() {
    loadFinanceSummary();
    loadFinanceChart('7days');
    loadRecentTransactions();
    loadCategoryStats();

    // Handle Form Submission
    $('#addTransactionForm').on('submit', function(e) {
        e.preventDefault();
        const btn = $(this).find('button[type="submit"]');
        const originalText = btn.html();

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: BASE_URL + '/modules/finance/api/admin/add_transaction',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                btn.prop('disabled', false).html(originalText);
                if (res.success) {
                    showToast(res.message);
                    $('#addTransactionForm')[0].reset();
                    loadFinanceSummary();
                    loadFinanceChart($('.filter-btn.active').data('filter'));
                    loadRecentTransactions();
                    loadCategoryStats();
                } else {
                    showToast(res.message, 'error');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(originalText);
                showToast('Server error', 'error');
            }
        });
    });

    // Handle Chart Filter Clicks
    $('.chart-header .filter-btn').not('#tableTypeFilters .filter-btn').on('click', function() {
        $('.chart-header .filter-btn').not('#tableTypeFilters .filter-btn').removeClass('active');
        $(this).addClass('active');
        loadFinanceChart($(this).data('filter'));
    });

    // Recent Transactions Table Filters
    $('#tableTypeFilters .filter-btn').on('click', function() {
        $('#tableTypeFilters .filter-btn').removeClass('active');
        $(this).addClass('active');
        loadRecentTransactions(1);
    });

    $('#tableStartDate, #tableEndDate').on('change', function() {
        loadRecentTransactions(1);
    });

    let searchTimer;
    $('#tableSearch').on('keyup', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            loadRecentTransactions(1);
        }, 500);
    });

    // Handle Pagination Clicks
    $(document).on('click', '.page-link', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page) loadRecentTransactions(page);
    });

    // Update Category Dropdown based on Type
    $('#transType').on('change', function() {
        const type = $(this).val();
        const categorySelect = $('#transCategory');
        categorySelect.empty();

        const categories = {
            'income': [
                { val: 'client_payment', label: 'Client Payment' },
                { val: 'product_sale', label: 'Product Sale' }
            ],
            'expense': [
                { val: 'salary', label: 'Salary' },
                { val: 'reimbursement', label: 'Reimbursement' },
                { val: 'product_cost', label: 'Product Cost' },
                { val: 'subscription', label: 'Subscription' }
            ]
        };

        if (type && categories[type]) {
            categories[type].forEach(cat => {
                categorySelect.append(`<option value="${cat.val}">${cat.label}</option>`);
            });
        }
    });
});

function loadFinanceSummary() {
    $.get(BASE_URL + '/modules/finance/api/admin/get_finance_summary', function(res) {
        if (res.success) {
            $('#totalIncome').text(formatCurrency(res.total_income));
            $('#totalExpense').text(formatCurrency(res.total_expense));
            $('#netProfit').text(formatCurrency(res.net_profit));
        }
    });
}

function loadFinanceChart(filter) {
    $.get(BASE_URL + '/modules/finance/api/admin/get_finance_chart', { filter: filter }, function(res) {
        if (res.success) {
            renderChart(res.labels, res.datasets);
            renderGroupedReport(res.labels, res.datasets);
        }
    });
}

function renderGroupedReport(labels, datasets) {
    const tbody = $('#groupedReportBody');
    tbody.empty();

    const income = datasets.find(d => d.label === 'Income').data;
    const expense = datasets.find(d => d.label === 'Expense').data;
    const profit = datasets.find(d => d.label === 'Net Profit').data;

    // Reverse to show newest first
    for (let i = labels.length - 1; i >= 0; i--) {
        const profitColor = profit[i] >= 0 ? '#1e8731' : '#ef4444';
        tbody.append(`
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 12px 15px; color: #475569; font-weight: 600;">${labels[i]}</td>
                <td style="padding: 12px 15px; color: #1e8731;">+ ${formatCurrency(income[i])}</td>
                <td style="padding: 12px 15px; color: #ef4444;">- ${formatCurrency(expense[i])}</td>
                <td style="padding: 12px 15px; color: ${profitColor}; font-weight: 800;">${formatCurrency(profit[i])}</td>
            </tr>
        `);
    }
}

function renderChart(labels, datasets) {
    const ctx = document.getElementById('financeChart').getContext('2d');
    
    // Create Gradients
    const incomeGradient = ctx.createLinearGradient(0, 0, 0, 400);
    incomeGradient.addColorStop(0, 'rgba(0, 200, 83, 1)');
    incomeGradient.addColorStop(1, 'rgba(0, 200, 83, 0.4)');

    const expenseGradient = ctx.createLinearGradient(0, 0, 0, 400);
    expenseGradient.addColorStop(0, 'rgba(255, 82, 82, 1)');
    expenseGradient.addColorStop(1, 'rgba(255, 82, 82, 0.4)');

    if (financeChart) {
        financeChart.destroy();
    }

    // Modernize datasets for mixed chart
    datasets.forEach((ds) => {
        if (ds.type === 'bar') {
            ds.borderRadius = 8;
            ds.borderWidth = 0;
            ds.barPercentage = 0.6;
            ds.categoryPercentage = 0.6;
            
            if (ds.label === 'Income') {
                ds.backgroundColor = incomeGradient;
                ds.hoverBackgroundColor = 'rgba(0, 200, 83, 1)';
            } else {
                ds.backgroundColor = expenseGradient;
                ds.hoverBackgroundColor = 'rgba(255, 82, 82, 1)';
            }
        } else if (ds.type === 'line') {
            ds.borderColor = '#1e293b';
            ds.borderWidth = 3;
            ds.tension = 0.4;
            ds.fill = false;
            ds.pointRadius = 4;
            ds.pointHoverRadius = 6;
            ds.pointBackgroundColor = '#fff';
            ds.pointBorderWidth = 2;
            ds.order = -1; // Bring to front
        }
    });

    financeChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 1500,
                easing: 'easeOutQuart'
            },
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        boxWidth: 10,
                        boxHeight: 10,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 25,
                        font: { size: 12, weight: '600', family: "'Inter', sans-serif" },
                        color: '#64748b'
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(30, 41, 59, 0.9)',
                    padding: 15,
                    cornerRadius: 10,
                    titleFont: { size: 14, weight: '700' },
                    bodyFont: { size: 13 },
                    displayColors: true,
                    boxPadding: 8,
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed.y !== null) {
                                label += '₹' + context.parsed.y.toLocaleString('en-IN');
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: { size: 11, weight: '500' },
                        color: '#94a3b8',
                        padding: 10
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#f1f5f9',
                        drawBorder: false,
                        borderDash: [5, 5]
                    },
                    ticks: {
                        font: { size: 11, weight: '500' },
                        color: '#94a3b8',
                        padding: 10,
                        callback: function(value) {
                            if (value >= 1000) return '₹' + (value/1000) + 'k';
                            return '₹' + value;
                        }
                    }
                }
            }
        }
    });
}

function formatCurrency(num) {
    return '₹' + parseFloat(num).toLocaleString('en-IN', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    });
}

function loadRecentTransactions(page = 1) {
    const type = $('#tableTypeFilters .filter-btn.active').data('type') || 'all';
    const search = $('#tableSearch').val() || '';
    const start_date = $('#tableStartDate').val() || '';
    const end_date = $('#tableEndDate').val() || '';

    $.get(BASE_URL + '/modules/finance/api/admin/get_recent_transactions', { 
        type, search, start_date, end_date, page 
    }, function(res) {
        if (res.success) {
            const tbody = $('#transactionTableBody');
            tbody.empty();
            
            if (res.transactions.length === 0) {
                tbody.append('<tr><td colspan="5" style="text-align:center; padding:20px; color:#94a3b8;">No transactions found.</td></tr>');
                $('#paginationInfo').text('Showing 0 items');
                $('#paginationLinks').empty();
                return;
            }

            res.transactions.forEach(t => {
                const typeBadge = t.type === 'income' 
                    ? '<span style="background:#e8f5e9; color:#1e8731; padding:4px 10px; border-radius:20px; font-size:0.75rem; font-weight:600;">Income</span>'
                    : '<span style="background:#fce4ec; color:#ef4444; padding:4px 10px; border-radius:20px; font-size:0.75rem; font-weight:600;">Expense</span>';
                
                const amountColor = t.type === 'income' ? '#1e8731' : '#ef4444';
                const amountPrefix = t.type === 'income' ? '+' : '-';

                const rawDesc = t.description || '';
                let displayDesc = rawDesc;
                if (rawDesc.length > 35) {
                    displayDesc = rawDesc.substring(0, 35) + '...';
                }
                
                const descHtml = rawDesc 
                    ? `<div style="display:flex; align-items:center; gap:10px;">
                        <span title="${rawDesc}">${displayDesc}</span>
                        <button onclick="viewTransactionDescription(\`${rawDesc.replace(/'/g, "\\'").replace(/"/g, '&quot;')}\`)" class="btn-icon" style="padding:2px 8px; font-size:0.7rem; background:#f1f5f9; color:var(--primary-green); border-radius:4px;">View</button>
                       </div>`
                    : '<span style="color:#cbd5e1;">-</span>';

                tbody.append(`
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px 8px; font-size: 0.9rem; color: #475569; white-space: nowrap;">${t.transaction_date}</td>
                        <td style="padding: 12px 8px; white-space: nowrap;">${typeBadge}</td>
                        <td style="padding: 12px 8px; font-size: 0.9rem; color: #475569; text-transform: capitalize; white-space: nowrap;">${t.category.replace('_', ' ')}</td>
                        <td style="padding: 12px 8px; font-size: 0.9rem; font-weight: 700; color: ${amountColor}; white-space: nowrap;">
                            ${amountPrefix} ₹${parseFloat(t.amount).toLocaleString('en-IN')}
                        </td>
                        <td style="padding: 12px 8px; font-size: 0.85rem; color: #64748b; font-style: italic; white-space: nowrap;">${descHtml}</td>
                    </tr>
                `);
            });

            // Update Pagination Info
            $('#paginationInfo').text(`Showing ${res.transactions.length} of ${res.pagination.total_items} items`);

            // Render Pagination Links
            const pLinks = $('#paginationLinks');
            pLinks.empty();

            if (res.pagination.total_pages > 1) {
                for (let i = 1; i <= res.pagination.total_pages; i++) {
                    const activeClass = i === res.pagination.current_page ? 'active' : '';
                    const style = i === res.pagination.current_page 
                        ? 'background:var(--primary-green); color:#fff; border-color:var(--primary-green);' 
                        : 'background:#fff; color:#64748b; border:1px solid #e2e8f0;';
                    
                    pLinks.append(`
                        <a href="#" class="page-link ${activeClass}" data-page="${i}" style="padding: 5px 12px; border-radius: 6px; font-size: 0.85rem; text-decoration: none; transition: all 0.2s; ${style}">
                            ${i}
                        </a>
                    `);
                }
            }
        }
    });
}

function loadCategoryStats() {
    $.get(BASE_URL + '/modules/finance/api/admin/get_category_stats', function(res) {
        if (res.success) {
            renderCategoryChart(res.expense_categories);
        }
    });
}

function renderCategoryChart(data) {
    const ctx = document.getElementById('categoryChart').getContext('2d');
    
    if (categoryChart) {
        categoryChart.destroy();
    }

    const labels = data.map(d => d.category.replace('_', ' ').toUpperCase());
    const values = data.map(d => parseFloat(d.total));

    categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: [
                    '#2979ff', '#00c853', '#ff5252', '#ffd740', '#7c4dff', '#fb8c00'
                ],
                borderWidth: 0,
                hoverOffset: 15
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        boxWidth: 12,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 15,
                        font: { size: 11, weight: '600' }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(30, 41, 59, 0.9)',
                    padding: 12,
                    callbacks: {
                        label: function(context) {
                            return ' ₹' + context.raw.toLocaleString('en-IN');
                        }
                    }
                }
            }
        }
    });
}
