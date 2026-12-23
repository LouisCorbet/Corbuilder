<?php
/** Focused behavior tests with simulated WordPress storage; no real site is modified. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );
define( 'CORBUILDER_SEO_META', '_corbuilder_seo' );
define( 'CORBUILDER_SEO_NOINDEX_META', '_corbuilder_noindex' );
class WP_Error {
 public $message; public $data;
 function __construct( $code, $message, $data ) { $this->message=$message; $this->data=$data; }
}
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function absint( $v ) { return abs( (int) $v ); }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function sanitize_text_field( $v ) { return trim( strip_tags( $v ) ); }
function sanitize_title( $v ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $v ) ), '-' ); }
function wp_slash( $v ) { return is_array( $v ) ? array_map( 'wp_slash', $v ) : ( is_string( $v ) ? addslashes( $v ) : $v ); }
function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : ( is_string( $v ) ? stripslashes( $v ) : $v ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
$posts=array(); $meta=array(); $mods=array(); $sections=array(); $permissions=true; $insert_error=false; $count=0;
function current_user_can( ...$args ) { global $permissions; return $permissions; }
function get_post( $id ) { global $posts; return $posts[$id] ?? null; }
function get_post_meta( $id, $key, $single=true ) { global $meta; return $meta[$id][$key] ?? ''; }
function metadata_exists( $type, $id, $key ) { global $meta; return array_key_exists( $key, $meta[$id] ?? array() ); }
function update_post_meta( $id, $key, $value ) { global $meta; $meta[$id][$key]=wp_unslash( $value ); }
function get_theme_mod( $key, $default='' ) { global $mods; return $mods[$key] ?? $default; }
function set_theme_mod( $key, $value ) { global $mods; $mods[$key]=$value; }
function corbuilder_get_page_sections( $id ) { global $sections; return $sections[$id] ?? array(); }
function wp_insert_post( $post, $error=false ) {
 global $posts, $insert_error;
 if ( $insert_error ) { return new WP_Error( 'insert', 'Insert failed', array( 'status'=>500 ) ); }
 $id=count($posts)+100; $post=wp_unslash($post); $post['ID']=$id; $posts[$id]=(object)$post; return $id;
}
function get_posts( $args ) {
 global $meta;
 foreach ( $meta as $id=>$data ) { if ( ($data[$args['meta_key']] ?? null) === $args['meta_value'] ) { return array($id); } }
 return array();
}
function get_page_by_path( $path, ...$args ) { global $posts; foreach ( $posts as $post ) { if ( $post->post_name === $path ) { return $post; } } return null; }
function get_post_types( ...$args ) { return array(); }
function get_taxonomies( ...$args ) { return array(); }
function get_option( $key, $default=false ) { return $default; }
function url_to_postid( $url ) { return 0; }
function home_url( $path ) { return 'https://example.test'.$path; }
function admin_url( $path ) { return 'https://example.test/wp-admin/'.$path; }
function add_query_arg( $args, $url ) { return $url.'?'.http_build_query($args); }
function corbuilder_page_preview_url( $post ) { return 'https://example.test/?page_id='.$post->ID.'&preview=true'; }
function same( $expected, $actual, $message ) { global $count; $count++; if ( $expected !== $actual ) { throw new RuntimeException( $message.': '.var_export($actual,true) ); } }
require $argv[1].'/inc/page-series.php';
$posts[1]=(object)array('ID'=>1,'post_type'=>'page','post_status'=>'publish','post_title'=>'Accueil','post_name'=>'accueil','post_content'=>'<p>L\'accueil \\ texte</p>','post_excerpt'=>'Extrait','menu_order'=>2,'post_parent'=>9,'comment_status'=>'closed','ping_status'=>'closed','post_password'=>'secret');
$sections[1]=array(array('id'=>'main','type'=>'paragraph','data'=>array('title'=>'Accueil','text'=>'<p>Contenu</p>')));
$mods['corbuilder_p1_panel']='{"type":"text","data":{"text":"Panneau"}}';
$meta[1]=array('_thumbnail_id'=>5,'_wp_page_template'=>'default','_corbuilder_seo'=>array('title'=>"L'accueil",'description'=>'Chemin \\ test'),'_corbuilder_noindex'=>1,'_cb_path'=>'ancienne-url','_edit_lock'=>'locked','plugin_private'=>'private');
$before=serialize(array($posts[1],$meta[1],$mods,$sections));
$r=corbuilder_series_duplicate_page(array('source'=>1)); $id=$r['id'];
same('draft',$posts[$id]->post_status,'copy is always draft');
same('Accueil (copie)',$posts[$id]->post_title,'default title');
same('accueil-copie',$posts[$id]->post_name,'automatic slug');
same($posts[1]->post_content,$posts[$id]->post_content,'native content and backslashes preserved');
same('secret',$posts[$id]->post_password,'password protection preserved');
same($sections[1],json_decode($mods['corbuilder_p'.$id.'_sections'],true),'sections frozen into independent settings');
same($mods['corbuilder_p1_panel'],$mods['corbuilder_p'.$id.'_panel'],'panel preserved');
foreach(array('_thumbnail_id','_wp_page_template','_corbuilder_seo','_corbuilder_noindex') as $key) { same($meta[1][$key],$meta[$id][$key],$key.' preserved'); }
same(false,isset($meta[$id]['_cb_path']),'old custom route omitted');
same(false,isset($meta[$id]['_edit_lock']),'edit lock omitted');
same(false,isset($meta[$id]['plugin_private']),'unrelated plugin metadata omitted');
same($before,serialize(array($posts[1],$meta[1],array_intersect_key($mods,array('corbuilder_p1_panel'=>true)),$sections)),'source unchanged');
same(true,false!==strpos($r['edit'],'corbuilder_page_'.$id),'composer targets new page');
$r2=corbuilder_series_duplicate_page(array('source'=>1)); same('accueil-copie-2',$posts[$r2['id']]->post_name,'repeated duplication gets unique URL');
$meta[900]=array('_cb_old_path'=>'nouvelle-page');
$r3=corbuilder_series_duplicate_page(array('source'=>1,'title'=>'Nouvelle page')); same('nouvelle-page-2',$posts[$r3['id']]->post_name,'historical series URL reserved');
$r4=corbuilder_series_duplicate_page(array('source'=>1,'title'=>'Page perso','slug'=>'mon-url')); same('mon-url',$posts[$r4['id']]->post_name,'explicit URL used');
same(400,corbuilder_series_duplicate_page(array('source'=>1,'slug'=>'mon-url'))->data['status'],'explicit URL collision rejected');
same(400,corbuilder_series_duplicate_page(array('source'=>1,'title'=>''))->data['status'],'empty title rejected');
same(404,corbuilder_series_duplicate_page(array('source'=>9999))->data['status'],'missing source rejected');
$permissions=false; same(403,corbuilder_series_duplicate_page(array('source'=>1))->data['status'],'source permission checked'); $permissions=true;
foreach(array('trash','auto-draft') as $status) { $posts[1]->post_status=$status; same(403,corbuilder_series_duplicate_page(array('source'=>1))->data['status'],$status.' rejected'); } $posts[1]->post_status='publish';
$posts[1]->post_type='post'; same(403,corbuilder_series_duplicate_page(array('source'=>1))->data['status'],'non-page rejected'); $posts[1]->post_type='page';
$meta[1]['_cb_preview_series']=8; same(403,corbuilder_series_duplicate_page(array('source'=>1))->data['status'],'internal model preview rejected'); unset($meta[1]['_cb_preview_series']);
$meta[1]['_cb_series']=8; $meta[1]['_cb_row']=9; $r5=corbuilder_series_duplicate_page(array('source'=>1)); same(false,isset($meta[$r5['id']]['_cb_series']),'series linkage never copied'); same(false,isset($meta[$r5['id']]['_cb_row']),'row linkage never copied');
$mods['corbuilder_p'.$id.'_sections']='[]'; same($sections[1],corbuilder_get_page_sections(1),'editing duplicate leaves source sections unchanged');
$insert_error=true; $before=count($mods); same(true,is_wp_error(corbuilder_series_duplicate_page(array('source'=>1))),'insert error propagated'); same($before,count($mods),'failed insertion writes no theme settings');
$permissions=false; same(false,corbuilder_series_permission(),'manager denies unauthorized users');
echo "PASS: $count duplication assertions\n";
