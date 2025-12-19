<?php
require 'config.php';
if (!isset($_SESSION['admin_logged_in'])) { header("Location: admin_login.php"); exit; }

// Initialize Theme Class
require_once 'Theme.php';
$theme = new Theme($pdo);

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_theme'])) {
    try {
        // Process all text settings
        if (isset($_POST['theme'])) {
            foreach ($_POST['theme'] as $key => $value) {
                $stmt = $pdo->prepare("INSERT INTO theme_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$key, $value, $value]);
            }
        }
        
        // Process file uploads
        $uploadFields = ['logo_light', 'logo_dark', 'favicon', 'invoice_logo'];
        foreach ($uploadFields as $field) {
            if (!empty($_FILES[$field]['name'])) {
                $ext = strtolower(pathinfo($_FILES[$field]["name"], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'ico', 'svg'];
                
                if (in_array($ext, $allowed)) {
                    $filename = $field . "_" . time() . "." . $ext;
                    
                    if (move_uploaded_file($_FILES[$field]["tmp_name"], "uploads/" . $filename)) {
                        // Delete old file if exists
                        $oldFile = $theme->get($field);
                        if ($oldFile && file_exists("uploads/" . $oldFile)) {
                            unlink("uploads/" . $oldFile);
                        }
                        
                        $stmt = $pdo->prepare("INSERT INTO theme_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                        $stmt->execute([$field, $filename, $filename]);
                    }
                }
            }
        }
        
        header("Location: admin_theme.php?status=saved");
        exit;
        
    } catch (Exception $e) {
        $error = "Failed to save theme settings: " . $e->getMessage();
    }
}

// Fetch current settings
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM theme_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    $settings = [];
}

// Helper function
function getThemeValue($key, $data, $default = '') {
    return isset($data[$key]) ? htmlspecialchars($data[$key]) : $default;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Theme Customization | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20.0">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0b0f19; color: white; display: flex; margin: 0; }
        .main-content { flex: 1; padding: 40px; overflow-y: auto; height: 100vh; }
        
        /* Header */
        .theme-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid #2a3b55; }
        .theme-header h1 { margin: 0; font-size: 2rem; font-weight: 700; }
        .btn-save-main { background: linear-gradient(90deg, #00e5ff, #0099ff); color: #000; border: none; padding: 12px 30px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 1rem; display: flex; align-items: center; gap: 10px; }
        .btn-save-main:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0, 229, 255, 0.4); }
        
        /* Layout Grid */
        .theme-layout { display: grid; grid-template-columns: 280px 1fr; gap: 40px; }
        
        /* Sidebar Navigation */
        .theme-sidebar { background: #151a27; border-radius: 12px; padding: 25px; border: 1px solid #2a3b55; position: sticky; top: 20px; height: fit-content; }
        .theme-nav-item { display: block; padding: 12px 15px; border-radius: 8px; margin-bottom: 8px; color: #94a3b8; transition: 0.2s; cursor: pointer; display: flex; align-items: center; gap: 12px; font-weight: 500; }
        .theme-nav-item:hover { background: rgba(0, 229, 255, 0.1); color: #00e5ff; }
        .theme-nav-item.active { background: rgba(0, 229, 255, 0.15); color: #00e5ff; border-left: 4px solid #00e5ff; }
        .theme-nav-item i { width: 20px; }
        
        /* Content Panels */
        .theme-content { background: #151a27; border-radius: 12px; padding: 40px; border: 1px solid #2a3b55; }
        .theme-panel { display: none; }
        .theme-panel.active { display: block; animation: fadeIn 0.3s; }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Section Styles */
        .section-title { font-size: 1.5rem; margin-bottom: 30px; color: white; padding-bottom: 15px; border-bottom: 1px solid #2a3b55; display: flex; align-items: center; gap: 12px; }
        .section-title i { color: #00e5ff; }
        
        /* Form Groups */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 30px; }
        .form-group { margin-bottom: 25px; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-label { display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-input { width: 100%; background: #0b0f19; border: 1px solid #2a3b55; padding: 12px 15px; border-radius: 8px; color: white; outline: none; font-size: 0.95rem; transition: 0.3s; font-family: 'Inter', sans-serif; }
        .form-input:focus { border-color: #00e5ff; box-shadow: 0 0 0 3px rgba(0, 229, 255, 0.1); }
        .form-input[type="color"] { padding: 5px; height: 60px; cursor: pointer; }
        .form-textarea { resize: vertical; min-height: 100px; font-family: 'Inter', sans-serif; }
        .form-select { width: 100%; background: #0b0f19; border: 1px solid #2a3b55; padding: 12px 15px; border-radius: 8px; color: white; outline: none; cursor: pointer; }
        
        /* Color Preview */
        .color-picker-wrapper { position: relative; }
        .color-preview { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); width: 30px; height: 30px; border-radius: 6px; border: 2px solid #2a3b55; pointer-events: none; }
        
        /* File Upload */
        .file-upload-box { background: #0b0f19; border: 2px dashed #2a3b55; border-radius: 8px; padding: 30px; text-align: center; cursor: pointer; transition: 0.3s; }
        .file-upload-box:hover { border-color: #00e5ff; background: rgba(0, 229, 255, 0.05); }
        .file-upload-box input { display: none; }
        .file-upload-box i { font-size: 2.5rem; color: #00e5ff; margin-bottom: 15px; }
        .file-upload-label { display: block; color: #94a3b8; font-size: 0.9rem; }
        .current-file { margin-top: 15px; padding: 15px; background: rgba(0, 229, 255, 0.1); border-radius: 8px; border: 1px solid #00e5ff; }
        .current-file img { max-height: 80px; margin: 10px auto; display: block; }
        
        /* Typography Section */
        .font-preview { background: #0b0f19; padding: 20px; border-radius: 8px; margin-top: 15px; border: 1px solid #2a3b55; }
        .font-preview h2 { margin: 0 0 10px 0; }
        .font-preview p { margin: 0; color: #94a3b8; }
        
        /* Info Box */
        .info-box { background: rgba(0, 229, 255, 0.1); border: 1px solid #00e5ff; border-radius: 8px; padding: 15px; margin-bottom: 25px; display: flex; align-items: start; gap: 12px; }
        .info-box i { color: #00e5ff; margin-top: 2px; }
        .info-box p { margin: 0; color: #94a3b8; font-size: 0.9rem; line-height: 1.5; }
        
        /* Success Toast */
        .success-toast { position: fixed; top: 20px; right: 20px; background: #00c853; color: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0, 200, 83, 0.3); display: none; align-items: center; gap: 12px; z-index: 10000; animation: slideIn 0.3s; }
        .success-toast.show { display: flex; }
        @keyframes slideIn { from { transform: translateX(400px); } to { transform: translateX(0); } }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .theme-layout { grid-template-columns: 1fr; }
            .theme-sidebar { position: relative; top: 0; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="theme-header">
            <div>
                <h1>Theme Customization</h1>
                <p style="color:#94a3b8; margin:5px 0 0 0;">Complete visual control of your website</p>
            </div>
            <button type="submit" form="themeForm" class="btn-save-main">
                <i class="fa-solid fa-save"></i> Save All Changes
            </button>
        </div>
        
        <form id="themeForm" method="POST" enctype="multipart/form-data">
            <div class="theme-layout">
                
                <!-- Sidebar Navigation -->
                <div class="theme-sidebar">
                    <div class="theme-nav-item active" onclick="switchPanel('branding')">
                        <i class="fa-solid fa-star"></i> Branding & Logos
                    </div>
                    <div class="theme-nav-item" onclick="switchPanel('colors')">
                        <i class="fa-solid fa-palette"></i> Colors
                    </div>
                    <div class="theme-nav-item" onclick="switchPanel('typography')">
                        <i class="fa-solid fa-font"></i> Typography
                    </div>
                    <div class="theme-nav-item" onclick="switchPanel('layout')">
                        <i class="fa-solid fa-layer-group"></i> Layout & Spacing
                    </div>
                    <div class="theme-nav-item" onclick="switchPanel('buttons')">
                        <i class="fa-solid fa-square-check"></i> Buttons & UI
                    </div>
                    <div class="theme-nav-item" onclick="switchPanel('homepage')">
                        <i class="fa-solid fa-house"></i> Homepage Sections
                    </div>
                    <div class="theme-nav-item" onclick="switchPanel('advanced')">
                        <i class="fa-solid fa-gear"></i> Advanced
                    </div>
                </div>
                
                <!-- Content Area -->
                <div class="theme-content">
                    
                    <!-- BRANDING PANEL -->
                    <div id="branding" class="theme-panel active">
                        <h2 class="section-title"><i class="fa-solid fa-star"></i> Branding & Identity</h2>
                        
                        <div class="info-box">
                            <i class="fa-solid fa-circle-info"></i>
                            <p>Your logos will be used across the website header, footer, invoices, and emails. Upload separate versions for light and dark modes for optimal visibility.</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Light Mode Logo</label>
                            <div class="file-upload-box" onclick="document.getElementById('logo_light').click()">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                <div class="file-upload-label">Click to upload or drag and drop</div>
                                <small style="color:#94a3b8;">PNG, JPG, SVG (Max 2MB)</small>
                                <input type="file" id="logo_light" name="logo_light" accept="image/*">
                            </div>
                            <?php if (!empty($settings['logo_light'])): ?>
                                <div class="current-file">
                                    <img src="uploads/<?= htmlspecialchars($settings['logo_light']) ?>" alt="Current Logo">
                                    <small style="color:#94a3b8;">Current: <?= htmlspecialchars($settings['logo_light']) ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Dark Mode Logo</label>
                            <div class="file-upload-box" onclick="document.getElementById('logo_dark').click()">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                <div class="file-upload-label">Click to upload or drag and drop</div>
                                <small style="color:#94a3b8;">PNG, JPG, SVG (Max 2MB)</small>
                                <input type="file" id="logo_dark" name="logo_dark" accept="image/*">
                            </div>
                            <?php if (!empty($settings['logo_dark'])): ?>
                                <div class="current-file">
                                    <img src="uploads/<?= htmlspecialchars($settings['logo_dark']) ?>" alt="Current Logo">
                                    <small style="color:#94a3b8;">Current: <?= htmlspecialchars($settings['logo_dark']) ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Favicon</label>
                                <div class="file-upload-box" onclick="document.getElementById('favicon').click()">
                                    <i class="fa-solid fa-image"></i>
                                    <div class="file-upload-label">Upload Favicon</div>
                                    <small style="color:#94a3b8;">ICO, PNG (16x16 or 32x32)</small>
                                    <input type="file" id="favicon" name="favicon" accept=".ico,.png">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Invoice Logo</label>
                                <div class="file-upload-box" onclick="document.getElementById('invoice_logo').click()">
                                    <i class="fa-solid fa-file-invoice"></i>
                                    <div class="file-upload-label">Upload Invoice Logo</div>
                                    <small style="color:#94a3b8;">PNG, JPG (High Resolution)</small>
                                    <input type="file" id="invoice_logo" name="invoice_logo" accept="image/*">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Logo Width (Header)</label>
                                <input type="text" name="theme[logo_width]" class="form-input" value="<?= getThemeValue('logo_width', $settings, '150px') ?>" placeholder="e.g., 150px or 200px">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Logo Alignment</label>
                                <select name="theme[logo_align]" class="form-select">
                                    <option value="left" <?= getThemeValue('logo_align', $settings) == 'left' ? 'selected' : '' ?>>Left</option>
                                    <option value="center" <?= getThemeValue('logo_align', $settings) == 'center' ? 'selected' : '' ?>>Center</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- COLORS PANEL -->
                    <div id="colors" class="theme-panel">
                        <h2 class="section-title"><i class="fa-solid fa-palette"></i> Global Color System</h2>
                        
                        <div class="info-box">
                            <i class="fa-solid fa-circle-info"></i>
                            <p>These colors control the entire website appearance. Changes apply globally to all pages, buttons, links, and UI elements. Both light and dark mode themes are supported.</p>
                        </div>
                        
                        <h3 style="color:#00e5ff; margin-bottom:20px; font-size:1.1rem;">Dark Mode Colors (Default)</h3>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Primary Color</label>
                                <input type="color" name="theme[primary]" class="form-input" value="<?= getThemeValue('primary', $settings, '#00e5ff') ?>">
                                <small style="color:#94a3b8; display:block; margin-top:5px;">Used for buttons, links, highlights</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Secondary/Accent Color</label>
                                <input type="color" name="theme[secondary]" class="form-input" value="<?= getThemeValue('secondary', $settings, '#0099ff') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Background Body</label>
                                <input type="color" name="theme[bg_body]" class="form-input" value="<?= getThemeValue('bg_body', $settings, '#0b0f19') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Background Card/Panel</label>
                                <input type="color" name="theme[bg_card]" class="form-input" value="<?= getThemeValue('bg_card', $settings, '#151a27') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Text Main Color</label>
                                <input type="color" name="theme[text_main]" class="form-input" value="<?= getThemeValue('text_main', $settings, '#ffffff') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Text Muted/Secondary</label>
                                <input type="color" name="theme[text_muted]" class="form-input" value="<?= getThemeValue('text_muted', $settings, '#94a3b8') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Border Color</label>
                                <input type="color" name="theme[border]" class="form-input" value="<?= getThemeValue('border', $settings, '#2a3b55') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Input Background</label>
                                <input type="color" name="theme[bg_input]" class="form-input" value="<?= getThemeValue('bg_input', $settings, '#1f293a') ?>">
                            </div>
                        </div>
                        
                        <hr style="border:none; border-top:1px solid #2a3b55; margin:40px 0;">
                        
                        <h3 style="color:#94a3b8; margin-bottom:20px; font-size:1.1rem;">Light Mode Colors (Optional)</h3>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Primary Color (Light)</label>
                                <input type="color" name="theme[light_primary]" class="form-input" value="<?= getThemeValue('light_primary', $settings, '#0091ea') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Background Body (Light)</label>
                                <input type="color" name="theme[light_bg_body]" class="form-input" value="<?= getThemeValue('light_bg_body', $settings, '#f3f4f6') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Background Card (Light)</label>
                                <input type="color" name="theme[light_bg_card]" class="form-input" value="<?= getThemeValue('light_bg_card', $settings, '#ffffff') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Text Main (Light)</label>
                                <input type="color" name="theme[light_text_main]" class="form-input" value="<?= getThemeValue('light_text_main', $settings, '#111827') ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Default Theme Mode</label>
                            <select name="theme[default_mode]" class="form-select">
                                <option value="dark" <?= getThemeValue('default_mode', $settings, 'dark') == 'dark' ? 'selected' : '' ?>>Dark Mode (Default)</option>
                                <option value="light" <?= getThemeValue('default_mode', $settings) == 'light' ? 'selected' : '' ?>>Light Mode</option>
                                <option value="system" <?= getThemeValue('default_mode', $settings) == 'system' ? 'selected' : '' ?>>System Preference</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- TYPOGRAPHY PANEL -->
                    <div id="typography" class="theme-panel">
                        <h2 class="section-title"><i class="fa-solid fa-font"></i> Typography System</h2>
                        
                        <div class="info-box">
                            <i class="fa-solid fa-circle-info"></i>
                            <p>Choose fonts from Google Fonts. Enter the exact font name (e.g., "Poppins", "Roboto", "Montserrat"). Changes apply to all text across the website.</p>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Heading Font</label>
                                <input type="text" name="theme[font_heading]" class="form-input" value="<?= getThemeValue('font_heading', $settings, 'Rajdhani') ?>" placeholder="e.g., Rajdhani">
                                <small style="color:#94a3b8; display:block; margin-top:5px;">Used for titles, headings, prices</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Body Font</label>
                                <input type="text" name="theme[font_body]" class="form-input" value="<?= getThemeValue('font_body', $settings, 'Poppins') ?>" placeholder="e.g., Poppins">
                                <small style="color:#94a3b8; display:block; margin-top:5px;">Used for paragraphs, descriptions, buttons</small>
                            </div>
                        </div>
                        
                        <div class="font-preview" style="font-family: '<?= getThemeValue('font_heading', $settings, 'Rajdhani') ?>', sans-serif;">
                            <h2>Heading Font Preview</h2>
                            <p style="font-family: '<?= getThemeValue('font_body', $settings, 'Poppins') ?>', sans-serif;">This is how your body text will appear across the website. Make sure it's readable and matches your brand identity.</p>
                        </div>
                        
                        <div class="form-grid" style="margin-top:30px;">
                            <div class="form-group">
                                <label class="form-label">Base Font Size</label>
                                <select name="theme[font_size]" class="form-select">
                                    <option value="14px" <?= getThemeValue('font_size', $settings) == '14px' ? 'selected' : '' ?>>Small (14px)</option>
                                    <option value="16px" <?= getThemeValue('font_size', $settings, '16px') == '16px' ? 'selected' : '' ?>>Medium (16px) - Default</option>
                                    <option value="18px" <?= getThemeValue('font_size', $settings) == '18px' ? 'selected' : '' ?>>Large (18px)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Line Height</label>
                                <select name="theme[line_height]" class="form-select">
                                    <option value="1.4" <?= getThemeValue('line_height', $settings) == '1.4' ? 'selected' : '' ?>>Tight (1.4)</option>
                                    <option value="1.6" <?= getThemeValue('line_height', $settings, '1.6') == '1.6' ? 'selected' : '' ?>>Normal (1.6) - Default</option>
                                    <option value="1.8" <?= getThemeValue('line_height', $settings) == '1.8' ? 'selected' : '' ?>>Relaxed (1.8)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- LAYOUT PANEL -->
                    <div id="layout" class="theme-panel">
                        <h2 class="section-title"><i class="fa-solid fa-layer-group"></i> Layout & Spacing</h2>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Container Max Width</label>
                                <input type="text" name="theme[container_width]" class="form-input" value="<?= getThemeValue('container_width', $settings, '1200px') ?>" placeholder="e.g., 1200px">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Border Radius Style</label>
                                <select name="theme[border_radius]" class="form-select">
                                    <option value="0px" <?= getThemeValue('border_radius', $settings) == '0px' ? 'selected' : '' ?>>Sharp Corners (0px)</option>
                                    <option value="8px" <?= getThemeValue('border_radius', $settings, '8px') == '8px' ? 'selected' : '' ?>>Standard (8px)</option>
                                    <option value="12px" <?= getThemeValue('border_radius', $settings) == '12px' ? 'selected' : '' ?>>Rounded (12px)</option>
                                    <option value="20px" <?= getThemeValue('border_radius', $settings) == '20px' ? 'selected' : '' ?>>Very Rounded (20px)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Section Spacing</label>
                                <select name="theme[section_spacing]" class="form-select">
                                    <option value="40px" <?= getThemeValue('section_spacing', $settings) == '40px' ? 'selected' : '' ?>>Compact (40px)</option>
                                    <option value="60px" <?= getThemeValue('section_spacing', $settings, '60px') == '60px' ? 'selected' : '' ?>>Standard (60px)</option>
                                    <option value="