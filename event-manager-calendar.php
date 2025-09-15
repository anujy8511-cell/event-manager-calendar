<?php
/**
 * Plugin Name: Event Manager + Calendar
 * Plugin URI: https://github.com/anujy8511-cell/event-manager-calendar
 * Description: Lightweight Event Manager with FullCalendar integration. Adds an Event CPT, admin fields, REST API and a [emc_calendar] shortcode.
 * Version: 1.0.0
 * Author: Anuj Kumar
 * Author URI: https://github.com/anujy8511-cell
 * License: GPL2
 * Text Domain: event-manager-calendar
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class EMC_Event_Manager {
    public function __construct() {
        add_action('init', array($this, 'register_event_cpt'));
        add_action('add_meta_boxes', array($this, 'add_event_meta_box'));
        add_action('save_post', array($this, 'save_event_meta'));
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_shortcode('emc_calendar', array($this, 'render_calendar_shortcode'));
    }

    public function register_event_cpt() {
        $labels = array(
            'name' => 'Events',
            'singular_name' => 'Event',
            'menu_name' => 'Events',
            'name_admin_bar' => 'Event',
        );

        $args = array(
            'labels' => $labels,
            'public' => true,
            'has_archive' => true,
            'show_in_rest' => true,
            'supports' => array('title', 'editor', 'thumbnail'),
            'menu_position' => 5,
            'menu_icon' => 'dashicons-calendar',
        );

        register_post_type('emc_event', $args);
    }

        public function add_event_meta_box() {
        add_meta_box('emc_event_details', 'Event Details', array($this, 'render_event_meta_box'), 'emc_event', 'normal', 'high');
    }

    public function render_event_meta_box($post) {
        wp_nonce_field('emc_save_event', 'emc_event_nonce');

        $start = get_post_meta($post->ID, '_emc_start', true);
        $end   = get_post_meta($post->ID, '_emc_end', true);
        $location = get_post_meta($post->ID, '_emc_location', true);

        ?>
        <p>
            <label for="emc_start"><strong>Start (YYYY-MM-DD HH:MM)</strong></label><br>
            <input type="text" id="emc_start" name="emc_start" value="<?php echo esc_attr($start); ?>" style="width:100%;">
        </p>
        <p>
            <label for="emc_end"><strong>End (YYYY-MM-DD HH:MM)</strong></label><br>
            <input type="text" id="emc_end" name="emc_end" value="<?php echo esc_attr($end); ?>" style="width:100%;">
        </p>
        <p>
            <label for="emc_location"><strong>Location</strong></label><br>
            <input type="text" id="emc_location" name="emc_location" value="<?php echo esc_attr($location); ?>" style="width:100%;">
        </p>
        <p style="font-size:12px;color:#666">Use a MySQL-friendly datetime format like: <code>2025-09-20 14:00</code>. Time is optional.</p>
        <?php
    }

     public function save_event_meta($post_id) {
        if (!isset($_POST['emc_event_nonce']) || !wp_verify_nonce($_POST['emc_event_nonce'], 'emc_save_event')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (isset($_POST['post_type']) && 'emc_event' === $_POST['post_type']) {
            if (!current_user_can('edit_post', $post_id)) {
                return;
            }
        }

        if (isset($_POST['emc_start'])) {
            update_post_meta($post_id, '_emc_start', sanitize_text_field($_POST['emc_start']));
        }
        if (isset($_POST['emc_end'])) {
            update_post_meta($post_id, '_emc_end', sanitize_text_field($_POST['emc_end']));
        }
        if (isset($_POST['emc_location'])) {
            update_post_meta($post_id, '_emc_location', sanitize_text_field($_POST['emc_location']));
        }
    }
     public function register_rest_routes() {
        register_rest_route('emc/v1', '/events', array(
            'methods' => 'GET',
            'callback' => array($this, 'rest_get_events'),
            'permission_callback' => '__return_true',
        ));
    }
        public function rest_get_events($request) {
        $args = array(
            'post_type' => 'emc_event',
            'post_status' => 'publish',
            'numberposts' => -1,
        );

        $posts = get_posts($args);
        $data = array();

        foreach ($posts as $p) {
            $start = get_post_meta($p->ID, '_emc_start', true);
            $end   = get_post_meta($p->ID, '_emc_end', true);
            $location = get_post_meta($p->ID, '_emc_location', true);

            // Try to normalize datetimes — if only date given, that's fine for FullCalendar
            $data[] = array(
                'id' => $p->ID,
                'title' => get_the_title($p->ID),
                'start' => $start ? $start : get_the_date('Y-m-d', $p->ID),
                'end' => $end ? $end : '',
                'url' => get_permalink($p->ID),
                'location' => $location,
            );
        }

        return rest_ensure_response($data);
    }
        public function enqueue_frontend_assets() {
        // FullCalendar CSS & JS from CDN (stable versions)
        wp_enqueue_style('fullcalendar-css', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css');
        wp_enqueue_script('fullcalendar-js', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js', array('wp-element'), null, true);

        // Small front-end script to init calendar — only enqueue when shortcode present (we'll enqueue anyway; shortcode will render container)
        wp_register_script('emc-frontend', plugins_url('emc-frontend.js', __FILE__), array('fullcalendar-js', 'jquery'), null, true);

        // Localize rest URL
        wp_localize_script('emc-frontend', 'emc_settings', array(
            'rest_url' => esc_url_raw(rest_url('emc/v1/events')),
            'nonce' => wp_create_nonce('wp_rest'),
        ));

        wp_enqueue_script('emc-frontend');
    }
        public function render_calendar_shortcode($atts = array()) {
        $atts = shortcode_atts(array('height' => '650'), $atts, 'emc_calendar');

        // Output container and inline JS to init calendar (keeps plugin single-file). For production consider separate file.
        ob_start();
        ?>
        <div id="emc-calendar"></div>
        <style>#emc-calendar{max-width:1100px;margin:20px auto;padding:10px;border:1px solid #eee;border-radius:6px}</style>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof FullCalendar === 'undefined') return;
            var calendarEl = document.getElementById('emc-calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                height: '<?php echo esc_js($atts['height']); ?>',
                headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
                events: function(fetchInfo, successCallback, failureCallback) {
                    fetch(emc_settings.rest_url, {headers: {'X-WP-Nonce': emc_settings.nonce}})
                    .then(function(res){ return res.json(); })
                    .then(function(data){ successCallback(data); })
                    .catch(function(err){ failureCallback(err); });
                },
                eventClick: function(info) {
                    if (info.event.url) {
                        window.open(info.event.url, '_blank');
                        info.jsEvent.preventDefault();
                    }
                }
            });
            calendar.render();
        });
        </script>
        <?php
        return ob_get_clean();
    }
}

new EMC_Event_Manager();