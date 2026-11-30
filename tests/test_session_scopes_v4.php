<?php
declare(strict_types=1);
// Teste de roteamento que não requer servidor MySQL.
require_once dirname(__DIR__) . '/app/Support.php';
$cases = [
  ['GET','dashboard',[],[],'admin'],
  ['GET','notifications',[],[],'admin'],
  ['GET','notification_count',[],[],'admin'],
  ['GET','feed',[],[],'student'],
  ['GET','membership',[],[],'student'],
  ['GET','progress',[],[],'student'],
  ['GET','settings',['scope'=>'admin'],[],'admin'],
  ['GET','settings',['scope'=>'student'],[],'student'],
  ['GET','login',[],[],'guest'],
  ['POST','submit',[],['_session_scope'=>'admin'],'admin'],
  ['POST','submit',[],['_session_scope'=>'student'],'student'],
  ['POST','submit',[],['_session_scope'=>'guest'],'guest'],
];
foreach($cases as [$method,$page,$params,$post,$expected]) {
  $_SERVER['REQUEST_METHOD']=$method;
  $_SERVER['SCRIPT_NAME']='/fit-zone/public/index.php';
  $_GET=['page'=>$page]+$params;
  $_POST=$post;
  $actual=fitzone_request_scope();
  if($actual!==$expected) {fwrite(STDERR,"FALHOU $method $page: $actual, esperado $expected\n");exit(1);}
}
echo "OK — 12 rotas de sessão verificadas.\n";
