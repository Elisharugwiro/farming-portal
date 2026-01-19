<?php
require_once 'config.php';

// Get success/error messages from session
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Farming Report</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Modern Navigation -->
        <nav class="modern-nav">
            <div class="nav-brand">
                <div class="brand-icon">🌾</div>
                <div>
                    <h1>Farming Reports</h1>
                    <p class="nav-subtitle">Daily Activity Tracker</p>
                </div>
            </div>
            <div class="nav-links">
                <a href="index.php" class="nav-link active">
                    <span class="nav-icon">➕</span>
                    <span>New Report</span>
                </a>
                <a href="admin.php" class="nav-link">
                    <span class="nav-icon">📊</span>
                    <span>Dashboard</span>
                </a>
            </div>
        </nav>

        <!-- Alert Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <span>✓</span>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <span>✗</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Main Form Card -->
        <div class="card">
            <h2>Daily Farming Report</h2>
            
            <form action="submit.php" method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="account_id">Account ID *</label>
                        <input type="text" id="account_id" name="account_id" required placeholder="e.g., PLAYER001">
                    </div>

                    <div class="form-group">
                        <label for="level">Level *</label>
                        <input type="number" id="level" name="level" required min="1" max="100" placeholder="e.g., 85">
                    </div>

                    <div class="form-group">
                        <label for="combat_power">Combat Power *</label>
                        <input type="number" id="combat_power" name="combat_power" required min="1" placeholder="e.g., 12500">
                    </div>

                    <div class="form-group">
                        <label for="start_time">Start Time *</label>
                        <input type="time" id="start_time" name="start_time" required>
                    </div>

                    <div class="form-group">
                        <label for="end_time">End Time *</label>
                        <input type="time" id="end_time" name="end_time" required>
                    </div>

                    <div class="form-group">
                        <label for="kinah_earned">Kinah Earned *</label>
                        <input type="number" id="kinah_earned" name="kinah_earned" required min="0" placeholder="e.g., 15000000">
                    </div>
                </div>

                <div class="form-group">
                    <label for="note">Notes (Optional)</label>
                    <textarea id="note" name="note" placeholder="Add any notes about your farming session..."></textarea>
                </div>

                <div class="form-group">
                    <label>Screenshots (Optional - Max 5 images, 5MB each)</label>
                    <div class="file-upload">
                        <input type="file" id="screenshots" name="screenshots[]" accept="image/*" multiple>
                        <label for="screenshots">
                            📸 Click to upload screenshots (up to 5 images)
                            <div style="font-size: 0.875rem; color: var(--gray); margin-top: 0.5rem;">
                                JPG, PNG, WebP (Max 5MB each)
                            </div>
                        </label>
                    </div>
                    <div id="preview-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 0.5rem; margin-top: 1rem;"></div>
                </div>

                <button type="submit" class="btn btn-primary">Submit Report</button>
            </form>
        </div>
    </div>

    <script>
        // File upload preview with multiple images
        document.getElementById('screenshots').addEventListener('change', function(e) {
            const files = Array.from(e.target.files);
            const label = document.querySelector('.file-upload label');
            const previewContainer = document.getElementById('preview-container');
            
            if (files.length > 5) {
                alert('Maximum 5 images allowed. Only first 5 will be used.');
                // Keep only first 5 files
                const dt = new DataTransfer();
                files.slice(0, 5).forEach(file => dt.items.add(file));
                e.target.files = dt.files;
            }
            
            const actualFiles = Array.from(e.target.files);
            
            if (actualFiles.length > 0) {
                label.innerHTML = `
                    ✓ ${actualFiles.length} image${actualFiles.length > 1 ? 's' : ''} selected
                    <div style="font-size: 0.875rem; color: var(--success); margin-top: 0.5rem;">
                        Files ready to upload
                    </div>
                `;
                
                // Show previews
                previewContainer.innerHTML = '';
                actualFiles.forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        const preview = document.createElement('div');
                        preview.style.cssText = 'position: relative; border: 2px solid var(--border); border-radius: 8px; overflow: hidden;';
                        preview.innerHTML = `
                            <img src="${event.target.result}" style="width: 100%; height: 100px; object-fit: cover;">
                            <div style="position: absolute; top: 4px; right: 4px; background: var(--primary); color: white; width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: bold;">${index + 1}</div>
                        `;
                        previewContainer.appendChild(preview);
                    };
                    reader.readAsDataURL(file);
                });
            }
        });
    </script>
</body>
</html>