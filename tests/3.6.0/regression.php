<?php
/* php tests/3.6.0/regression.php /path/to/corbuilder [fixture-directory] */
require dirname(__DIR__) . '/3.4.0/regression.php';
$baseline = $checks;
$align = $registry['hero']['fields']['head_align'];
check( 'choice' === $align['type'] && ! empty( $align['align_buttons'] ), 'hero visual alignment presets synchronize actions' );
foreach ( corbuilder_field_choices($align) as $key=>$choice ) { check( is_file($theme.'/sections/hero/align-'.$key.'.svg'), 'alignment preview exists '.$key ); }
foreach ( corbuilder_texture_choices() as $key=>$choice ) {
 check( is_file($theme.'/textures/previews/'.$key.'.svg'), 'texture preview exists '.$key );
 if ( 'none' !== $key ) { check( is_file($theme.'/textures/'.$key.'.svg'), 'texture tile exists '.$key ); }
}
$clean = json_decode(corbuilder_sanitize_sections_for(json_encode(array(array('id'=>'t','type'=>'paragraph','data'=>array('bg_texture'=>'grid','bg_texture_opacity'=>999,'bg_texture_size'=>1,'bg_texture_color'=>'white')))), 'page'),true)[0]['data'];
check( 100 === $clean['bg_texture_opacity'] && 16 === $clean['bg_texture_size'], 'texture ranges clamped' );
$bad=corbuilder_texture_html(array('bg_texture'=>'../../outside'));
check( '' === $bad, 'unknown texture path rejected' );
check( '' === corbuilder_texture_html(array('bg_texture'=>'grid','bg_texture_opacity'=>0)), 'zero opacity hides texture' );
check( '' === corbuilder_texture_html(array()), 'old sections have no texture' );
$clean['bg_texture_opacity']=35;
$one=entry('paragraph','one',array_merge($clean,array('title'=>'Texture','bg_image'=>7)));
$two=entry('paragraph','two',array('title'=>'Fusion','bg_texture'=>'waves','merge_previous_bg'=>true));
$merged=render(array($one,$two));
check( 1 === substr_count($merged,'class="section__texture"') && false !== strpos($merged,'data-texture="grid"'), 'merged backgrounds use one texture from the first section' );
check( false !== strpos($merged,'--texture-opacity:0.35'), 'texture opacity rendered independently' );
$two['data']['merge_previous_bg']=false;
check( 2 === substr_count(render(array($one,$two)),'class="section__texture"'), 'unmerge restores individual textures' );
foreach ( array('before','after') as $position ) {
 $button=corbuilder_sanitize_button(array_merge(button('Icon action'),array('icon_type'=>'library','icon'=>'star','icon_position'=>$position,'variant'=>'inverse')));
 check( $position === $button['icon_position'] && 'inverse' === $button['variant'], 'button properties saved '.$position );
 $html=corbuilder_button($button);
 check( false !== strpos($html,'btn--inverse') && false !== strpos($html,'<svg'), 'inverse button includes library icon' );
 check( 'before' === $position ? strpos($html,'<svg')<strpos($html,'btn__label') : strpos($html,'<svg')>strpos($html,'btn__label'), 'icon placed '.$position );
 $d=array($position.'_buttons'=>array(array('button'=>$button)));
 check( false !== strpos(corbuilder_section_buttons_html($d,$position),'btn--inverse'), 'identity list supports inverse and icon '.$position );
}
$buttons=array('before_buttons'=>array(array('button'=>array_merge(button('Before'),array('icon_type'=>'library','icon'=>'star','icon_position'=>'before','variant'=>'inverse')))),'after_buttons'=>array(array('button'=>array_merge(button('After'),array('icon_type'=>'media','icon_media'=>8,'icon_position'=>'before','variant'=>'inverse')))));
$json=json_encode(array(array('id'=>'icons','type'=>'cards','data'=>$buttons)));
$sanitized=json_decode(corbuilder_sanitize_sections_for($json,'page'),true)[0]['data'];
check( 'star' === $sanitized['before_buttons'][0]['button']['icon'] && 'before' === $sanitized['before_buttons'][0]['button']['icon_position'], 'identity nested library icon survives save' );
$remap=json_decode(corbuilder_transfer_remap_sections($json,array('media'=>array(8=>88)),array()),true)[0]['data'];
check( 88 === $remap['after_buttons'][0]['button']['icon_media'] && 'inverse' === $remap['after_buttons'][0]['button']['variant'], 'media icon remaps at import with inverse variant' );
$body=render(array(entry('hero','align',array('title'=>'Bandeau','text'=>'Texte','head_align'=>'right','before_buttons'=>$buttons['before_buttons'],'before_buttons_align'=>'right'))));
check( false !== strpos($body,'hero--align-right') && false !== strpos($body,'section__button-list--right'), 'banner and actions can both align right' );
if(isset($argv[2])){
 file_put_contents($argv[2].'/schema.json',json_encode(corbuilder_js_schema()));
 $icons=array();foreach(corbuilder_icon_library() as $icon){$icons[]=array('slug'=>$icon['slug'],'url'=>$icon['url']);}file_put_contents($argv[2].'/icons.json',json_encode($icons));
 file_put_contents($argv[2].'/features.html',$body.$merged);
}
echo 'PASS: '.($checks-$baseline).' new feature checks ('. $checks .' total)' . "\n";
