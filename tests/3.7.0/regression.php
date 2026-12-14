<?php
require dirname(__DIR__) . '/3.6.0/regression.php';
$baseline = $checks;
foreach (array('default','primary','secondary','accent','light','dark','white','black') as $color) {
 foreach (array('default','solid','outline','text') as $variant) {
  $b=corbuilder_sanitize_button(array_merge(button('Action'),array('color'=>$color,'variant'=>$variant)));
  check($b['color']===$color && $b['variant']===$variant,'independent color and shape survive save');
  $html=corbuilder_button($b);
  check($color==='default' ? false===strpos($html,'--btn-color:') : false!==strpos($html,'--btn-color:'.corbuilder_palette_hex($color)),'button palette renders');
 }
}
check('default'===corbuilder_sanitize_button(array('color'=>'url(javascript:bad)'))['color'],'invalid color rejected');
check(false!==strpos(corbuilder_button(array_merge(button('Inverse'),array('variant'=>'outline','inverse'=>true,'color'=>'black'))),'btn--inverse'),'inverse flag combines with shape/color');
foreach(array('single'=>'image_motion','hero'=>'side_image_motion','gallery'=>'images_motion','post-header'=>'image_motion','posts-list'=>'image_motion') as $type=>$key) {
 check(isset($registry[$type]['fields'][$key]),'image animation exposed '.$type);
}
foreach(array('team'=>'photo_motion','text-grid'=>'image_motion','marquee'=>'image_motion','cards'=>'image_motion') as $type=>$key) {
 $field=$type==='team'?'members':'items';
 check(isset($registry[$type]['fields'][$field]['fields'][$key]),'nested image animation exposed '.$type);
}
check(!isset(corbuilder_common_fields()['bg_image_motion']),'background excluded');
check('none'===corbuilder_sanitize_value(corbuilder_image_motion_field(),'oops'),'invalid image animation rejected');
$rows=array();
foreach(array('none','card','rotate','advance','recede') as $motion){
 $data=array('image'=>7,'image_motion'=>$motion,'title'=>'Image animée');
 $html=render(array(entry('single','image-'.$motion,$data)));
 check($motion==='none'?false===strpos($html,'data-image-motion'):false!==strpos($html,'data-image-motion="'.$motion.'"'),'image animation renders '.$motion);
 $rows[]=entry('single','image-'.$motion,$data);
}
$card=corbuilder_render_card(array('title'=>'Carte','card_color'=>'black','image'=>7,'image_mode'=>'top','image_motion'=>'card','bg_color'=>'accent'));
check(false!==strpos($card,'--card-bg:#000000') && false!==strpos($card,'card--light'),'dark base card color without overlay');
check(false!==strpos($card,'data-image-motion="card"'),'card edge image animated');
check(false===strpos($card,'--card-overlay:'),'edge image has no overlay');
$cardbg=corbuilder_render_card(array('title'=>'Fond','card_color'=>'white','image'=>7,'image_mode'=>'background','image_motion'=>'card','bg_color'=>'black','bg_opacity'=>35));
check(false!==strpos($cardbg,'--card-bg:#ffffff') && false!==strpos($cardbg,'--card-overlay:rgba(0,0,0,0.35)'),'base and overlay independent');
check(false===strpos($cardbg,'data-image-motion'),'card background not animated as content');
check(false!==strpos(corbuilder_render_card(array('card_color'=>'primary')),'--card-bg:'),'card color works without any image');
$layout=$registry['cta']['fields']['layout'];
check('choice'===$layout['type'],'CTA visual layout selector');
foreach(corbuilder_field_choices($layout) as $key=>$choice){check(is_file($theme.'/sections/cta/layout-'.$key.'.svg'),'CTA preview '.$key);}
if(isset($argv[2])){
 $html='';
 foreach(array('classic','typed','split','card') as $v) {
  $html.=render(array(entry('hero','hero-'.$v,array('variant'=>$v,'title'=>'Un titre centré','subtitle'=>'Sous-titre','head_layout'=>'split','head_align'=>'center','side_image'=>7,'bg_color'=>'white'))));
 }
 file_put_contents($argv[2].'/new-features.html',$html.$card.$cardbg.render($rows));
 file_put_contents($argv[2].'/button-colors.json',json_encode(array('default'=>'Par défaut')+corbuilder_palette_labels()));
}
echo 'PASS: '.($checks-$baseline).' new checks ('.$checks.' total)'."\n";
