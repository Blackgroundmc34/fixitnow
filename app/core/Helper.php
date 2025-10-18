<?php
// /fixitnow/app/core/Helper.php

class Helper {

    /**
     * Sanitizes string input.
     * @param string $data The input string.
     * @return string The sanitized string.
     */
    public static function sanitize($data) {
        if ($data === null) return null; // Handle null input
        $data = trim((string)$data); // Ensure it's a string before trimming
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

    /**
     * Redirects to a given URL relative to URL_ROOT.
     * Ensures URL_ROOT is defined.
     * @param string $location The relative path (e.g., 'auth/login', 'faults/list').
     */
    public static function redirect($location) {
        if (!defined('URL_ROOT')) {
            // Fallback or error handling if URL_ROOT is not defined
            // This might happen if config.php isn't loaded first
            error_log("URL_ROOT not defined in Helper::redirect. Redirecting to /");
            header("Location: /"); // Redirect to site root as a fallback
            exit();
        }
        // Ensure leading/trailing slashes are handled consistently
        $location = trim($location, '/');
        header("Location: " . URL_ROOT . "/" . $location);
        exit();
    }

    /**
     * Sets or displays a flash message stored in the session.
     * @param string $name Name of the flash message key.
     * @param string $message The message content (if setting). Leave empty to display.
     * @param string $class Optional CSS class for styling (e.g., 'alert alert-success').
     */
    public static function flash($name = '', $message = '', $class = 'alert alert-info') {
        if (!empty($name)) {
            // Start session if not already started (essential for flash messages)
            if (session_status() == PHP_SESSION_NONE) {
                session_start();
            }
            
            // Set the flash message
            if (!empty($message) && empty($_SESSION[$name])) {
                // Remove any previous message with the same name
                unset($_SESSION[$name]);
                unset($_SESSION[$name . '_class']);
                // Set new message and class
                $_SESSION[$name] = $message;
                $_SESSION[$name . '_class'] = $class;
            } 
            // Display the flash message
            elseif (empty($message) && !empty($_SESSION[$name])) {
                $class = !empty($_SESSION[$name . '_class']) ? $_SESSION[$name . '_class'] : 'alert alert-info'; // Default class
                // Ensure the session value is treated as a string for echo
                $displayMessage = is_string($_SESSION[$name]) ? $_SESSION[$name] : ''; 
                echo '<div class="' . htmlspecialchars($class) . '" id="msg-flash">' . htmlspecialchars($displayMessage) . '</div>';
                // Clear the message after displaying
                unset($_SESSION[$name]);
                unset($_SESSION[$name . '_class']);
            }
        }
    }

    /**
     * Checks if a flash message is set without displaying/clearing it.
     * @param string $name Name of the flash message key.
     * @return bool True if the flash message exists, false otherwise.
     */
    public static function hasActiveFlash($name = '') {
         // Start session if not already started
         if (session_status() == PHP_SESSION_NONE) {
             session_start();
         }
         return !empty($name) && isset($_SESSION[$name]);
    }


    /**
     * Checks if a user is logged in by checking for 'user_id' in the session.
     * @return bool True if logged in, false otherwise.
     */
    public static function isLoggedIn() {
        // Start session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']);
    }

    /**
     * Checks if the logged-in user has a specific role or one of several roles.
     * @param string|array $role The role (string) or roles (array) to check for.
     * @return bool True if the user is logged in and has the required role, false otherwise.
     */
    public static function hasRole($role) {
        if (self::isLoggedIn() && isset($_SESSION['user_role'])) {
            if (is_array($role)) {
                // Check if the user's role is in the provided array of roles
                return in_array($_SESSION['user_role'], $role, true); // Use strict comparison
            } else {
                // Check if the user's role matches the provided single role string
                return $_SESSION['user_role'] === (string)$role; // Use strict comparison
            }
        }
        return false;
    }

    /**
     * Formats a date string using DateTime object.
     * @param string|null $dateString The date string to format.
     * @param string $format The desired output format (default: 'd M Y, H:i').
     * @return string The formatted date string or 'N/A'/'Invalid Date'.
     */
    public static function formatDate($dateString, $format = 'd M Y, H:i') { 
        if (empty($dateString) || $dateString === '0000-00-00 00:00:00' || $dateString === null) {
            return 'N/A';
        }
        try { 
            // Attempt to create DateTime object
            $date = new DateTime($dateString); 
            return $date->format($format); 
        } catch (Exception $e) { 
            // Log error if needed: error_log("Invalid date format in Helper::formatDate: " . $dateString);
            return 'Invalid Date'; // Return specific error for debugging
        }
    }

    /**
     * Generates a CSRF token and stores it in the session.
     * Call this in your forms.
     * @return string The generated CSRF token.
     */
    public static function generateCsrfToken() {
        // Start session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        // Generate token if it doesn't exist or is empty
        if (empty($_SESSION['csrf_token'])) {
            try {
                 $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } catch (Exception $e) {
                 // Handle error if random_bytes fails (highly unlikely)
                 error_log("Failed to generate CSRF token: " . $e->getMessage());
                 // Fallback to a less secure method if needed, but ideally fix the environment
                 $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true)); 
            }
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validates a CSRF token against the one stored in the session.
     * @param string|null $token The token from the form submission.
     * @return bool True if valid and matches session token, false otherwise.
     */
    public static function validateCsrfToken($token) {
        // Start session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        // Check if token is provided, session token exists, and they match securely
        if (!empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
            // Optionally, unset the token after successful validation for one-time use (more secure)
            // unset($_SESSION['csrf_token']); 
            return true;
        }
        return false;
    }

    /**
     * Converts a timestamp or date string into a relative "time ago" format.
     * @param string|int|null $time The timestamp or date string.
     * @return string The relative time string (e.g., "2 hours ago", "yesterday", "3 weeks ago").
     */
    public static function timeAgo($time) {
        if ($time === null) return 'N/A'; // Handle null input specifically

        // Attempt to convert input to a Unix timestamp
        $time = is_numeric($time) ? (int) $time : strtotime((string)$time); 
        
        // Check if conversion was successful
        if ($time === false || $time < 0) { // strtotime returns false on failure
             // error_log("Invalid time value provided to Helper::timeAgo: " . print_r($timeInput, true)); // Log original input if needed
             return 'Invalid time'; 
        }

        $currentTime = time();
        $timeDifference = $currentTime - $time;

        // Handle future dates (optional, depends on expected input)
        // if ($timeDifference < 0) { return 'in the future'; } 

        if ($timeDifference < 1) { return 'just now'; }

        $periods = [
            31536000 => 'year',   // 365 * 24 * 60 * 60
            2592000 => 'month',  // 30 * 24 * 60 * 60
            604800 => 'week',   // 7 * 24 * 60 * 60
            86400 => 'day',    // 24 * 60 * 60
            3600 => 'hour',   // 60 * 60
            60 => 'minute', // 60
            1 => 'second'
        ];
        $periodStrings = [ // Plural forms
            'year' => 'years',
            'month' => 'months',
            'week' => 'weeks',
            'day' => 'days',
            'hour' => 'hours',
            'minute' => 'minutes',
            'second' => 'seconds'
        ];

        foreach ($periods as $seconds => $unit) {
            $delta = $timeDifference / $seconds;
            if ($delta >= 1) {
                $count = round($delta);
                return $count . ' ' . ($count > 1 ? $periodStrings[$unit] : $unit) . ' ago';
            }
        }
        
        // Should technically not be reached if $timeDifference >= 1, but good as a fallback
        return 'just now'; 
    }
}
?>
