<?php
define('ABSPATH',__DIR__);
$checks=0;$caps=true;$validNonce=true;$registered=array();$calls=array();$args=array();$total=201;$pages=2;$terms=array();$context='home';$current=null;
function ok($value,$message){global $checks;$checks++;if(!$value)throw new Exception($message);}
function add_action($name,$callback,...$args){global $calls;$calls[$name][]=$callback;}
function add_filter(...$args){}
function register_rest_route($namespace,$route,$args){global $registered;$registered=$args;}
function current_user_can($cap){global $caps;return $caps;}
function check_admin_referer($action){global $validNonce;ok($action==='corbuilder_html_site','Site nonce action');if(!$validNonce)throw new Exception('nonce');}
function absint($value){return abs((int)$value);}
function get_post_types($args){ok($args===array('public'=>true),'Only public post types');return array('page'=>'page','post'=>'post','job'=>'job','attachment'=>'attachment');}
class WP_Query{public $posts,$found_posts,$max_num_pages;function __construct($input){global $args,$total,$pages;$args=$input;$this->posts=array((object)array('ID'=>42,'post_type'=>'page','post_title'=>'Accueil'),(object)array('ID'=>87,'post_type'=>'post','post_title'=>'Article'));$this->found_posts=$total;$this->max_num_pages=$pages;}}
class WP_REST_Response{public $data,$headers=array();function __construct($data,$status){$this->data=$data;}function header($key,$value){$this->headers[$key]=$value;}}
class WP_Error{public $code;function __construct($code,...$args){$this->code=$code;}}
class Request{private $page;function __construct($p){$this->page=$p;}function get_param($key){return $this->page;}}
function is_wp_error($thing){return $thing instanceof WP_Error;}
function home_url($path=''){return 'https://example.test/sub'.$path;}
function get_bloginfo($name){return 'Test';}
function sanitize_key($value){return $value;}
function get_permalink($p){return 'https://example.test/sub/page-'.(is_object($p)?$p->ID:$p).'/';}
function add_query_arg($key,$value,$url){return $url.'?'.http_build_query(array($key=>$value));}
function get_option($key){return 9;}
function get_post_status($id){return 'publish';}
function get_post_field($key,$id){return 'protected';}
function get_post_type_archive_link($type){return $type==='post'?'https://example.test/sub/blog/':false;}
function get_taxonomies($args){return array('category');}
function get_terms($args){global $terms;ok($args['hide_empty']===true,'Only nonempty terms');return $terms;}
function get_term_link($term){return 'https://example.test/sub/category/'.$term->term_id.'/';}
function is_admin(){return false;}
function is_404(){global $context;return $context==='404';}
function is_search(){global $context;return $context==='search';}
function is_feed(){global $context;return $context==='feed';}
function is_embed(){return false;}
function is_trackback(){return false;}
function is_singular(){global $context;return $context==='single';}
function is_home(){global $context;return $context==='home';}
function is_archive(){global $context;return $context==='archive';}
function is_front_page(){return false;}
function get_queried_object(){global $current;return $current;}
function is_post_type_viewable($type){return in_array($type,array('page','post','attachment'),true);}
function get_post_meta($id,$key,$single){return $id===99;}
function wp_die($message,$title,$args){throw new Exception((string)$args['response']);}
function nocache_headers(){}
function show_admin_bar($value){ok($value===false,'No admin toolbar');}
function remove_action(...$args){}
require $argv[1].'/inc/site-html-export.php';
corbuilder_html_site_routes();ok($registered['methods']==='GET','Read only inventory');ok($registered['permission_callback']==='corbuilder_html_site_permission','REST permission callback');
$caps=false;ok(!corbuilder_html_site_permission(),'Unauthorized inventory denied');$caps=true;
$r=corbuilder_html_site_manifest(new Request(1));ok($r instanceof WP_REST_Response,'Manifest response');ok($r->headers['Cache-Control']==='no-store','Uncached manifest');
ok($args['post_status']==='publish'&&$args['has_password']===false,'Exclude drafts, private, protected');ok(!in_array('attachment',$args['post_type'],true),'Exclude attachment pages');ok($args['posts_per_page']===200&&$args['paged']===1,'Bounded inventory batches');ok($args['meta_query'][0]['key']==='_cb_preview_series','Exclude internal previews');ok($r->data['items'][0]['file']==='index.html','Home entry');ok($r->data['done']===false,'Next batch');
ok($r->data['items'][1]['aliases']===array('https://example.test/sub/?page_id=42'),'Plain page URL alias');
$terms=array((object)array('term_id'=>1,'name'=>'Category'));
$r=corbuilder_html_site_manifest(new Request(2));ok($r->data['done']===true,'Final batch');ok(count($r->data['items'])===4,'Contents, blog archive and taxonomy; protected blog page excluded');
$total=5001;ok(corbuilder_html_site_manifest(new Request(1)) instanceof WP_Error,'Inventory limit');$total=201;
$terms=array_fill(0,5001,(object)array('term_id'=>1,'name'=>'Category'));ok(corbuilder_html_site_manifest(new Request(2)) instanceof WP_Error,'Term limit');
class MainQuery{public $values=array();public $main=true;function is_main_query(){return $this->main;}function set($key,$value){$this->values[$key]=$value;}}
$q=new MainQuery();corbuilder_html_site_public_query($q);ok(!$q->values,'Normal requests unchanged');
$_GET['cb_html_site_source']=1;corbuilder_html_site_public_query($q);ok($q->values===array('post_status'=>'publish','has_password'=>false),'Logged-in archive forced to public contents');
$q=new MainQuery();$q->main=false;corbuilder_html_site_public_query($q);ok(!$q->values,'Secondary media queries unchanged');
function denied($code){try{corbuilder_html_site_source();}catch(Exception $e){ok($e->getMessage()===$code,'Denied with expected status');return;}throw new Exception('Expected denial');}
$validNonce=false;denied('nonce');$validNonce=true;$caps=false;denied('403');$caps=true;
foreach(array('404','search','feed','plugin')as $context){denied('403');}
$context='single';$current=(object)array('ID'=>42,'post_status'=>'draft','post_password'=>'','post_type'=>'page');denied('403');
$current->post_status='private';denied('403');$current->post_status='publish';$current->post_password='secret';denied('403');$current->post_password='';$current->ID=99;denied('403');$current->ID=42;$current->post_type='internal';denied('403');$current->post_type='attachment';denied('403');
$current->post_type='page';corbuilder_html_site_source();$context='archive';corbuilder_html_site_source();$context='home';corbuilder_html_site_source();
ok(count($calls['wp_head'])===3,'Public pages, archives and home produce source markers');
echo "PASS: $checks server assertions\n";
