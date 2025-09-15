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
    exit; // Exit if accessed directly
}

/**
 * Register Custom Post Type: Event
 */
function emc_register_event_cpt() {
    $labels = array(
        'name' => __( 'Events', 'event-manager-calendar' ),
        'singular_name' => __( 'Event', 'event-manager-calendar' ),
    );

    $args = array(
        'label'               => __( 'Events', 'event-manager-calendar' ),
        'public'              => true,
        'has_archive'         => true,
        'menu_icon'           => 'dashicons-calendar-alt',
        'supports'            => array( 'title', 'editor' ),
        'show_in_rest'        => true,
    );

    register_post_type( 'event', $args );
}
add_action( 'init', 'emc_register_event_cpt' );

/**
 * Add Meta Box for Event Details
 */
function emc_add_event_meta_box() {
    add_meta_box(
        'emc_event_details',
        __( 'Event Details', 'event-manager-calendar' ),
        'emc_event_meta_box_callback',
        'event',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'emc_add_event_meta_box' );

/**
 * Meta Box HTML
 */
function emc_event_meta_box_callback( $post ) {
    wp_nonce_field( 'emc_save_event', 'emc_event_nonce' );

    $start    = get_post_meta( $post->ID, '_emc_start', true );
    $end      = get_post_meta( $post->ID, '_emc_end', true );
    $location = get_post_meta( $post->ID, '_emc_location', true );
    ?>
    <p>
        <label for="emc_start"><?php _e( 'Start Date/Time:', 'event-manager-calendar' ); ?></label><br>
        <input type="datetime-local" id="emc_start" name="emc_start" value="<?php echo esc_attr( $start ); ?>">
    </p>
    <p>
        <label for="emc_end"><?php _e( 'End Date/Time:', 'event-manager-calendar' ); ?></label><br>
        <input type="datetime-local" id="emc_end" name="emc_end" value="<?php echo esc_attr( $end ); ?>">
    </p>
    <p>
        <label for="emc_location"><?php _e( 'Location:', 'event-manager-calendar' ); ?></label><br>
        <input type="text" id="emc_location" name="emc_location" value="<?php echo esc_attr( $location ); ?>" style="width:100%;">
    </p>
    <?php
}

/**
 * Save Event Details
 */
function emc_save_event_details( $post_id ) {
    if ( ! isset( $_POST['emc_event_nonce'] ) ) {
        return;
    }

    $nonce = wp_unslash( $_POST['emc_event_nonce'] );
    if ( ! wp_verify_nonce( $nonce, 'emc_save_event' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( isset( $_POST['emc_start'] ) ) {
        update_post_meta(
            $post_id,
            '_emc_start',
            sanitize_text_field( wp_unslash( $_POST['emc_start'] ) )
        );
    }

    if ( isset( $_POST['emc_end'] ) ) {
        update_post_meta(
            $post_id,
            '_emc_end',
            sanitize_text_field( wp_unslash( $_POST['emc_end'] ) )
        );
    }

    if ( isset( $_POST['emc_location'] ) ) {
        update_post_meta(
            $post_id,
            '_emc_location',
            sanitize_text_field( wp_unslash( $_POST['emc_location'] ) )
        );
    }
}
add_action( 'save_post_event', 'emc_save_event_details' );

/**
 * Register REST API for Events
 */
function emc_register_rest_routes() {
    register_rest_route( 'emc/v1', '/events', array(
        'methods'  => 'GET',
        'callback' => 'emc_get_events',
    ) );
}
add_action( 'rest_api_init', 'emc_register_rest_routes' );

function emc_get_events() {
    $events = get_posts( array(
        'post_type'      => 'event',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ) );

    $data = array();

    foreach ( $events as $event ) {
        $data[] = array(
            'title'    => get_the_title( $event->ID ),
            'start'    => get_post_meta( $event->ID, '_emc_start', true ),
            'end'      => get_post_meta( $event->ID, '_emc_end', true ),
            'location' => get_post_meta( $event->ID, '_emc_location', true ),
            'url'      => get_permalink( $event->ID ),
        );
    }

    return rest_ensure_response( $data );
}

/**
 * Enqueue Scripts (local copy of FullCalendar)
 */
function emc_enqueue_scripts() {
    wp_enqueue_script(
        'emc-fullcalendar',
        plugin_dir_url( __FILE__ ) . 'assets/js/fullcalendar.min.js',
        array( 'jquery' ),
        '6.1.15',
        true
    );

    wp_enqueue_script(
        'emc-main',
        plugin_dir_url( __FILE__ ) . 'assets/js/emc-main.js',
        array( 'jquery', 'emc-fullcalendar' ),
        '1.0',
        true
    );

    wp_localize_script( 'emc-main', 'emc_vars', array(
        'rest_url' => esc_url( rest_url( 'emc/v1/events' ) ),
    ) );
}
add_action( 'wp_enqueue_scripts', 'emc_enqueue_scripts' );

/**
 * Shortcode: [emc_calendar]
 */
function emc_calendar_shortcode() {
    return '<div id="emc-calendar"></div>';
}
add_shortcode( 'emc_calendar', 'emc_calendar_shortcode' );
