<?php
defined('ABSPATH') || exit;

/**
 * One atomic claim per request and per topic. Only this class accesses
 * these non-autoloaded rows. Conditional writes protect a newer owner.
 */
final class TAICS_Generation_Guard {
    private $claims = [];

    public static function topic($topic) {
        $topic = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($topic)));
        return function_exists('mb_strtolower') ? mb_strtolower($topic, 'UTF-8') : strtolower($topic);
    }

    public function claim(array $parts, $retain = 0) {
        global $wpdb;
        $key = 'taics_guard_' . hash('sha256', wp_json_encode($parts));
        $token = (time() + 1800) . ':' . wp_generate_uuid4();
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(SUBSTRING_INDEX(option_value, ':', 1) AS UNSIGNED) < %d LIMIT 50",
            $wpdb->esc_like('taics_guard_') . '%', time()
        ));
        $created = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')", $key, $token
        ));
        if ($created !== 1) {
            $row = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", $key));
            if (!$row) {
                throw new RuntimeException('Unable to reserve generation. Check the database.');
            }
            $id = (int) (explode(':', $row)[2] ?? 0);
            if ($id) {
                throw new RuntimeException(sprintf('Duplicate prevented. Check article #%d (%s).', $id, get_post_status($id) ?: 'already processed'));
            }
            throw new RuntimeException('Generation already in progress. Wait for the current request to finish.');
        }
        $this->claims[$key] = [$token, $retain];
    }

    public function release($id = 0) {
        global $wpdb;
        foreach ($this->claims as $key => list($token, $retain)) {
            $where = ['option_name' => $key, 'option_value' => $token];
            if ($id && $retain) {
                $wpdb->update($wpdb->options, ['option_value' => (time() + $retain) . ':done:' . (int) $id], $where);
            } else {
                $wpdb->delete($wpdb->options, $where);
            }
        }
        $this->claims = [];
    }
}

// No prompts, API credentials or article content are stored in progress events.
final class TAICS_Generation_Progress {
    private static $key;
    private static $steps = [];

    public static function key($id) {
        return 'taics_steps_' . hash('sha256', get_current_user_id() . ':' . $id);
    }

    public static function start($id) {
        if ($id !== '') {
            self::$key = self::key($id);
            self::$steps = [];
            self::step('validate');
        }
    }

    public static function step($code) {
        if (self::$key) {
            self::$steps[] = $code;
            set_transient(self::$key, self::$steps, 600);
        }
    }

    public static function finish() {
        if (self::$key) {
            delete_transient(self::$key);
        }
        self::$key = null;
        return self::$steps;
    }
}
