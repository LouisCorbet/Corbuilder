<?php
require dirname(__DIR__) . '/3.7.0/regression.php';
$baseline=$checks;
require_once $theme . '/inc/contact.php';
foreach($registry as $id=>$section){
 foreach(array('title','subtitle') as $key){
  if(!isset($section['fields'][$key]))continue;
  foreach(array('font','size','size_px','color') as $prop){check(isset($section['fields'][$key.'_'.$prop]),'section style field '.$id.' '.$key.'_'.$prop);}
 }
}
foreach(array('cards','list') as $layout){
 $fields=corbuilder_normalize_fields(corbuilder_card_fields($layout));
 foreach(array('title','subtitle') as $key){foreach(array('font','size','size_px','color') as $p){check(isset($fields[$key.'_'.$p]),'card controls '.$layout.$key.$p);}}
 check($fields===corbuilder_normalize_fields($fields),'schema normalization idempotent '.$layout);
}
$d=array('title'=>'Titre local','subtitle'=>'Sous-titre local','title_font'=>'georgia','title_size'=>'custom','title_size_px'=>44,'title_color'=>'primary','subtitle_font'=>'courier','subtitle_size'=>'custom','subtitle_size_px'=>21,'subtitle_color'=>'accent');
$attr=corbuilder_heading_style_attr($d);
check(str_contains($attr,'font-family:Georgia')&&str_contains($attr,'font-size:44px')&&str_contains($attr,'color:'.corbuilder_palette_hex('primary')),'local title attrs');
check(''===corbuilder_heading_style_attr(array()),'old defaults emit no inline styles');
foreach(array('font'=>'bad;display:none','size'=>'bad;display:none','color'=>'bad;display:none') as $key=>$v){check(!str_contains(corbuilder_heading_style_attr(array('title_'.$key=>$v)),'display:none'),'CSS injection rejected '.$key);}
$json=json_encode(array(array('id'=>'styles','type'=>'cards','data'=>array_merge($d,array('items'=>array($d))))));
$clean=json_decode(corbuilder_sanitize_sections_for($json,'page'),true)[0]['data'];
check($clean['title_font']==='georgia'&&$clean['items'][0]['subtitle_size_px']===21,'section and card styles saved independently');
$bad=json_decode(corbuilder_sanitize_sections_for(json_encode(array(array('id'=>'bad','type'=>'paragraph','data'=>array('title_font'=>'evil','title_size_px'=>999,'subtitle_size_px'=>-1,'title_color'=>'evil')))),'page'),true)[0]['data'];
check($bad['title_font']==='auto'&&$bad['title_color']==='auto'&&$bad['title_size_px']===160&&$bad['subtitle_size_px']===10,'choices and pixel limits sanitized');
$merged=corbuilder_heading_html($d+array('merge_heading'=>true));
check(str_contains($merged,'section__title-text" style=')&&str_contains($merged,'section__subtitle" style='),'merged heading styles apply to separate spans');
$heading=corbuilder_normalize_h3(corbuilder_heading_html($d));
check(str_contains($heading,'data-corbuilder-h3="true"')&&str_contains($heading,'font-size:21px'),'isolated H3 conversion preserves local attributes');
$hero=render(array(entry('hero','styled-hero',$d+array('head_align'=>'center'))));
check(str_contains($hero,'font-family:Georgia')&&str_contains($hero,'font-family:&quot;Courier New&quot;'),'hero new font catalogue used');
check(!str_contains(corbuilder_heading_style_attr(array('title_size'=>'large'),'title',true),'font-size:'),'legacy hero large preset retained');
check(str_contains(corbuilder_heading_style_attr(array('title_font'=>'georgia','subtitle_font'=>'title'),'subtitle',true),'font-family:Georgia'),'hero subtitle follows locally selected title family');
foreach(array('small','medium','large','xlarge') as $size){check(str_contains(corbuilder_heading_style_attr(array('title_size'=>$size)),'font-size:clamp('),'responsive preset '.$size);}
$fixtures=render(array(entry('paragraph','local',$d),entry('single','local-single',$d+array('image'=>7)),entry('cta','local-cta',$d),entry('paragraph','merged',$d+array('merge_heading'=>true)),entry('hero','local-hero',$d+array('head_align'=>'center')),entry('cards','local-cards',array('title'=>'Cartes','items'=>array($d,$d+array('card_color'=>'black')))),entry('team','local-team',array('title'=>'Équipe','members'=>array(array('name'=>'Nom','role'=>'Poste','name_font'=>'georgia','name_size'=>'custom','name_size_px'=>28,'name_color'=>'primary','role_font'=>'courier','role_size'=>'custom','role_size_px'=>18,'role_color'=>'accent')))),entry('paragraph','local-block',array('blocks'=>array(array('heading'=>'Intertitre','heading_font'=>'georgia','heading_size'=>'custom','heading_size_px'=>25,'heading_color'=>'accent'))))));
foreach(corbuilder_font_catalog() as $id=>$font){check(str_contains(corbuilder_heading_style_attr(array('title_font'=>$id)),'font-family:'),'catalog font rendered '.$id);}
if(isset($argv[2])){
 file_put_contents($argv[2].'/heading-features.html',$fixtures);
 file_put_contents($argv[2].'/schema.json',json_encode(corbuilder_js_schema()));
}
echo 'PASS: '.($checks-$baseline).' new heading checks ('.$checks.' total)'."\n";
