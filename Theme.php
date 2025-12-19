<?php
/**
 * Theme Engine Class
 * Manages theme settings, CSS generation, and visual customization
 * Version: 2.0
 */

class Theme {
    private $pdo;
    private $settings = [];
    private $defaults = [
        // Branding
        'logo_light' => '',
        'logo_dark' => '',
        'favicon' => '',
        'invoice_logo' => '',
        'logo_width' => '150px',
        'logo_align' => 'left',
        
        // Dark Mode Colors (Default)
        'primary' => '#00e5ff',
        'secondary' => '#0099ff',
        'bg_body' => '#0b0f19',
        'bg_card' => '#151a27',
        'bg_input' => '#1f293a',
        'text_main' => '#ffffff',
        'text_muted' => '#94a3b8',
        'border' => '#2a3b55',
        
        // Light Mode Colors
        'light_primary' => '#0091ea',
        'light_bg_body' => '#f3f4f6',
        'light_bg_card' => '#ffffff',
        'light_bg_input' => '#f9fafb',
        'light_text_main' => '#111827',
        'light_text_muted' => '#6b7280',
        'light_border' => '#e5e7eb',
        
        // Typography
        'font_heading' => 'Rajdhani',
        'font_body' => 'Poppins',
        'font_size' => '16px',
        'line_height' => '1.6',
        
        // Layout
        'container_width' => '1200px',
        'border_radius' => '12px',
        'section_spacing' => '60px',
        'card_padding' => '25px',
        
        // Buttons
        'button_style' => 'rounded', // rounded, square, pill
        'button_size' => 'medium',
        'button_effect' => 'gradient',
        
        // Header
        'header_style' => 'fixed', // fixed, static
        'header_height' => '70px',
        
        // Homepage Sections
        'show_hero' => 'yes',
        'show_categories' => 'yes',
        'show_featured' => 'yes',
        'show_promo_banner' => 'yes',
        'show_new_arrivals' => 'yes',
        'show_trust_badges' => 'yes',
        
        // Theme Mode
        'default_mode' => 'dark',
        'allow_theme_switch' => 'yes',
        
        // Advanced
        'custom_css' => '',
        'google_fonts_url' => '',
    ];

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->loadSettings();
    }

    /**
     * Load all theme settings from database
     */
    private function loadSettings() {
        try {
            $stmt = $this->pdo->query("SELECT setting_key, setting_value FROM theme_settings");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            // Fail silently, use defaults
            error_log("Theme settings load failed: " . $e->getMessage());
        }
    }

    /**
     * Get a theme setting value
     * @param string $key Setting key
     * @param mixed $default Default value if not found
     * @return mixed Setting value
     */
    public function get($key, $default = null) {
        if (isset($this->settings[$key]) && $this->settings[$key] !== '') {
            return $this->settings[$key];
        }
        
        if ($default !== null) {
            return $default;
        }
        
        return isset($this->defaults[$key]) ? $this->defaults[$key] : '';
    }

    /**
     * Get logo path based on current theme mode
     * @param string $mode 'light' or 'dark'
     * @return string Logo file path
     */
    public function getLogo($mode = 'dark') {
        $key = ($mode === 'light') ? 'logo_light' : 'logo_dark';
        $logo = $this->get($key);
        
        if (!empty($logo) && file_exists('uploads/' . $logo)) {
            return 'uploads/' . $logo;
        }
        
        // Fallback to default
        return 'uploads/logo.png';
    }

    /**
     * Get favicon path
     * @return string Favicon file path
     */
    public function getFavicon() {
        $favicon = $this->get('favicon');
        
        if (!empty($favicon) && file_exists('uploads/' . $favicon)) {
            return 'uploads/' . $favicon;
        }
        
        return 'uploads/favicon.ico';
    }

    /**
     * Generate complete CSS from theme settings
     * @return string Generated CSS
     */
    public function renderCSS() {
        // Get all settings with fallback to defaults
        $primary = $this->get('primary');
        $secondary = $this->get('secondary');
        
        // Dark mode (default)
        $bg_body = $this->get('bg_body');
        $bg_card = $this->get('bg_card');
        $bg_input = $this->get('bg_input');
        $text_main = $this->get('text_main');
        $text_muted = $this->get('text_muted');
        $border = $this->get('border');
        
        // Light mode
        $light_primary = $this->get('light_primary');
        $light_bg_body = $this->get('light_bg_body');
        $light_bg_card = $this->get('light_bg_card');
        $light_bg_input = $this->get('light_bg_input');
        $light_text_main = $this->get('light_text_main');
        $light_text_muted = $this->get('light_text_muted');
        $light_border = $this->get('light_border');
        
        // Typography
        $font_heading = $this->get('font_heading');
        $font_body = $this->get('font_body');
        $font_size = $this->get('font_size');
        $line_height = $this->get('line_height');
        
        // Layout
        $container_width = $this->get('container_width');
        $border_radius = $this->get('border_radius');
        $section_spacing = $this->get('section_spacing');
        $card_padding = $this->get('card_padding');
        $logo_width = $this->get('logo_width');
        
        // Generate CSS
        $css = "
        /* Theme Engine Generated CSS */
        :root {
            /* Brand Colors */
            --primary: {$primary};
            --secondary: {$secondary};
            
            /* Dark Mode (Default) */
            --bg-body: {$bg_body};
            --bg-card: {$bg_card};
            --bg-input: {$bg_input};
            --text-main: {$text_main};
            --text-muted: {$text_muted};
            --border: {$border};
            
            /* Typography */
            --font-heading: '{$font_heading}', sans-serif;
            --font-body: '{$font_body}', sans-serif;
            --font-size-base: {$font_size};
            --line-height-base: {$line_height};
            
            /* Layout */
            --container-width: {$container_width};
            --border-radius: {$border_radius};
            --section-spacing: {$section_spacing};
            --card-padding: {$card_padding};
            --logo-width: {$logo_width};
            
            /* Computed Values */
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        /* Light Mode Override */
        [data-theme='light'] {
            --primary: {$light_primary};
            --bg-body: {$light_bg_body};
            --bg-card: {$light_bg_card};
            --bg-input: {$light_bg_input};
            --text-main: {$light_text_main};
            --text-muted: {$light_text_muted};
            --border: {$light_border};
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        
        /* Apply Typography */
        body {
            font-family: var(--font-body);
            font-size: var(--font-size-base);
            line-height: var(--line-height-base);
        }
        
        h1, h2, h3, h4, h5, h6, .font-heading {
            font-family: var(--font-heading);
        }
        
        /* Apply Layout */
        .container {
            max-width: var(--container-width);
        }
        
        /* Apply Border Radius */
        .product-card, .cart-card, .checkout-card, .btn, .form-control {
            border-radius: var(--border-radius);
        }
        ";
        
        // Add custom CSS if provided
        $custom_css = $this->get('custom_css');
        if (!empty($custom_css)) {
            $css .= "\n\n/* Custom CSS */\n" . $custom_css;
        }
        
        return $css;
    }

    /**
     * Generate Google Fonts import URL
     * @return string Google Fonts URL
     */
    public function getGoogleFontsURL() {
        $custom_url = $this->get('google_fonts_url');
        if (!empty($custom_url)) {
            return $custom_url;
        }
        
        // Auto-generate based on selected fonts
        $heading_font = $this->get('font_heading');
        $body_font = $this->get('font_body');
        
        $fonts = [];
        if (!empty($heading_font)) {
            $fonts[] = str_replace(' ', '+', $heading_font) . ':500,600,700,800';
        }
        if (!empty($body_font) && $body_font !== $heading_font) {
            $fonts[] = str_replace(' ', '+', $body_font) . ':300,400,500,600';
        }
        
        if (empty($fonts)) {
            return '';
        }
        
        return 'https://fonts.googleapis.com/css2?family=' . implode('&family=', $fonts) . '&display=swap';
    }

    /**
     * Check if a homepage section should be displayed
     * @param string $section Section name
     * @return bool
     */
    public function showSection($section) {
        $key = 'show_' . $section;
        return $this->get($key, 'yes') === 'yes';
    }

    /**
     * Save a theme setting
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @return bool Success status
     */
    public function save($key, $value) {
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO theme_settings (setting_key, setting_value) 
                 VALUES (?, ?) 
                 ON DUPLICATE KEY UPDATE setting_value = ?"
            );
            $stmt->execute([$key, $value, $value]);
            
            // Update internal cache
            $this->settings[$key] = $value;
            
            return true;
        } catch (Exception $e) {
            error_log("Failed to save theme setting {$key}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Reset theme to defaults
     * @return bool Success status
     */
    public function resetToDefaults() {
        try {
            $this->pdo->exec("TRUNCATE TABLE theme_settings");
            
            foreach ($this->defaults as $key => $value) {
                $this->save($key, $value);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Failed to reset theme: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Export theme settings as JSON
     * @return string JSON encoded settings
     */
    public function export() {
        return json_encode($this->settings, JSON_PRETTY_PRINT);
    }

    /**
     * Import theme settings from JSON
     * @param string $json JSON encoded settings
     * @return bool Success status
     */
    public function import($json) {
        try {
            $data = json_decode($json, true);
            
            if (!is_array($data)) {
                return false;
            }
            
            foreach ($data as $key => $value) {
                $this->save($key, $value);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Failed to import theme: " . $e->getMessage());
            return false;
        }
    }
}
?>