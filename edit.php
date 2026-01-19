<?php
require_once 'config.php';

// Get report ID from URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['error'] = 'Invalid report ID.';
    header('Location: admin.php');
    exit;
}

$conn = getDBConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Sanitize and validate input
        $account_id = trim($_POST['account_id'] ?? '');
        $level = filter_input(INPUT_POST, 'level', FILTER_VALIDATE_INT);
        $combat_power = filter_input(INPUT_POST, 'combat_power', FILTER_VALIDATE_INT);
        $start_time = trim($_POST['start_time'] ?? '');
        $end_time = trim($_POST['end_time'] ?? '');
        $kinah_earned = filter_input(INPUT_POST, 'kinah_earned', FILTER_VALIDATE_INT);
        $note = trim($_POST['note'] ?? '');
        $delivered = isset($_POST['delivered']) ? 1 : 0;
        $paid = isset($_POST['paid']) ? 1 : 0;

        // Validation
        if (empty($account_id) || $level === false || $combat_power === false || 
            empty($start_time) || empty($end_time) || $kinah_earned === false) {
            throw new Exception('Please fill in all required fields correctly.');
        }

        if ($level < 1 || $level > 100) {
            throw new Exception('Level must be between 1 and 100.');
        }

        if ($combat_power < 1) {
            throw new Exception('Combat power must be greater than 0.');
        }

        if ($kinah_earned < 0) {
            throw new Exception('Kinah earned cannot be negative.');
        }

        // Calculate time played
        $time_played = calculateHours($start_time, $end_time);
        
        if ($time_played <= 0) {
            throw new Exception('End time must be after start time.');
        }

        // Get current screenshot path
        $stmt = $conn->prepare("SELECT screenshot_path, screenshot_path_2, screenshot_path_3, screenshot_path_4, screenshot_path_5 FROM farming_reports WHERE id = ?");
        $stmt->execute([$id]);
        $current_report = $stmt->fetch();
        
        $screenshot_paths = [
            $current_report['screenshot_path'],
            $current_report['screenshot_path_2'],
            $current_report['screenshot_path_3'],
            $current_report['screenshot_path_4'],
            $current_report['screenshot_path_5']
        ];

        // Handle screenshot deletions
        $delete_screenshots = $_POST['delete_screenshots'] ?? [];
        foreach ($delete_screenshots as $index) {
            $idx = (int)$index;
            if (isset($screenshot_paths[$idx]) && $screenshot_paths[$idx]) {
                if (file_exists($screenshot_paths[$idx])) {
                    unlink($screenshot_paths[$idx]);
                }
                $screenshot_paths[$idx] = null;
            }
        }

        // Handle new screenshot uploads
        if (isset($_FILES['screenshots']) && is_array($_FILES['screenshots']['tmp_name'])) {
            $files = $_FILES['screenshots'];
            
            // Find empty slots
            $emptySlots = [];
            for ($i = 0; $i < 5; $i++) {
                if (!$screenshot_paths[$i]) {
                    $emptySlots[] = $i;
                }
            }
            
            $uploadCount = 0;
            for ($i = 0; $i < count($files['tmp_name']) && $uploadCount < count($emptySlots); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    // Validate file type
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $files['tmp_name'][$i]);
                    finfo_close($finfo);
                    
                    if (!in_array($mime_type, ALLOWED_TYPES)) {
                        throw new Exception("Invalid file type for image " . ($i + 1) . ".");
                    }
                    
                    if ($files['size'][$i] > MAX_FILE_SIZE) {
                        throw new Exception("File size exceeds 5MB for image " . ($i + 1) . ".");
                    }
                    
                    $extension = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
                    $filename = uniqid('farming_', true) . '.' . $extension;
                    $destination = UPLOAD_DIR . $filename;
                    
                    if (!move_uploaded_file($files['tmp_name'][$i], $destination)) {
                        throw new Exception("Failed to upload screenshot " . ($i + 1) . ".");
                    }
                    
                    $screenshot_paths[$emptySlots[$uploadCount]] = 'uploads/' . $filename;
                    $uploadCount++;
                }
            }
        }

        // Update database
        $sql = "UPDATE farming_reports 
                SET account_id = :account_id,
                    level = :level,
                    combat_power = :combat_power,
                    start_time = :start_time,
                    end_time = :end_time,
                    kinah_earned = :kinah_earned,
                    time_played = :time_played,
                    note = :note,
                    screenshot_path = :screenshot_path,
                    screenshot_path_2 = :screenshot_path_2,
                    screenshot_path_3 = :screenshot_path_3,
                    screenshot_path_4 = :screenshot_path_4,
                    screenshot_path_5 = :screenshot_path_5,
                    delivered = :delivered,
                    paid = :paid
                WHERE id = :id";
        
        $stmt = $conn->prepare($sql);
        
        $stmt->execute([
            ':account_id' => $account_id,
            ':level' => $level,
            ':combat_power' => $combat_power,
            ':start_time' => $start_time,
            ':end_time' => $end_time,
            ':kinah_earned' => $kinah_earned,
            ':time_played' => $time_played,
            ':note' => $note,
            ':screenshot_path' => $screenshot_paths[0],
            ':screenshot_path_2' => $screenshot_paths[1],
            ':screenshot_path_3' => $screenshot_paths[2],
            ':screenshot_path_4' => $screenshot_paths[3],
            ':screenshot_path_5' => $screenshot_paths[4],
            ':delivered' => $delivered,
            ':paid' => $paid,
            ':id' => $id
        ]);
        
        $_SESSION['success'] = 'Report updated successfully!';
        header('Location: admin.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

// Fetch report data
$stmt = $conn->prepare("SELECT * FROM farming_reports WHERE id = ?");
$stmt->execute([$id]);
$report = $stmt->fetch();

if (!$report) {
    $_SESSION['error'] = 'Report not found.';
    header('Location: admin.php');
    exit;
}

// Get success/error messages
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Report - <?php echo htmlspecialchars($report['account_id']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Modern Navigation -->
        <nav class="modern-nav">
            <div class="nav-brand">
                <div class="brand-icon">✏️</div>
                <div>
                    <h1>Edit Report</h1>
                    <p class="nav-subtitle">Report #<?php echo $report['id']; ?> - <?php echo htmlspecialchars($report['account_id']); ?></p>
                </div>
            </div>
            <div class="nav-links">
                <a href="index.php" class="nav-link">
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

        <!-- Edit Form Card -->
        <div class="card">
            <h2>Edit Farming Report #<?php echo $report['id']; ?></h2>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="account_id">Account ID *</label>
                        <input type="text" id="account_id" name="account_id" required 
                               value="<?php echo htmlspecialchars($report['account_id']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="level">Level *</label>
                        <input type="number" id="level" name="level" required min="1" max="100" 
                               value="<?php echo $report['level']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="combat_power">Combat Power *</label>
                        <input type="number" id="combat_power" name="combat_power" required min="1" 
                               value="<?php echo $report['combat_power']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="start_time">Start Time *</label>
                        <input type="time" id="start_time" name="start_time" required 
                               value="<?php echo $report['start_time']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="end_time">End Time *</label>
                        <input type="time" id="end_time" name="end_time" required 
                               value="<?php echo $report['end_time']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="kinah_earned">Kinah Earned *</label>
                        <input type="number" id="kinah_earned" name="kinah_earned" required min="0" 
                               value="<?php echo $report['kinah_earned']; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="note">Notes (Optional)</label>
                    <textarea id="note" name="note"><?php echo htmlspecialchars($report['note']); ?></textarea>
                </div>

                <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="delivered" value="1" 
                                   <?php echo $report['delivered'] ? 'checked' : ''; ?>
                                   style="width: auto; height: 20px;">
                            <span>Delivered</span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="paid" value="1" 
                                   <?php echo $report['paid'] ? 'checked' : ''; ?>
                                   style="width: auto; height: 20px;">
                            <span>Paid</span>
                        </label>
                    </div>
                </div>

                <!-- Current Screenshots -->
                <?php 
                $current_screenshots = array_filter([
                    $report['screenshot_path'],
                    $report['screenshot_path_2'],
                    $report['screenshot_path_3'],
                    $report['screenshot_path_4'],
                    $report['screenshot_path_5']
                ]);
                
                if (count($current_screenshots) > 0): 
                ?>
                <div class="form-group">
                    <label>Current Screenshots (<?php echo count($current_screenshots); ?>/5)</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem; margin-top: 0.5rem;">
                        <?php 
                        $paths = [
                            $report['screenshot_path'],
                            $report['screenshot_path_2'],
                            $report['screenshot_path_3'],
                            $report['screenshot_path_4'],
                            $report['screenshot_path_5']
                        ];
                        
                        foreach ($paths as $index => $path): 
                            if ($path): 
                        ?>
                            <div class="edit-screenshot-item" style="position: relative; border: 2px solid var(--border); border-radius: 8px; overflow: hidden; transition: all 0.3s ease; cursor: pointer;"
                                 onclick="openEditLightbox(<?php echo $index; ?>)">
                                <img src="<?php echo htmlspecialchars($path); ?>" 
                                     style="width: 100%; height: 150px; object-fit: cover;"
                                     alt="Screenshot <?php echo $index + 1; ?>">
                                <div style="position: absolute; top: 8px; left: 8px; background: var(--primary); color: white; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;"><?php echo $index + 1; ?></div>
                                <label onclick="event.stopPropagation();" style="position: absolute; bottom: 8px; left: 8px; right: 8px; background: rgba(0,0,0,0.7); color: white; padding: 0.5rem; border-radius: 4px; display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem;">
                                    <input type="checkbox" name="delete_screenshots[]" value="<?php echo $index; ?>"
                                           style="width: auto; height: 16px;">
                                    <span>Delete</span>
                                </label>
                            </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    
                    <!-- Hidden data for lightbox -->
                    <div id="edit-screenshots-data" style="display: none;">
                        <?php echo json_encode(array_values(array_filter($paths))); ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Upload New Screenshots -->
                <div class="form-group">
                    <label>Upload New Screenshots (<?php echo count($current_screenshots); ?>/5 slots used)</label>
                    <?php if (count($current_screenshots) < 5): ?>
                    <div class="file-upload">
                        <input type="file" id="screenshots" name="screenshots[]" accept="image/*" multiple>
                        <label for="screenshots">
                            📸 Click to upload screenshots (<?php echo 5 - count($current_screenshots); ?> slots available)
                            <div style="font-size: 0.875rem; color: var(--gray); margin-top: 0.5rem;">
                                JPG, PNG, WebP (Max 5MB each)
                            </div>
                        </label>
                    </div>
                    <div id="preview-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 0.5rem; margin-top: 1rem;"></div>
                    <?php else: ?>
                    <div style="padding: 1rem; background: var(--light); border-radius: 8px; color: var(--gray); text-align: center;">
                        Maximum 5 screenshots reached. Delete existing screenshots to upload new ones.
                    </div>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                    <a href="admin.php" class="btn" style="background: var(--gray); color: white;">Cancel</a>
                </div>
            </form>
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
        let currentImages = [];
        let currentIndex = 0;

        function openEditLightbox(index) {
            const screenshotsData = document.getElementById('edit-screenshots-data');
            if (!screenshotsData) return;
            
            currentImages = JSON.parse(screenshotsData.textContent);
            
            // Map the index to the actual image position
            currentIndex = index;
            let actualIndex = 0;
            const paths = <?php echo json_encode($paths); ?>;
            for (let i = 0; i <= index; i++) {
                if (paths[i]) {
                    if (i < index) actualIndex++;
                }
            }
            currentIndex = actualIndex;
            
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

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            const lightbox = document.getElementById('lightbox');
            if (!lightbox.classList.contains('active')) return;
            
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowLeft') changeImage(-1);
            if (e.key === 'ArrowRight') changeImage(1);
        });

        // Close on background click
        document.getElementById('lightbox')?.addEventListener('click', function(e) {
            if (e.target === this) closeLightbox();
        });

        // Hover effect for screenshot items
        document.querySelectorAll('.edit-screenshot-item').forEach(item => {
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-4px)';
                this.style.boxShadow = '0 8px 16px rgba(0, 0, 0, 0.15)';
                this.style.borderColor = 'var(--primary)';
            });
            item.addEventListener('mouseleave', function() {
                this.style.transform = '';
                this.style.boxShadow = '';
                this.style.borderColor = 'var(--border)';
            });
        });

        // File upload preview with multiple images
        document.getElementById('screenshots')?.addEventListener('change', function(e) {
            const files = Array.from(e.target.files);
            const label = document.querySelector('.file-upload label');
            const previewContainer = document.getElementById('preview-container');
            const maxSlots = <?php echo 5 - count($current_screenshots); ?>;
            
            if (files.length > maxSlots) {
                alert(`Maximum ${maxSlots} more images can be uploaded. Only first ${maxSlots} will be used.`);
                const dt = new DataTransfer();
                files.slice(0, maxSlots).forEach(file => dt.items.add(file));
                e.target.files = dt.files;
            }
            
            const actualFiles = Array.from(e.target.files);
            
            if (actualFiles.length > 0) {
                label.innerHTML = `
                    ✓ ${actualFiles.length} new image${actualFiles.length > 1 ? 's' : ''} selected
                    <div style="font-size: 0.875rem; color: var(--success); margin-top: 0.5rem;">
                        Ready to upload
                    </div>
                `;
                
                // Show previews
                previewContainer.innerHTML = '';
                actualFiles.forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        const preview = document.createElement('div');
                        preview.style.cssText = 'position: relative; border: 2px solid var(--success); border-radius: 8px; overflow: hidden;';
                        preview.innerHTML = `
                            <img src="${event.target.result}" style="width: 100%; height: 100px; object-fit: cover;">
                            <div style="position: absolute; top: 4px; right: 4px; background: var(--success); color: white; width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: bold;">NEW</div>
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