<?php
require dirname(__DIR__) . '/3.8.0/regression.php';
require_once $theme . '/inc/dividers.php';
$baseline = $checks;
function wp_get_attachment_image_url($id,$size) { return 'https://example.test/placeholder.svg'; }
function wp_get_attachment_caption($id) { return ''; }
foreach ($registry as $id=>$section) {
 $visit = function($fields) use (&$visit, $id) {
  foreach($fields as $key=>$field) {
   if($field['type']==='repeater') { $visit($field['fields']); }
   if(in_array($field['type'],array('image','gallery'),true) && strpos($key,'bg_')!==0 && empty($field['background_setting'])) {
    check(isset($fields[$key.'_size']), 'display size exposed '.$id.' '.$key);
   }
  }
 };
 $visit($section['fields']);
 $normalized=corbuilder_normalize_fields($section['fields']);
 check($normalized===corbuilder_normalize_fields($normalized), 'idempotent size schema '.$id);
}
check(!isset(corbuilder_common_fields()['bg_image_size']), 'background sizes excluded');
check(corbuilder_sanitize_value(corbuilder_image_size_field(),'evil')==='large','invalid size falls back');
check(corbuilder_image(7)===corbuilder_image(7,'large',array('display_size'=>'large')),'old images unchanged');
check(!str_contains(corbuilder_image(7,'large',array('display_size'=>array('small'))),'data-image-size'), 'non scalar size ignored');
foreach(array('small','medium','large') as $size) {
 $clean=json_decode(corbuilder_sanitize_sections_for(json_encode(array(array('id'=>'test','type'=>'cards','data'=>array('items'=>array(array('image'=>7,'image_mode'=>'top','image_size'=>$size,'image_motion'=>'card')))))),'page'),true)[0]['data'];
 check($clean['items'][0]['image_size']===$size,'nested card size saved '.$size);
 $html=corbuilder_render_card($clean['items'][0]);
 check($size==='large' ? !str_contains($html,'data-image-size') : str_contains($html,'data-image-size="'.$size.'"'),'card renders size '.$size);
 check(str_contains($html,'data-image-motion="card"'),'size retains motion '.$size);
}
check(!str_contains(corbuilder_render_card(array('image'=>7,'image_mode'=>'background','image_size'=>'small')),'data-image-size'),'card background excluded');
$rows=array();
foreach(array('small','medium','large') as $size) {
 $rows[]=entry('single','size-'.$size,array('title'=>$size,'image'=>7,'image_size'=>$size,'image_motion'=>'rotate'));
 $rows[]=entry('team','team-'.$size,array('members'=>array(array('name'=>'Nom','photo'=>7,'photo_size'=>$size))));
 $rows[]=entry('gallery','gallery-'.$size,array('images'=>array(7),'images_size'=>$size));
 $rows[]=entry('marquee','marquee-'.$size,array('items'=>array(array('image'=>7,'image_size'=>$size))));
}
$html=render($rows);
check(str_contains($html,'data-image-size="small" data-image-motion="rotate"'),'both image attributes rendered');
$def=corbuilder_get_panels()['posts-list'];
$panels='';
foreach(array('left','right') as $side) {
 foreach(array('none','shadow-panel','shadow-page','line') as $separation) {
  $clean=json_decode(corbuilder_sanitize_panel(json_encode(array('type'=>'posts-list','side'=>$side,'data'=>array('separation'=>$separation,'separation_color'=>'accent','separation_width'=>4)))),true);
  check($clean['data']['separation']===$separation && $clean['data']['separation_width']===4, 'panel saved '.$side.$separation);
  $panel=array('side'=>$side,'width'=>33,'data'=>$clean['data'],'head'=>'','html'=>'<p>Contenu du panneau</p>','look'=>array('classes'=>array(),'vars'=>'--sec-overlay:#eee','image'=>''));
  ob_start();corbuilder_panel_open($panel);echo '<div style="height:1300px">Page</div>';corbuilder_panel_close($panel);$p=ob_get_clean();
  check($separation==='none' ? !str_contains($p,'side-panel--') : str_contains($p,'side-panel--'.$separation),'panel edge rendered '.$side.$separation);
  if($separation==='line')check(str_contains($p,'--panel-line-width:4px') && str_contains($p,'--panel-line-color:'.corbuilder_palette_hex('accent')),'line color/width rendered');
  $panels.='<div id="fixture-'.$side.'-'.$separation.'">'.$p.'</div>';
 }
}
$bad=json_decode(corbuilder_sanitize_panel(json_encode(array('type'=>'posts-list','data'=>array('separation'=>'evil','separation_width'=>999,'separation_color'=>'url(evil)')))),true)['data'];
check($bad['separation']==='none' && $bad['separation_width']===12 && $bad['separation_color']==='dark','panel values sanitized');
check(isset(corbuilder_panels_js_schema()['style']['separation']),'panel settings available in customizer');
$curve=entry('paragraph','inverse',array('title'=>'Courbe inversée','divider'=>'curve-inverse'));
check(str_contains(render(array($curve)),'has-divider--curve-inverse'),'inverse curve renders');
$global=corbuilder_sanitize_divider_apply(json_encode(array('shape'=>'curve-inverse','t'=>1)));
check(str_contains($global,'curve-inverse'),'global inverse curve accepted');
check(str_contains(corbuilder_divider_set_all(json_encode(array(array('type'=>'paragraph'))),'curve-inverse'),'curve-inverse'),'global curve applies');
check(str_contains(render(array(entry('paragraph','first',array('title'=>'Premier')),entry('paragraph','merged',array('title'=>'Second','merge_previous_bg'=>true,'divider'=>'curve-inverse')))),'has-divider--curve-inverse'),'merged background retains inverse curve');
if(isset($argv[2])) {
 file_put_contents($argv[2].'/sizes.html',$html);
 file_put_contents($argv[2].'/panels.html',$panels);
 file_put_contents($argv[2].'/panels-schema.json',json_encode(corbuilder_panels_js_schema()));
}
echo 'PASS: '.($checks-$baseline).' new size/separation/curve checks ('.$checks.' total)'."\n";
