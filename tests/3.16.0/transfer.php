<?php
/** DESTRUCTIVE: run only against a disposable WordPress install. */
require $argv[1];
wp_set_current_user(1);
require_once ABSPATH.'wp-admin/includes/upgrade.php';
require_once get_template_directory().'/inc/transfer.php';
$count=0;
function assert_transfer($v,$message){global $count;$count++;if(!$v)throw new RuntimeException($message);}
$config=['variables'=>[['key'=>'ville','type'=>'text','label'=>'Ville','default'=>'','required'=>true],['key'=>'photo','type'=>'image','label'=>'Image','default'=>0,'required'=>false]],'title'=>'Local {{ville}}','path'=>'/transfer-{{ville}}/','seo_title'=>'SEO {{ville}}','description'=>'Description {{ville}}','noindex'=>false];
$s=wp_insert_post(['post_type'=>'cb_series','post_status'=>'private','post_title'=>'Transfer marker']);update_post_meta($s,'_cb_config',$config);corbuilder_series_bump($s);
$upload=wp_upload_bits('pixel.png',null,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jC1sAAAAASUVORK5CYII='));
$image=wp_insert_attachment(['post_mime_type'=>'image/png','post_status'=>'inherit','post_title'=>'Transfer pixel'],$upload['file']);
$sections=corbuilder_series_sanitize_template(wp_json_encode([['id'=>'main','type'=>'single','data'=>['title'=>'{{ville}}','image'=>'{{photo}}','text'=>'Texte']]]));
set_theme_mod(corbuilder_series_key($s),$sections);update_post_meta($s,'_cb_published_sections',$sections);
$r=corbuilder_series_save_row($s,['key'=>'stable-local','data'=>['values'=>['ville'=>'lyon','photo'=>$image],'overrides'=>[]]]);$row=get_post($r['id']);
$page=corbuilder_series_apply_row($row,corbuilder_series_config($s),$sections,'publish');assert_transfer(!is_wp_error($page),'generate before export');
$path='/tmp/corbuilder-full-transfer.zip';$out=corbuilder_transfer_export($path);assert_transfer(!is_wp_error($out),'full export succeeds');
$zip=new ZipArchive();$zip->open($path);$json=json_decode($zip->getFromName('site.json'),true);$zip->close();assert_transfer(in_array('cb_series',array_column($json['posts'],'type'),true),'model exported');assert_transfer(in_array('cb_row',array_column($json['posts'],'type'),true),'rows exported');
$result=corbuilder_transfer_import($path);assert_transfer(!is_wp_error($result),'full import succeeds');
$series=get_posts(['post_type'=>'cb_series','post_status'=>'private','numberposts'=>1,'s'=>'Transfer marker'])[0];
$rows=corbuilder_series_rows($series->ID)->posts;assert_transfer(1===count($rows),'row remapped to series');$row=$rows[0];$pid=(int)get_post_meta($row->ID,'_cb_page',true);
assert_transfer($series->ID==get_post_meta($pid,'_cb_series',true),'page model relationship restored');assert_transfer($row->ID==get_post_meta($pid,'_cb_row',true),'page row relationship restored');
assert_transfer('stable-local'===$row->post_name,'stable key preserved');assert_transfer('{{photo}}'===json_decode(get_theme_mod(corbuilder_series_key($series->ID)),true)[0]['data']['image'],'image placeholder preserved');
$data=corbuilder_series_data($row);assert_transfer(wp_attachment_is_image($data['values']['photo']),'row image remapped');
$sections=corbuilder_get_page_sections($pid);assert_transfer(wp_attachment_is_image($sections[0]['data']['image']),'live image remapped');assert_transfer('lyon'===$sections[0]['data']['title'],'resolved title restored');
assert_transfer('SEO lyon'===corbuilder_seo_settings($pid)['title'],'SEO restored');assert_transfer(false!==strpos(get_permalink($pid),'/transfer-lyon/'),'URL restored');
echo "OK: {$count} full-site transfer checks\n";
