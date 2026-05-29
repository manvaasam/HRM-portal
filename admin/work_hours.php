<?php
// admin/work_hours.php - Team Login Hours Analytics (Overhauled Premium UI)
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Fetch All Employees for filter
$employees = $pdo->query("SELECT id, first_name, last_name, emp_id FROM employees WHERE status = 'Active' ORDER BY first_name ASC")->fetchAll();

// Fetch Total Login Hours Leaderboard (Improved Calculation)
$leaderboard = $pdo->query("
    SELECT e.id, e.first_name, e.last_name, e.emp_id, 
           SUM(GREATEST(0, TIME_TO_SEC(TIMEDIFF(
               COALESCE(a.clock_out, CASE WHEN a.date = CURDATE() THEN CURRENT_TIME ELSE a.clock_in END), 
               a.clock_in
           )) - COALESCE(a.idle_minutes, 0) * 60)) as total_seconds
    FROM attendance a
    JOIN employees e ON a.emp_id_fk = e.id
    WHERE a.status IN ('Present', 'Late', 'WFH') AND a.clock_in IS NOT NULL
    GROUP BY e.id
    ORDER BY total_seconds DESC
")->fetchAll();

include_once '../includes/header.php';
?>

<!-- External Assets -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>

<style>
    :root {
        --primary: #1565c0;
        --primary-light: #e3f2fd;
        --secondary: #64748b;
        --success: #2ecc71;
        --glass: rgba(255, 255, 255, 0.9);
    }

    .analytics-container { padding: 10px 0; }

    /* Header & Toggles */
    .view-control-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        background: #fff;
        padding: 15px 25px;
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        border: 1px solid #f1f5f9;
        flex-wrap: wrap;
        gap: 20px;
    }

    .view-toggles {
        display: flex;
        gap: 8px;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
    }

    .view-btn {
        padding: 10px 24px;
        border-radius: 10px;
        border: none;
        cursor: pointer;
        font-weight: 700;
        font-size: 0.85rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        color: var(--secondary);
        background: transparent;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .view-btn.active {
        background: white;
        color: var(--primary);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    /* Main Analytics Card */
    .premium-card {
        background: #fff;
        border-radius: 24px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.04);
        padding: 35px;
        margin-bottom: 30px;
        border: 1px solid #f1f5f9;
        position: relative;
        overflow: hidden;
    }

    .filter-section {
        display: flex;
        gap: 25px;
        margin-bottom: 35px;
        padding-bottom: 25px;
        border-bottom: 1.5px solid #f8fafc;
        flex-wrap: wrap;
    }

    .filter-group { display: flex; flex-direction: column; gap: 8px; min-width: 200px; }
    .filter-group label { font-size: 0.75rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
    .filter-group select {
        padding: 12px 18px;
        border-radius: 12px;
        border: 1.5px solid #e2e8f0;
        font-size: 0.9rem;
        font-weight: 600;
        color: #1e293b;
        outline: none;
        transition: border-color 0.2s;
        background: #f8fafc;
    }
    .filter-group select:focus { border-color: var(--primary); background: #fff; }

    /* Stats Grid */
    .hero-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 25px;
        margin-bottom: 40px;
    }

    .stat-hero-card {
        padding: 25px;
        border-radius: 20px;
        background: #fff;
        border: 1px solid #f1f5f9;
        transition: transform 0.3s ease;
    }
    .stat-hero-card:hover { transform: translateY(-5px); box-shadow: 0 12px 30px rgba(0,0,0,0.05); }

    .stat-hero-val { font-size: 2.2rem; font-weight: 900; color: #0f172a; margin-bottom: 5px; font-family: 'Outfit', sans-serif; }
    .stat-hero-label { font-size: 0.85rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 1px; }
    
    .chart-box { height: 400px; position: relative; }

    /* Leaderboard Overhaul */
    .leader-grid { display: grid; gap: 15px; }
    .leader-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px 25px;
        background: #fff;
        border-radius: 18px;
        border: 1px solid #f1f5f9;
        transition: all 0.3s ease;
    }
    .leader-card:hover { border-color: var(--primary); background: #fdfdfd; transform: scale(1.01); }

    .leader-rank {
        width: 45px;
        height: 45px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 900;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .rank-1 { background: #fff7ed; color: #ea580c; border: 2px solid #fdba74; }
    .rank-2 { background: #f1f5f9; color: #475569; border: 2px solid #cbd5e1; }
    .rank-3 { background: #fef2f2; color: #991b1b; border: 2px solid #fca5a5; }
    .rank-default { background: #f8fafc; color: #94a3b8; border: 1px solid #e2e8f0; }

    .leader-info { display: flex; align-items: center; gap: 20px; flex: 1; margin-left: 20px; }
    .leader-avatar { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 3px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    
    .hours-pill {
        background: var(--primary-light);
        color: var(--primary);
        padding: 10px 20px;
        border-radius: 12px;
        font-weight: 900;
        font-size: 1.1rem;
        min-width: 120px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(21, 101, 192, 0.1);
    }

    #calendarView { display: none; }
    .fc-header-toolbar { padding: 10px; }
</style>

<div class="analytics-container">
    <!-- Top View Controls -->
    <div class="view-control-bar">
        <div>
            <h1 style="font-weight: 900; color: #1e293b; margin: 0; font-size: 1.6rem;">Work Hours Analytics</h1>
            <p style="color: #64748b; margin: 5px 0 0; font-size: 0.9rem;">Advanced insights into team productivity and engagement</p>
        </div>
        <div class="view-toggles">
            <button class="view-btn active" onclick="switchView('graph')"><i class="fas fa-chart-line"></i> Analytics View</button>
            <button class="view-btn" onclick="switchView('calendar')"><i class="fas fa-calendar-alt"></i> Calendar History</button>
        </div>
    </div>

    <!-- Main Workspace -->
    <div class="premium-card">
        <div class="filter-section">
            <div class="filter-group">
                <label>Team Member</label>
                <select id="empFilter" onchange="refreshData()">
                    <?php foreach($employees as $e): ?>
                        <option value="<?= $e['id'] ?>"><?= sanitize($e['first_name'] . ' ' . $e['last_name']) ?> (<?= $e['emp_id'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" id="periodFilterContainer">
                <label>Time Horizon</label>
                <select id="periodFilter" onchange="updateChart()">
                    <option value="day">Today's Breakdown</option>
                    <option value="week" selected>Last 7 Days</option>
                    <option value="month">Last 30 Days</option>
                </select>
            </div>
        </div>

        <!-- Graph / Analytics View -->
        <div id="graphView">
            <div class="hero-stats">
                <div class="stat-hero-card">
                    <div class="stat-hero-val" id="statTotal">0h</div>
                    <div class="stat-hero-label">Total Logged</div>
                </div>
                <div class="stat-hero-card">
                    <div class="stat-hero-val" id="statAvg">0h</div>
                    <div class="stat-hero-label">Daily Average</div>
                </div>
                <div class="stat-hero-card">
                    <div class="stat-hero-val" id="statMax" style="color: var(--success);">0h</div>
                    <div class="stat-hero-label">Peak Session</div>
                </div>
            </div>
            <div class="chart-box">
                <canvas id="workHoursChart"></canvas>
            </div>
        </div>

        <!-- Calendar View -->
        <div id="calendarView">
            <div id="calendar"></div>
        </div>
    </div>

    <!-- Leaderboard Section -->
    <div style="margin-bottom: 40px;">
        <h3 style="font-weight: 900; color: #1e293b; margin-bottom: 25px; display: flex; align-items: center; gap: 15px; font-size: 1.3rem;">
            <i class="fas fa-crown" style="color: #f59e0b;"></i> Performance Leaderboard
        </h3>
        
        <div class="leader-grid">
            <?php foreach($leaderboard as $index => $emp): 
                $hours = floor($emp['total_seconds'] / 3600);
                $minutes = floor(($emp['total_seconds'] % 3600) / 60);
                $rank_class = ($index == 0) ? 'rank-1' : (($index == 1) ? 'rank-2' : (($index == 2) ? 'rank-3' : 'rank-default'));
            ?>
            <div class="leader-card">
                <div class="leader-info">
                    <div class="leader-rank <?= $rank_class ?>"><?= $index + 1 ?></div>
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($emp['first_name'].' '.$emp['last_name']) ?>&background=random&color=fff&size=100&bold=true" 
                         class="leader-avatar" alt="user">
                    <div>
                        <h4 style="margin: 0; color: #1e293b; font-size: 1.05rem; font-weight: 800;"><?= sanitize($emp['first_name'] . ' ' . $emp['last_name']) ?></h4>
                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;"><?= sanitize($emp['emp_id']) ?></span>
                    </div>
                </div>
                <div class="hours-pill">
                    <?= $hours ?>h <?= $minutes ?>m
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
let workChart = null;
let calendar = null;
let currentView = 'graph';

function switchView(view) {
    currentView = view;
    $('.view-btn').removeClass('active');
    $(`.view-btn[onclick*="${view}"]`).addClass('active');
    
    if (view === 'graph') {
        $('#graphView').fadeIn();
        $('#calendarView').hide();
        $('#periodFilterContainer').show();
        updateChart();
    } else {
        $('#graphView').hide();
        $('#calendarView').fadeIn();
        $('#periodFilterContainer').hide();
        initCalendar();
    }
}

function refreshData() {
    if (currentView === 'graph') updateChart();
    else initCalendar();
}

function updateChart() {
    const empId = $('#empFilter').val();
    const period = $('#periodFilter').val();
    
    $.ajax({
        url: '<?= url("ajax/get_work_hours_data.php") ?>',
        data: { emp_id: empId, period: period },
        success: function(res) {
            if (res.success) {
                renderChart(res.labels, res.data);
                updateStats(res.data);
            }
        }
    });
}

function renderChart(labels, data) {
    const ctx = document.getElementById('workHoursChart').getContext('2d');
    if (workChart) workChart.destroy();
    
    // Create a multi-stop premium gradient
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(21, 101, 192, 0.45)');
    gradient.addColorStop(0.5, 'rgba(21, 101, 192, 0.15)');
    gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');

    workChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Hours',
                data: data,
                borderColor: '#1565c0',
                borderWidth: 4,
                backgroundColor: gradient,
                fill: true,
                tension: 0.45, // Smoother curves
                pointBackgroundColor: '#fff',
                pointBorderColor: '#1565c0',
                pointBorderWidth: 3,
                pointRadius: 6,
                pointHoverRadius: 9,
                pointHoverBorderWidth: 4,
                pointHoverBackgroundColor: '#1565c0',
                pointHoverBorderColor: '#fff',
                shadowColor: 'rgba(21, 101, 192, 0.3)',
                shadowBlur: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.9)',
                    titleFont: { size: 14, weight: 'bold' },
                    bodyFont: { size: 13 },
                    padding: 15,
                    cornerRadius: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return '⚡ ' + context.parsed.y + ' Hours Worked';
                        }
                    }
                }
            },
            animations: {
                tension: {
                    duration: 1000,
                    easing: 'linear',
                    from: 1,
                    to: 0.45,
                    loop: false
                }
            },
            scales: {
                y: { 
                    beginAtZero: true, 
                    grid: { color: '#f1f5f9', borderDash: [5, 5] }, 
                    ticks: { 
                        font: { size: 12, weight: '600' },
                        padding: 10,
                        callback: value => value + 'h'
                    } 
                },
                x: { 
                    grid: { display: false }, 
                    ticks: { font: { size: 12, weight: '600' }, padding: 10 } 
                }
            }
        }
    });
}

function updateStats(data) {
    const total = data.reduce((a, b) => a + b, 0);
    const avg = data.length ? total / data.length : 0;
    const max = data.length ? Math.max(...data) : 0;
    
    $('#statTotal').text(total.toFixed(1) + 'h');
    $('#statAvg').text(avg.toFixed(1) + 'h');
    $('#statMax').text(max.toFixed(1) + 'h');
}

function initCalendar() {
    const empId = $('#empFilter').val();
    const calendarEl = document.getElementById('calendar');
    if (calendar) calendar.destroy();
    
    calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,dayGridWeek' },
        events: function(info, successCallback) {
            $.ajax({
                url: '<?= url("ajax/get_work_hours_data.php") ?>',
                data: { emp_id: empId, period: 'month', mode: 'calendar' },
                success: function(res) {
                    if (res.success) {
                        const events = res.events.map(e => ({
                            title: e.hours + 'h Logged',
                            start: e.date,
                            backgroundColor: e.hours >= 8 ? '#dcfce7' : '#f1f5f9',
                            textColor: e.hours >= 8 ? '#15803d' : '#64748b',
                            borderColor: 'transparent'
                        }));
                        successCallback(events);
                    }
                }
            });
        }
    });
    calendar.render();
}

$(document).ready(function() { updateChart(); });
</script>

<?php include_once '../includes/footer.php'; ?>
