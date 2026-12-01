<?php
/* php tests/3.5.0/typography.php /path/to/corbuilder [fixture-directory] */
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message, $file, $line ) { throw new RuntimeException( "$message at $file:$line" ); } );
define( 'ABSPATH', '/' ); define( 'CORBUILDER_VERSION', '3.5.0' );
$theme = $argv[1]; $mods = array(); $preview = false; $enqueued = array();
function __( $s, $domain = '' ) { return $s; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function get_template_directory() { global $theme; return $theme; }
function get_template_directory_uri() { return 'https://theme.test'; }
function corbuilder_mod( $key ) { global $mods; return $mods[$key] ?? ( 'global_style' === $key ? 'classique' : '' ); }
function corbuilder_defaults() { return array( 'animation' => 'none' ); }
function corbuilder_get_animations() { return array(); }
function get_theme_mod( $key, $default = '' ) { global $mods; return $mods[$key] ?? $default; }
function get_theme_mods() { global $mods; return $mods; }
function esc_url_raw( $url ) { return $url; }
function is_customize_preview() { global $preview; return $preview; }
function wp_style_is( $handle, $status ) { return 'corbuilder-global-style' === $handle; }
function wp_enqueue_style( $handle, $url, $deps, $version ) { global $enqueued; $enqueued[$handle] = compact( 'url', 'deps', 'version' ); }
function wp_add_inline_style( $handle, $css ) { global $enqueued; $enqueued[$handle]['css'] = $css; }
class WP_Customize_Control {}
class WP_Customize_Setting {}
class TypographyDone extends Exception {}
class TestCustomizer {
 public $settings = array(); public $controls = array();
 function add_panel( ...$args ) {}
 function add_section( ...$args ) {}
 function add_setting( $id, $args ) { $this->settings[$id] = $args; }
 function add_control( $id, $args ) { $this->controls[$id] = $args; if ( 'animation' === $id ) { throw new TypographyDone(); } }
}
require $theme . '/inc/typography.php'; require $theme . '/inc/customizer.php';
$count = 0;
function check( $ok, $label ) { global $count; if ( ! $ok ) { throw new RuntimeException( 'FAIL: ' . $label ); } $count++; }
$expected = array(
 'classique' => array( 'h1'=>'system','h2'=>'system','h3'=>'system','paragraph'=>'system' ),
 'moderne' => array( 'h1'=>'poppins','h2'=>'poppins','h3'=>'poppins','paragraph'=>'poppins' ),
 'editorial' => array( 'h1'=>'playfair','h2'=>'playfair','h3'=>'playfair','paragraph'=>'system' ),
 'mixte' => array( 'h1'=>'playfair','h2'=>'playfair','h3'=>'poppins','paragraph'=>'poppins' ),
);
$fixtures = array();
foreach ( $expected as $style => $defaults ) {
 $mods = array( 'global_style' => $style );
 check( $defaults === corbuilder_selected_fonts(), 'legacy defaults ' . $style );
 $customizer = new TestCustomizer();
 try { corbuilder_customize_register( $customizer ); } catch ( TypographyDone $done ) {}
 check( ! isset( $customizer->controls['global_style'] ) && ! isset( $customizer->settings['global_style'] ), 'old chooser absent ' . $style );
 foreach ( $defaults as $type => $id ) {
  $control = $customizer->controls['font_'.$type]; $setting = $customizer->settings['font_'.$type];
  check( $setting['default'] === $id && 'select' === $control['type'] && 10 === count( $control['choices'] ), 'independent control ' . $style . '/' . $type );
  $clean = $setting['sanitize_callback']; check( $clean( '";url(https://evil.test)' ) === $id, 'invalid font rejected' );
  check( ! corbuilder_font_is_explicit( $type ), 'default does not become an explicit choice' );
 }
 $fixtures['legacy-'.$style] = array( 'legacy' => $style, 'css' => corbuilder_typography_css() );
}
$mods = array( 'global_style'=>'moderne', 'font_h1'=>'times', 'font_h2'=>'arial', 'font_h3'=>'courier', 'font_paragraph'=>'verdana' );
check( corbuilder_selected_fonts() === array( 'h1'=>'times','h2'=>'arial','h3'=>'courier','paragraph'=>'verdana' ), 'four choices independent' );
$fixtures['independent'] = array( 'legacy'=>'moderne', 'css'=>corbuilder_typography_css() );
check( false === strpos( corbuilder_typography_css(), '@font-face' ), 'system choices need no font download' );
foreach ( corbuilder_font_catalog() as $id => $font ) {
 $mods = array_fill_keys( array( 'font_h1','font_h2','font_h3','font_paragraph' ), $id );
 $css = corbuilder_typography_css();
 check( substr_count( $css, '@font-face' ) === count( $font['files'] ?? array() ), 'one declaration per weight ' . $id );
 foreach ( $font['files'] ?? array() as $file ) { check( is_file( $theme.'/'.$file ), 'local font exists: '.$file ); }
 $fixtures['font-'.$id] = array( 'legacy'=>'classique', 'css'=>$css, 'family'=>$font['family'] );
}
$mods = array( 'global_style'=>'editorial','font_h1'=>array('invalid'),'font_h2'=>'unknown','font_h3'=>'";bad{}' );
check( corbuilder_selected_fonts() === $expected['editorial'], 'invalid saved data uses legacy defaults' );
check( false === strpos( corbuilder_typography_css(), 'bad{}' ), 'saved values never become CSS source' );
$preview = true;
$wp_customize = new class { function get_setting( $key ) { return new class { function post_value( $default ) { return 'arial'; } }; } };
$mods = array(); check( corbuilder_font_is_explicit( 'h1' ), 'Customizer preview choice detected before save' );
$wp_customize = new class { function get_setting( $key ) { return new class { function post_value( $default ) { return $default; } }; } };
check( ! corbuilder_font_is_explicit( 'h1' ), 'unchanged preview retains legacy exceptions' );
$preview = false; $mods = array( 'font_h1'=>'poppins' );
corbuilder_enqueue_typography();
check( in_array( 'corbuilder-global-style', $enqueued['corbuilder-typography']['deps'], true ), 'font overrides load after legacy style' );
check( isset( $enqueued['corbuilder-typography']['css'] ), 'font CSS enqueued' );
if ( isset( $argv[2] ) ) { file_put_contents( $argv[2].'/typography-fixtures.json', json_encode( $fixtures ) ); }
echo "PASS: $count typography checks\n";
