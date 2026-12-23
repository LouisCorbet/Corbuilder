<?php
/** Permissions/nonce tests with a simulated WordPress API; no installed WordPress required. */
define( 'ABSPATH', __DIR__ );
$admin = true; $edit = true; $nonce = true; $internal = false; $checked = null;
$post = (object) array( 'ID'=>42, 'post_type'=>'page', 'post_status'=>'draft', 'post_password'=>'' );
function add_filter( ...$args ) {}
function add_action( ...$args ) {}
function get_post_meta( ...$args ) { global $internal; return $internal; }
function current_user_can( $cap, ...$args ) { global $admin, $edit; return $cap === 'edit_theme_options' ? $admin : $edit; }
function check_admin_referer( $action ) { global $nonce, $checked; $checked = $action; if ( ! $nonce ) { throw new Exception( 'nonce' ); } }
function get_post( $id ) { global $post; return $id === 42 ? $post : null; }
function wp_die( $message, $title, $args ) { throw new Exception( (string) $args['response'] ); }
require $argv[1] . '/inc/html-export.php';
$count = 0;
function expect( $condition, $message ) { global $count; $count++; if ( ! $condition ) { throw new Exception( $message ); } }
function fails( $code ) { try { corbuilder_html_export_check( 42 ); } catch ( Exception $e ) { expect( $e->getMessage() === $code, 'Unexpected failure: ' . $e->getMessage() ); return; } throw new Exception( 'Expected failure: ' . $code ); }
expect( corbuilder_html_export_check(42) === $post, 'Draft can export' );
expect( $checked === 'corbuilder_html_export_42', 'Nonce bound to requested page' );
expect( $post->post_status === 'draft', 'Export never publishes draft' );
foreach (array('publish','private','pending') as $status) { $post->post_status=$status; expect(corbuilder_html_export_allowed($post),$status); }
foreach (array('trash','auto-draft','inherit') as $status) { $post->post_status=$status; expect(!corbuilder_html_export_allowed($post),$status); }
$post->post_status='draft';
expect( ! corbuilder_html_export_allowed(null), 'Missing page refused' );
$post->post_type='post'; expect( ! corbuilder_html_export_allowed($post), 'Articles excluded' ); $post->post_type='page';
$admin=false; fails('403'); $admin=true;
$edit=false; fails('403'); $edit=true;
$internal=true; fails('403'); $internal=false;
$post->post_password='secret'; fails('400'); $post->post_password='';
$nonce=false; fails('nonce'); $nonce=true;
expect( $post->post_status === 'draft', 'All failures leave status unchanged' );
echo "$count permission assertions passed\n";
