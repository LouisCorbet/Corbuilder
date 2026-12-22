<?php
require __DIR__.'/bootstrap.php';
$checks=0;
function check($condition,$name) { global $checks; if(!$condition) throw new RuntimeException('FAIL: '.$name); $checks++; }
$mods=[]; $caps=[];
$posts=[42=>(object)['ID'=>42,'post_type'=>'page','post_status'=>'publish'],43=>(object)['ID'=>43,'post_type'=>'page','post_status'=>'draft'],44=>(object)['ID'=>44,'post_type'=>'post','post_status'=>'publish'],45=>(object)['ID'=>45,'post_type'=>'page','post_status'=>'trash']];
$request=new TestRequest(['id'=>42]);
check(corbuilder_studio_permission($request),'administrator can edit page');
foreach(['edit_theme_options','edit_post'] as $cap) { $caps[$cap]=false;check(!corbuilder_studio_permission($request),'denied without '.$cap);unset($caps[$cap]); }
foreach([44,45,999] as $id) check(!corbuilder_studio_permission(new TestRequest(['id'=>$id])),'deny wrong target '.$id);
corbuilder_studio_routes();check(count($routes[0][2])===2,'GET and POST registered');
foreach($routes[0][2] as $route) check($route['permission_callback']==='corbuilder_studio_permission','permission callback on every endpoint');
$initial=corbuilder_studio_read($request);check($initial->data['items']===[],'empty page');check($initial->headers['Cache-Control']==='no-store','uncached editor response');
$mods['unrelated']='untouched';
$items=[];
foreach(corbuilder_js_schema() as $type=>$s) if(in_array('page',$s['contexts'],true)) $items[]=['id'=>'test-'.str_replace('_','-',$type),'type'=>$type,'data'=>array_merge($s['defaults'],['title'=>'Original '.$s['label']])];
$request['items']=$items;$request['revision']=corbuilder_studio_revision(42);
$saved=corbuilder_studio_save($request);check($saved instanceof WP_REST_Response,'save all page section types');
check(count($saved->data['items'])===count($items),'no section type lost');check($mods['unrelated']==='untouched','unrelated settings unchanged');
check($saved->data['items']===corbuilder_get_page_sections(42),'classic and Studio read identical data');
check($saved->data['revision']!==$initial->data['revision'],'revision changes on save');
$before=$mods;$conflict=corbuilder_studio_save($request);check($conflict->data['status']===409 && $mods===$before,'stale save rejected without writes');
$request['revision']=corbuilder_studio_revision(42);
$cases=[null,'[]',array_fill(0,41,$items[0]),[['id'=>'a','type'=>'unknown','data'=>[]]],[$items[0],$items[0]],[['id'=>'invalid id','type'=>'paragraph','data'=>[]]],[['id'=>'a','type'=>'paragraph','data'=>'not object']],[['id'=>'a','type'=>'post-content','data'=>[]]],['key'=>$items[0]]];
foreach($cases as $index=>$bad) { $request['items']=$bad;$result=corbuilder_studio_save($request);check($result instanceof WP_Error && $result->data['status']===400 && $mods===$before,'malformed request '.$index.' rejected atomically'); }
$request['items']=[['id'=>'cards','type'=>'cards','data'=>['title'=>'Cards','items'=>[['title'=>'One','image'=>7,'image_mode'=>'top','image_size'=>'small','image_motion'=>'card','title_color'=>'primary']],'bg_image'=>9,'bg_opacity'=>35,'divider'=>'curve-inverse']]];
$saved=corbuilder_studio_save($request);$card=$saved->data['items'][0]['data'];
check($card['items'][0]['image_size']==='small' && $card['items'][0]['image_motion']==='card','nested fields survive save');
check($card['bg_opacity']===35 && $card['divider']==='curve-inverse','appearance settings preserved');
$request['revision']=corbuilder_studio_revision(42);$request['items']=[];$fail_save=true;
$result=corbuilder_studio_save($request);check($result instanceof WP_Error && $result->data['status']===500,'database failure reported');$fail_save=false;
$result=corbuilder_studio_save($request);check($result->data['items']===[],'last section can be removed');
$draft=corbuilder_studio_read(new TestRequest(['id'=>43]));check(str_contains($draft->data['preview'],'preview=true'),'draft preview link');
$scripts=[];$styles=[];corbuilder_studio_assets('edit.php');check(!$scripts && !$styles,'no assets leak to other admin screens');
corbuilder_studio_assets('toplevel_page_corbuilder-studio');
check($scripts[0][0]==='corbuilder-section-fields','shared field library registered first');
check($localized['corbuilder-section-fields'][1]==='corbuilderData','field config localized before execution');
check(in_array('wp-element',$scripts[1][2],true) && in_array('wp-api-fetch',$scripts[1][2],true),'WordPress React and REST dependencies');
if(isset($argv[2])) { file_put_contents($argv[2].'/schema.json',json_encode(corbuilder_js_schema()));file_put_contents($argv[2].'/editor-data.json',json_encode(corbuilder_section_editor_data()));file_put_contents($argv[2].'/panels-schema.json',json_encode(corbuilder_panels_js_schema())); }
echo 'PASS: '.$checks.' Studio server checks'.PHP_EOL;
