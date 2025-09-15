<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
exit;
}


// Remove event meta
global $wpdb;
$wpdb->query("DELETE FROM $wpdb->postmeta WHERE meta_key IN ('_emc_start','_emc_end','_emc_location')");


// Optionally delete events — commented out by default to avoid accidental data loss
// $events = get_posts(array('post_type'=>'emc_event','numberposts'=>-1,'post_status'=>'any'));
// foreach($events as $e){ wp_delete_post($e->ID, true); }