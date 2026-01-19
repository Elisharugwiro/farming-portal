<?php
require_once 'config.php';

$conn = getDBConnection();

// Get dashboard statistics
$stats_sql = "SELECT 
    COUNT(*) as total_reports,
    SUM(kinah_earned) as total_kinah,
    SUM(time_played) as total_hours,
    SUM(CASE WHEN paid = 1 THEN 1 ELSE 0 END) as paid_count,
    SUM(CASE WHEN paid = 0 THEN 1 ELSE 0 END) as unpaid_count,
    SUM(CASE WHEN delivered = 1 THEN 1 ELSE 0 END) as delivered_count,
    SUM(CASE WHEN delivered = 0 THEN 1 ELSE 0 END) as not_delivered_count,
    AVG(kinah_earned / time_played) as avg_kph
FROM farming_reports";

$stats = $conn->query($stats_sql)->fetch();

// Get top 5 performers by kinah/hour
$top_performers_sql = "SELECT 
    account_id,
    SUM(kinah_earned) as total_kinah,
    SUM(time_played) as total_hours,
    COUNT(*) as sessions,
    SUM(kinah_earned) / SUM(time_played) as kinah_per_hour
FROM farming_reports
GROUP BY account_id
HAVING total_hours > 0
ORDER BY kinah_per_hour DESC
LIMIT 5";

$top_performers = $conn->query($top_performers_sql)->fetchAll();

// Get recent reports (last 10)
$recent_reports_sql = "SELECT * FROM farming_reports ORDER BY date_submitted DESC LIMIT 10";
$recent_reports = $conn->query($recent_reports_sql)->fetchAll();

// Get all reports for full table
$all_reports_sql = "SELECT * FROM farming_reports ORDER BY date_submitted DESC";
$all_reports = $conn->query($all_reports_sql)->fetchAll();

// Calculate today's stats
$today_sql = "SELECT 
    COUNT(*) as today_reports,
    SUM(kinah_earned) as today_kinah,
    SUM(time_played) as today_hours
FROM farming_reports 
WHERE DATE(date_submitted) = CURDATE()";
$today_stats = $conn->query($today_sql)->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Farming Reports</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Modern Navigation -->
        <nav class="modern-nav">
            <div class="nav-brand">
                <div class="brand-icon">📊</div>
                <div>
                    <h1>Farming Dashboard</h1>
                    <p class="nav-subtitle">Analytics & Management</p>
                </div>
            </div>
            <div class="nav-links">
                <a href="index.php" class="nav-link">
                    <span class="nav-icon">➕</span>
                    <span>New Report</span>
                </a>
                <a href="admin.php" class="nav-link active">
                    <span class="nav-icon">📊</span>
                    <span>Dashboard</span>
                </a>
            </div>
        </nav>

        <!-- Stats Overview Grid -->
        <div class="stats-overview">
            <div class="stat-card primary">
                <div class="stat-icon">📝</div>
                <div class="stat-content">
                    <div class="stat-label">Total Reports</div>
                    <div class="stat-value"><?php echo number_format($stats['total_reports']); ?></div>
                    <div class="stat-change">
                        <span class="change-badge positive">+<?php echo $today_stats['today_reports']; ?> today</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <div class="stat-label">Total Kinah Earned</div>
                    <div class="stat-value"><?php echo formatKinah($stats['total_kinah'] ?? 0); ?></div>
                    <div class="stat-change">
                        <span class="change-badge positive">+<?php echo formatKinah($today_stats['today_kinah'] ?? 0); ?> today</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon">⏱️</div>
                <div class="stat-content">
                    <div class="stat-label">Total Hours Played</div>
                    <div class="stat-value"><?php echo number_format($stats['total_hours'] ?? 0, 1); ?>h</div>
                    <div class="stat-change">
                        <span class="change-badge">+<?php echo number_format($today_stats['today_hours'] ?? 0, 1); ?>h today</span>
                    </div>
                </div>
            </div>
            
            <div class="stat-card info">
                <div class="stat-icon">📈</div>
                <div class="stat-content">
                    <div class="stat-label">Avg Kinah/Hour</div>
                    <div class="stat-value"><?php echo formatKinah(round($stats['avg_kph'] ?? 0)); ?>/h</div>
                    <div class="stat-change">
                        <span class="change-badge">Efficiency Rate</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Secondary Stats Row -->
        <div class="secondary-stats">
            <div class="mini-stat delivered">
                <div class="mini-stat-icon">✅</div>
                <div>
                    <div class="mini-stat-value"><?php echo $stats['delivered_count']; ?></div>
                    <div class="mini-stat-label">Delivered</div>
                </div>
            </div>
            <div class="mini-stat pending">
                <div class="mini-stat-icon">⏳</div>
                <div>
                    <div class="mini-stat-value"><?php echo $stats['not_delivered_count']; ?></div>
                    <div class="mini-stat-label">Pending Delivery</div>
                </div>
            </div>
            <div class="mini-stat paid">
                <div class="mini-stat-icon">💵</div>
                <div>
                    <div class="mini-stat-value"><?php echo $stats['paid_count']; ?></div>
                    <div class="mini-stat-label">Paid</div>
                </div>
            </div>
            <div class="mini-stat unpaid">
                <div class="mini-stat-icon">💳</div>
                <div>
                    <div class="mini-stat-value"><?php echo $stats['unpaid_count']; ?></div>
                    <div class="mini-stat-label">Unpaid</div>
                </div>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="dashboard-grid">
            <!-- Top Performers Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">🏆 Top Performers</h2>
                        <p class="card-subtitle">Highest efficiency by Kinah/Hour</p>
                    </div>
                    <div class="card-badge"><?php echo count($top_performers); ?> Players</div>
                </div>
                <div class="card-body">
                    <?php if (count($top_performers) > 0): ?>
                        <div class="performers-modern">
                            <?php foreach ($top_performers as $index => $performer): 
                                $rankClass = ['gold', 'silver', 'bronze', 'rank-4', 'rank-5'][$index];
                            ?>
                            <div class="performer-card <?php echo $rankClass; ?>">
                                <div class="performer-rank-badge">
                                    <span class="rank-number">#<?php echo $index + 1; ?></span>
                                </div>
                                <div class="performer-details">
                                    <div class="performer-name"><?php echo htmlspecialchars($performer['account_id']); ?></div>
                                    <div class="performer-meta">
                                        <span><?php echo $performer['sessions']; ?> sessions</span>
                                        <span>•</span>
                                        <span><?php echo number_format($performer['total_hours'], 1); ?>h total</span>
                                    </div>
                                </div>
                                <div class="performer-stats">
                                    <div class="performer-kph"><?php echo formatKinah(round($performer['kinah_per_hour'])); ?>/h</div>
                                    <div class="performer-total"><?php echo formatKinah($performer['total_kinah']); ?> total</div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📊</div>
                            <p>No performance data yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">🕒 Recent Activity</h2>
                        <p class="card-subtitle">Latest 10 submissions</p>
                    </div>
                    <div class="card-badge"><?php echo count($recent_reports); ?> Reports</div>
                </div>
                <div class="card-body">
                    <?php if (count($recent_reports) > 0): ?>
                        <div class="activity-list">
                            <?php foreach ($recent_reports as $report): 
                                $kph = $report['time_played'] > 0 ? $report['kinah_earned'] / $report['time_played'] : 0;
                                $timeAgo = date('M j, g:i A', strtotime($report['date_submitted']));
                            ?>
                            <div class="activity-item">
                                <div class="activity-avatar">
                                    <?php echo strtoupper(substr($report['account_id'], 0, 2)); ?>
                                </div>
                                <div class="activity-details">
                                    <div class="activity-title">
                                        <strong><?php echo htmlspecialchars($report['account_id']); ?></strong>
                                        <span class="activity-action">submitted a report</span>
                                    </div>
                                    <div class="activity-meta">
                                        <span class="activity-time"><?php echo $timeAgo; ?></span>
                                        <span>•</span>
                                        <span><?php echo formatKinah($report['kinah_earned']); ?></span>
                                        <span>•</span>
                                        <span><?php echo number_format($report['time_played'], 1); ?>h</span>
                                    </div>
                                </div>
                                <div class="activity-badge">
                                    <span class="kph-badge"><?php echo formatKinah(round($kph)); ?>/h</span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📭</div>
                            <p>No recent activity</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- All Reports Table -->
        <div class="dashboard-card full-width">
            <div class="card-header">
                <div>
                    <h2 class="card-title">📋 All Farming Reports</h2>
                    <p class="card-subtitle">Complete database of all submissions</p>
                </div>
                <div class="header-actions">
                    <input type="text" id="searchInput" class="search-input" placeholder="🔍 Search reports...">
                    <select id="filterStatus" class="filter-select">
                        <option value="">All Status</option>
                        <option value="paid">Paid Only</option>
                        <option value="unpaid">Unpaid Only</option>
                        <option value="delivered">Delivered Only</option>
                        <option value="pending">Pending Only</option>
                    </select>
                </div>
            </div>
            <div class="card-body no-padding">
                <div class="modern-table-container">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Account</th>
                                <th>Level</th>
                                <th>Combat Power</th>
                                <th>Time Period</th>
                                <th>Hours</th>
                                <th>Kinah Earned</th>
                                <th>K/h Rate</th>
                                <th>Delivered</th>
                                <th>Payment</th>
                                <th>Screenshots</th>
                                <th>Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="reportsTableBody">
                            <?php if (count($all_reports) === 0): ?>
                            <tr>
                                <td colspan="13" class="empty-table">
                                    <div class="empty-state">
                                        <div class="empty-icon">📊</div>
                                        <h3>No Reports Found</h3>
                                        <p>Start by submitting your first farming report</p>
                                        <a href="index.php" class="btn btn-primary" style="margin-top: 1rem;">Submit Report</a>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($all_reports as $report): 
                                $kph = $report['time_played'] > 0 ? $report['kinah_earned'] / $report['time_played'] : 0;
                            ?>
                            <tr class="table-row" data-paid="<?php echo $report['paid'] ? 'paid' : 'unpaid'; ?>" data-delivered="<?php echo $report['delivered'] ? 'delivered' : 'pending'; ?>">
                                <td>
                                    <span class="id-badge">#<?php echo $report['id']; ?></span>
                                </td>
                                <td>
                                    <div class="account-cell">
                                        <div class="account-avatar">
                                            <?php echo strtoupper(substr($report['account_id'], 0, 2)); ?>
                                        </div>
                                        <strong><?php echo htmlspecialchars($report['account_id']); ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="level-badge">Lv <?php echo $report['level']; ?></span>
                                </td>
                                <td><?php echo number_format($report['combat_power']); ?></td>
                                <td>
                                    <div class="time-cell">
                                        <span><?php echo date('H:i', strtotime($report['start_time'])); ?></span>
                                        <span class="time-arrow">→</span>
                                        <span><?php echo date('H:i', strtotime($report['end_time'])); ?></span>
                                    </div>
                                </td>
                                <td><strong><?php echo number_format($report['time_played'], 1); ?>h</strong></td>
                                <td><span class="kinah-value"><?php echo formatKinah($report['kinah_earned']); ?></span></td>
                                <td><span class="kph-highlight"><?php echo formatKinah(round($kph)); ?>/h</span></td>
                                <td>
                                    <span class="status-badge toggle-btn <?php echo $report['delivered'] ? 'status-delivered' : 'status-pending'; ?>"
                                          onclick="toggleStatus(<?php echo $report['id']; ?>, 'delivered', <?php echo $report['delivered']; ?>)">
                                        <?php echo $report['delivered'] ? '✓ Delivered' : '⏳ Pending'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge toggle-btn <?php echo $report['paid'] ? 'status-paid' : 'status-unpaid'; ?>"
                                          onclick="toggleStatus(<?php echo $report['id']; ?>, 'paid', <?php echo $report['paid']; ?>)">
                                        <?php echo $report['paid'] ? '💵 Paid' : '💳 Unpaid'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $screenshots = array_filter([
                                        $report['screenshot_path'],
                                        $report['screenshot_path_2'],
                                        $report['screenshot_path_3'],
                                        $report['screenshot_path_4'],
                                        $report['screenshot_path_5']
                                    ]);
                                    
                                    if (count($screenshots) > 0): ?>
                                        <div class="screenshot-gallery">
                                            <?php foreach ($screenshots as $index => $screenshot): ?>
                                                <div class="screenshot-item" onclick="openLightbox(<?php echo $report['id']; ?>, <?php echo $index; ?>)">
                                                    <img src="<?php echo htmlspecialchars($screenshot); ?>" 
                                                         class="screenshot-preview" 
                                                         alt="Screenshot <?php echo $index + 1; ?>"
                                                         style="width: 100%; height: 100%; object-fit: cover;">
                                                    <div class="screenshot-badge"><?php echo $index + 1; ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div id="screenshots-<?php echo $report['id']; ?>" style="display: none;">
                                            <?php echo json_encode(array_values($screenshots)); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="no-data">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="date-cell">
                                        <div><?php echo date('M j, Y', strtotime($report['date_submitted'])); ?></div>
                                        <small><?php echo date('g:i A', strtotime($report['date_submitted'])); ?></small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?php echo $report['id']; ?>" 
                                           class="action-btn edit-btn" 
                                           title="Edit">
                                            ✏️
                                        </a>
                                        <button onclick="deleteReport(<?php echo $report['id']; ?>)" 
                                                class="action-btn delete-btn" 
                                                title="Delete">
                                            🗑️
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modern Lightbox Gallery -->
    <div id="lightbox" class="lightbox">
        <button class="lightbox-close" onclick="closeLightbox()">✕</button>
        <div class="lightbox-counter" id="lightbox-counter"></div>
        
        <button class="lightbox-nav prev" id="prev-btn" onclick="changeImage(-1)">‹</button>
        
        <div class="lightbox-content">
            <div class="lightbox-loading" id="lightbox-loading"></div>
            <img id="lightbox-image" class="lightbox-image" alt="Screenshot">
        </div>
        
        <button class="lightbox-nav next" id="next-btn" onclick="changeImage(1)">›</button>
        
        <div class="lightbox-thumbnails" id="lightbox-thumbnails"></div>
    </div>

    <script>
        // Lightbox functionality
        let currentImages = [];
        let currentIndex = 0;

        function openLightbox(reportId, index) {
            const screenshotsData = document.getElementById('screenshots-' + reportId);
            if (!screenshotsData) return;
            
            currentImages = JSON.parse(screenshotsData.textContent);
            currentIndex = index;
            
            const lightbox = document.getElementById('lightbox');
            lightbox.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            showImage(currentIndex);
            updateThumbnails();
        }

        function closeLightbox() {
            const lightbox = document.getElementById('lightbox');
            lightbox.classList.remove('active');
            document.body.style.overflow = '';
        }

        function changeImage(direction) {
            currentIndex += direction;
            if (currentIndex < 0) currentIndex = currentImages.length - 1;
            if (currentIndex >= currentImages.length) currentIndex = 0;
            showImage(currentIndex);
        }

        function showImage(index) {
            const img = document.getElementById('lightbox-image');
            const loading = document.getElementById('lightbox-loading');
            const counter = document.getElementById('lightbox-counter');
            const prevBtn = document.getElementById('prev-btn');
            const nextBtn = document.getElementById('next-btn');
            
            loading.style.display = 'block';
            img.style.opacity = '0';
            
            img.onload = function() {
                loading.style.display = 'none';
                img.style.opacity = '1';
            };
            
            img.src = currentImages[index];
            counter.textContent = `${index + 1} / ${currentImages.length}`;
            
            prevBtn.disabled = currentImages.length <= 1;
            nextBtn.disabled = currentImages.length <= 1;
            
            updateThumbnails();
        }

        function updateThumbnails() {
            const container = document.getElementById('lightbox-thumbnails');
            container.innerHTML = '';
            
            currentImages.forEach((src, index) => {
                const thumb = document.createElement('img');
                thumb.src = src;
                thumb.className = 'lightbox-thumbnail';
                if (index === currentIndex) {
                    thumb.classList.add('active');
                }
                thumb.onclick = () => {
                    currentIndex = index;
                    showImage(index);
                };
                container.appendChild(thumb);
            });
        }

        document.addEventListener('keydown', function(e) {
            const lightbox = document.getElementById('lightbox');
            if (!lightbox.classList.contains('active')) return;
            
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowLeft') changeImage(-1);
            if (e.key === 'ArrowRight') changeImage(1);
        });

        document.getElementById('lightbox')?.addEventListener('click', function(e) {
            if (e.target === this) closeLightbox();
        });

        // CRUD Functions
        function toggleStatus(id, field, currentValue) {
            const newValue = currentValue ? 0 : 1;
            
            fetch('update_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${id}&field=${field}&value=${newValue}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error updating status: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating status');
            });
        }

        function deleteReport(id) {
            if (!confirm('Are you sure you want to delete this report? This action cannot be undone.')) {
                return;
            }
            
            fetch('delete.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${id}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Report deleted successfully!');
                    location.reload();
                } else {
                    alert('Error deleting report: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting report');
            });
        }

        // Search and Filter functionality
        const searchInput = document.getElementById('searchInput');
        const filterStatus = document.getElementById('filterStatus');
        const tableRows = document.querySelectorAll('.table-row');

        function filterTable() {
            const searchTerm = searchInput.value.toLowerCase();
            const statusFilter = filterStatus.value;

            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const matchesSearch = text.includes(searchTerm);
                const matchesStatus = !statusFilter || row.dataset.paid === statusFilter || row.dataset.delivered === statusFilter;

                row.style.display = matchesSearch && matchesStatus ? '' : 'none';
            });
        }

        searchInput?.addEventListener('input', filterTable);
        filterStatus?.addEventListener('change', filterTable);
    </script>
</body>
</html>