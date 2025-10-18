<?php
// /fixitnow/app/models/Setting.php

class Setting {
    private $db;
    private static $settingsCache = null; // Cache settings to avoid multiple DB calls per request

    public function __construct() {
        if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(dirname(__DIR__))); }
        if (!class_exists('Database')) { require_once BASE_PATH . '/app/core/Database.php'; }
        $this->db = new Database;
    }

    /**
     * Load all settings into the static cache if not already loaded.
     */
    private static function loadSettings() {
        if (self::$settingsCache === null) {
            // Need a DB instance - this is slightly awkward for static methods
            // Option 1: Pass DB instance (better for testability)
            // Option 2: Create a temporary instance here (simpler for now)
             if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(dirname(__DIR__))); } // Ensure BASE_PATH
             if (!class_exists('Database')) { require_once BASE_PATH . '/app/core/Database.php'; }
             $tempDb = new Database(); // Create temporary instance
             $tempDb->query('SELECT SettingName, SettingValue FROM AppSettings');
             $results = $tempDb->resultSet();
             self::$settingsCache = [];
             foreach ($results as $row) {
                 self::$settingsCache[$row->SettingName] = $row->SettingValue;
             }
        }
    }

    /**
     * Get a specific setting by its name using the cache.
     * @param string $settingName The name of the setting.
     * @param mixed $default Default value if setting not found.
     * @return string|null The setting value or default.
     */
    public static function getSettingValue($settingName, $default = null) {
        self::loadSettings(); // Ensure settings are loaded
        return self::$settingsCache[$settingName] ?? $default;
    }

    /**
     * Check if maintenance mode is currently active based on settings cache.
     * @return bool True if active, false otherwise.
     */
    public static function isMaintenanceModeActive() {
        $mode = self::getSettingValue('maintenance_mode', '0'); // Default to '0' (off)
        return $mode === '1';
    }


    // --- Instance methods for Admin Settings Page ---

    /**
     * Get all application settings (for admin page).
     * @return array Associative array of settings (SettingName => SettingValue).
     */
    public function getAllSettings() {
        $this->db->query('SELECT SettingName, SettingValue FROM AppSettings');
        $results = $this->db->resultSet();
        $settings = [];
        foreach ($results as $row) {
            $settings[$row->SettingName] = $row->SettingValue;
        }
        // Update cache if fetched via instance method
        self::$settingsCache = $settings; 
        return $settings;
    }

    /**
     * Update a single setting or create it if it doesn't exist.
     * @param string $settingName The name of the setting.
     * @param string $settingValue The new value for the setting.
     * @return bool True on success, false on failure.
     */
    public function updateSetting($settingName, $settingValue) {
        $this->db->query('SELECT SettingID FROM AppSettings WHERE SettingName = :settingName');
        $this->db->bind(':settingName', $settingName);
        $row = $this->db->single();

        if ($row) {
            $this->db->query('UPDATE AppSettings SET SettingValue = :settingValue WHERE SettingName = :settingName');
        } else {
            $this->db->query('INSERT INTO AppSettings (SettingName, SettingValue) VALUES (:settingName, :settingValue)');
        }
        $this->db->bind(':settingName', $settingName);
        $this->db->bind(':settingValue', $settingValue);
        
        $success = $this->db->execute();
        if ($success) {
            // Clear cache on update
            self::$settingsCache = null; 
        }
        return $success;
    }

    /**
     * Update multiple settings at once.
     * @param array $settingsData Associative array (SettingName => SettingValue).
     * @return bool True if all updates were successful, false otherwise.
     */
    public function updateSettings(array $settingsData) {
        $this->db->beginTransaction();
        try {
            foreach ($settingsData as $name => $value) {
                if (!$this->updateSetting($name, $value)) { // updateSetting now clears cache
                    $this->db->cancelTransaction();
                    return false;
                }
            }
            $this->db->endTransaction();
            // Ensure cache is cleared after transaction
            self::$settingsCache = null; 
            return true;
        } catch (Exception $e) {
            $this->db->cancelTransaction();
            self::$settingsCache = null; // Clear cache on error too
            return false;
        }
    }
}
?>
