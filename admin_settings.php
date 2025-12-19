<?php
require 'config.php';
if (!isset($_SESSION['admin_logged_in'])) { header("Location: admin_login.php"); exit; }

// --- SAVE SETTINGS ---
if (isset($_POST['save_settings'])) {
    try {
        // Save text settings
        foreach ($_POST['settings'] as $key => $value) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $value, $value]);
        }
        
        // Handle File Uploads
        $uploadFields = ['site_logo', 'site_favicon'];
        foreach ($uploadFields as $field) {
            if (!empty($_FILES[$field]['name'])) {
                $ext = strtolower(pathinfo($_FILES[$field]["name"], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'ico', 'svg'];
                
                if (in_array($ext, $allowed)) {
                    $filename = $field . "_" . time() . "." . $ext;
                    if (move_uploaded_file($_FILES[$field]["tmp_name"], "uploads/" . $filename)) {
                        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                        $stmt->execute([$field, $filename, $filename]);
                    }
                }
            }
        }
        
        header("Location: admin_settings.php?status=saved");
        exit;
    } catch (Exception $e) {
        $error = "Failed to save settings: " . $e->getMessage();
    }
}

// Fetch Current Settings
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    $settings = [];
}

function getVal($key, $data, $default = '') {
    return isset($data[$key]) ? htmlspecialchars($data[$key]) : $default;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Website Settings | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=20.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0b0f19; color: white; display: flex; margin: 0; }
        .main-content { flex: 1; padding: 40px; overflow-y: auto; height: 100vh; }
        
        .settings-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid #2a3b55; }
        .settings-header h1 { margin: 0; font-size: 2rem; font-weight: 700; }
        
        .btn-save-main { background: linear-gradient(90deg, #00e5ff, #0099ff); color: #000; border: none; padding: 12px 30px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 1rem; display: flex; align-items: center; gap: 10px; }
        .btn-save-main:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0, 229, 255, 0.4); }
        
        .settings-grid { display: grid; grid-template-columns: 280px 1fr; gap: 40px; }
        
        /* Tabs */
        .settings-tabs { background: #151a27; border-radius: 12px; padding: 25px; border: 1px solid #2a3b55; position: sticky; top: 20px; height: fit-content; }
        .tab-btn { display: block; width: 100%; padding: 12px 15px; background: transparent; border: none; color: #94a3b8; text-align: left; cursor: pointer; border-radius: 8px; margin-bottom: 8px; transition: 0.2s; font-weight: 500; display: flex; align-items: center; gap: 12px; }
        .tab-btn:hover { background: rgba(0, 229, 255, 0.1); color: #00e5ff; }
        .tab-btn.active { background: rgba(0, 229, 255, 0.15); color: #00e5ff; border-left: 4px solid #00e5ff; }
        .tab-btn i { width: 20px; }
        
        /* Content */
        .settings-content { background: #151a27; border-radius: 12px; padding: 40px; border: 1px solid #2a3b55; }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; animation: fadeIn 0.3s; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .section-title { font-size: 1.5rem; margin-bottom: 30px; color: white; padding-bottom: 15px; border-bottom: 1px solid #2a3b55; display: flex; align-items: center; gap: 12px; }
        .section-title i { color: #00e5ff; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 30px; }
        .form-group { margin-bottom: 25px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-label { display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-input { width: 100%; background: #0b0f19; border: 1px solid #2a3b55; padding: 12px 15px; border-radius: 8px; color: white; outline: none; font-size: 0.95rem; transition: 0.3s; font-family: 'Inter', sans-serif; }
        .form-input:focus { border-color: #00e5ff; box-shadow: 0 0 0 3px rgba(0, 229, 255, 0.1); }
        .form-textarea { resize: vertical; min-height: 100px; font-family: 'Inter', sans-serif; }
        
        .info-box { background: rgba(0, 229, 255, 0.1); border: 1px solid #00e5ff; border-radius: 8px; padding: 15px; margin-bottom: 25px; display: flex; align-items: start; gap: 12px; }
        .info-box i { color: #00e5ff; margin-top: 2px; }
        .info-box p { margin: 0; color: #94a3b8; font-size: 0.9rem; line-height: 1.5; }
        
        .success-toast { position: fixed; top: 20px; right: 20px; background: #00c853; color: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0, 200, 83, 0.3); display: none; align-items: center; gap: 12px; z-index: 10000; animation: slideIn 0.3s; }
        .success-toast.show { display: flex; }
        @keyframes slideIn { from { transform: translateX(400px); } to { transform: translateX(0); } }
        
        @media (max-width: 1200px) {
            .settings-grid { grid-template-columns: 1fr; }
            .settings-tabs { position: relative; top: 0; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'admin_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="settings-header">
            <div>
                <h1>Website Settings</h1>
                <p style="color:#94a3b8; margin:5px 0 0 0;">General configuration and business information</p>
            </div>
            <button type="submit" form="settingsForm" class="btn-save-main">
                <i class="fa-solid fa-save"></i> Save All Changes
            </button>
        </div>
        
        <form id="settingsForm" method="POST" enctype="multipart/form-data">
            <div class="settings-grid">
                
                <!-- Tabs Navigation -->
                <div class="settings-tabs">
                    <button type="button" class="tab-btn active" onclick="openTab(event, 'general')">
                        <i class="fa-solid fa-globe"></i> General
                    </button>
                    <button type="button" class="tab-btn" onclick="openTab(event, 'contact')">
                        <i class="fa-solid fa-address-book"></i> Contact Info
                    </button>
                    <button type="button" class="tab-btn" onclick="openTab(event, 'business')">
                        <i class="fa-solid fa-store"></i> Business
                    </button>
                    <button type="button" class="tab-btn" onclick="openTab(event, 'payment')">
                        <i class="fa-solid fa-credit-card"></i> Payment & Shipping
                    </button>
                    <button type="button" class="tab-btn" onclick="openTab(event, 'social')">
                        <i class="fa-brands fa-facebook"></i> Social Media
                    </button>
                    <button type="button" class="tab-btn" onclick="openTab(event, 'footer')">
                        <i class="fa-solid fa-layer-group"></i> Footer
                    </button>
                </div>
                
                <!-- Tab Content -->
                <div class="settings-content">
                    
                    <!-- GENERAL TAB -->
                    <div id="general" class="tab-pane active">
                        <h2 class="section-title"><i class="fa-solid fa-globe"></i> General Information</h2>
                        
                        <div class="info-box">
                            <i class="fa-solid fa-circle-info"></i>
                            <p>These settings control your website's identity and appearance in search engines and browser tabs.</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Website Name</label>
                            <input type="text" name="settings[site_name]" class="form-input" value="<?= getVal('site_name', $settings, 'China Product Bazar') ?>" placeholder="China Product Bazar">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Website Tagline</label>
                            <input type="text" name="settings[site_tagline]" class="form-input" value="<?= getVal('site_tagline', $settings) ?>" placeholder="Your trusted source for authentic gadgets">
                        </div>
                        
                        <div class="form-group full">
                            <label class="form-label">Meta Description (SEO)</label>
                            <textarea name="settings[site_description]" class="form-input form-textarea" rows="3" placeholder="Brief description of your store (160 characters max)"><?= getVal('site_description', $settings) ?></textarea>
                            <small style="color:#94a3b8; display:block; margin-top:5px;">Appears in search engine results</small>
                        </div>
                        
                        <div class="form-group full">
                            <label class="form-label">Keywords (SEO)</label>
                            <input type="text" name="settings[site_keywords]" class="form-input" value="<?= getVal('site_keywords', $settings) ?>" placeholder="gadgets, electronics, china products, online shop">
                            <small style="color:#94a3b8; display:block; margin-top:5px;">Comma-separated keywords for SEO</small>
                        </div>
                    </div>
                    
                    <!-- CONTACT TAB -->
                    <div id="contact" class="tab-pane">
                        <h2 class="section-title"><i class="fa-solid fa-address-book"></i> Contact Information</h2>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Primary Phone</label>
                                <input type="text" name="settings[site_phone]" class="form-input" value="<?= getVal('site_phone', $settings, '+880 1874648952') ?>" placeholder="+880 1XXX-XXXXXX">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Support Email</label>
                                <input type="email" name="settings[site_email]" class="form-input" value="<?= getVal('site_email', $settings, 'support@chinaproductbazar.com') ?>" placeholder="support@example.com">
                            </div>
                        </div>
                        
                        <div class="form-group full">
                            <label class="form-label">Business Address</label>
                            <textarea name="settings[site_address]" class="form-input form-textarea" rows="3" placeholder="Full business address"><?= getVal('site_address', $settings, 'Dhaka, Bangladesh') ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">WhatsApp Number (Optional)</label>
                            <input type="text" name="settings[whatsapp_number]" class="form-input" value="<?= getVal('whatsapp_number', $settings) ?>" placeholder="+880 1XXX-XXXXXX">
                        </div>
                    </div>
                    
                    <!-- BUSINESS TAB -->
                    <div id="business" class="tab-pane">
                        <h2 class="section-title"><i class="fa-solid fa-store"></i> Business Details</h2>
                        
                        <div class="form-group">
                            <label class="form-label">Company Legal Name</label>
                            <input type="text" name="settings[company_name]" class="form-input" value="<?= getVal('company_name', $settings) ?>" placeholder="ABC Trading Ltd.">
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Business Registration Number</label>
                                <input type="text" name="settings[business_reg]" class="form-input" value="<?= getVal('business_reg', $settings) ?>" placeholder="REG-123456">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Tax/VAT Number</label>
                                <input type="text" name="settings[tax_number]" class="form-input" value="<?= getVal('tax_number', $settings) ?>" placeholder="VAT-123456">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Business Hours</label>
                            <input type="text" name="settings[business_hours]" class="form-input" value="<?= getVal('business_hours', $settings, 'Saturday - Thursday: 9 AM - 8 PM') ?>" placeholder="Mon-Fri: 9 AM - 6 PM">
                        </div>
                    </div>
                    
                    <!-- PAYMENT TAB -->
                    <div id="payment" class="tab-pane">
                        <h2 class="section-title"><i class="fa-solid fa-credit-card"></i> Payment & Shipping</h2>
                        
                        <div class="form-group">
                            <label class="form-label">Currency Symbol</label>
                            <input type="text" name="settings[currency]" class="form-input" value="<?= getVal('currency', $settings, '৳') ?>" placeholder="৳">
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Delivery Charge (Inside Dhaka)</label>
                                <input type="number" name="settings[delivery_charge_inside]" class="form-input" value="<?= getVal('delivery_charge_inside', $settings, '60') ?>" placeholder="60">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Delivery Charge (Outside Dhaka)</label>
                                <input type="number" name="settings[delivery_charge_outside]" class="form-input" value="<?= getVal('delivery_charge_outside', $settings, '120') ?>" placeholder="120">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Minimum Order Amount</label>
                            <input type="number" name="settings[min_order]" class="form-input" value="<?= getVal('min_order', $settings, '0') ?>" placeholder="0">
                            <small style="color:#94a3b8; display:block; margin-top:5px;">Set to 0 for no minimum</small>
                        </div>
                        
                        <div class="form-group full">
                            <label class="form-label">Accepted Payment Methods</label>
                            <textarea name="settings[payment_methods]" class="form-input form-textarea" rows="3" placeholder="Cash on Delivery, bKash, Nagad, Bank Transfer"><?= getVal('payment_methods', $settings, 'Cash on Delivery') ?></textarea>
                        </div>
                    </div>
                    
                    <!-- SOCIAL TAB -->
                    <div id="social" class="tab-pane">
                        <h2 class="section-title"><i class="fa-brands fa-facebook"></i> Social Media Links</h2>
                        
                        <div class="info-box">
                            <i class="fa-solid fa-circle-info"></i>
                            <p>Add full URLs to your social media profiles. These will appear in your website footer.</p>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label"><i class="fa-brands fa-facebook"></i> Facebook Page URL</label>
                            <input type="url" name="settings[social_facebook]" class="form-input" value="<?= getVal('social_facebook', $settings) ?>" placeholder="https://facebook.com/yourpage">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label"><i class="fa-brands fa-instagram"></i> Instagram Profile URL</label>
                            <input type="url" name="settings[social_instagram]" class="form-input" value="<?= getVal('social_instagram', $settings) ?>" placeholder="https://instagram.com/yourprofile">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label"><i class="fa-brands fa-youtube"></i> YouTube Channel URL</label>
                            <input type="url" name="settings[social_youtube]" class="form-input" value="<?= getVal('social_youtube', $settings) ?>" placeholder="https://youtube.com/@yourchannel">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label"><i class="fa-brands fa-twitter"></i> Twitter/X Profile URL</label>
                            <input type="url" name="settings[social_twitter]" class="form-input" value="<?= getVal('social_twitter', $settings) ?>" placeholder="https://twitter.com/yourhandle">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label"><i class="fa-brands fa-tiktok"></i> TikTok Profile URL</label>
                            <input type="url" name="settings[social_tiktok]" class="form-input" value="<?= getVal('social_tiktok', $settings) ?>" placeholder="https://tiktok.com/@yourprofile">
                        </div>
                    </div>
                    
                    <!-- FOOTER TAB -->
                    <div id="footer" class="tab-pane">
                        <h2 class="section-title"><i class="fa-solid fa-layer-group"></i> Footer Content</h2>
                        
                        <div class="form-group full">
                            <label class="form-label">About Text (Footer Column)</label>
                            <textarea name="settings[footer_about]" class="form-input form-textarea" rows="4" placeholder="Brief description of your business for the footer"><?= getVal('footer_about', $settings, 'Your trusted source for authentic gadgets. We import directly to ensure quality and the best price for you.') ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Copyright Text</label>
                            <input type="text" name="settings[footer_copyright]" class="form-input" value="<?= getVal('footer_copyright', $settings, 'China Product Bazar. All rights reserved.') ?>" placeholder="© 2025 Your Company. All rights reserved.">
                        </div>
                    </div>
                    
                </div>
            </div>
        </form>
    </div>
    
    <!-- Success Toast -->
    <div id="successToast" class="success-toast">
        <i class="fa-solid fa-circle-check"></i>
        <span>Settings saved successfully!</span>
    </div>
    
    <script>
        function openTab(evt, tabName) {
            document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            
            document.getElementById(tabName).classList.add('active');
            evt.currentTarget.classList.add('active');
        }
        
        // Show success toast
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('status') === 'saved') {
            const toast = document.getElementById('successToast');
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
                window.history.replaceState({}, document.title, window.location.pathname);
            }, 3000);
        }
    </script>
</body>
</html>