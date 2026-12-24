<?php
// печатает вложенные адреса разделов и статей по хлебным крошкам
$_SERVER += array('HTTP_HOST'=>'vasil.crazytest.ru','REQUEST_URI'=>'/','REQUEST_METHOD'=>'GET','SCRIPT_NAME'=>'/index.php');
$r=$argv[1];
require $r.'/app/bootstrap.php'; require $r.'/app/router.php'; require $r.'/app/blog.php';
$out=array();
foreach(glob(ROOT.'/content/pages/*/meta.json') as $f){
  $p='/'.basename(dirname($f)); if(!blog_is_category($p)||$p==='/stati')continue;
  $out[$p]=blog_chain(file_get_contents(dirname($f).'/main.html'),$p,'');
}
foreach(glob(ROOT.'/content/pages/*/*/meta.json') as $f){
  $m=json_decode(file_get_contents($f),true); if($m['type']!=='article')continue;
  $p='/'.basename(dirname(dirname($f))).'/'.basename(dirname($f)); $out[$p]=article_chain($p,'');
}
foreach($out as $p=>$c) echo $p,"\t",implode('|',array_column($c,0)),"\n";
