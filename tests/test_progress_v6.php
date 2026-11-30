<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/Support.php';
require_once dirname(__DIR__) . '/app/Entitlements.php';
require_once dirname(__DIR__) . '/app/Progress.php';
$today=new DateTimeImmutable();
$a=['performed_at'=>$today->format('Y-m-d H:i:s'),'duration_minutes'=>50];
$b=['performed_at'=>$today->format('Y-m-d H:i:s'),'duration_minutes'=>30];
$weeks=fitzone_weekly_history([$a,$b]);
if (count($weeks)!==8 || $weeks[7]['sessions']!==2 || $weeks[7]['minutes']!==80) {fwrite(STDERR,'Falha nos indicadores de treino semanal');exit(1);}
if (tier_has('basic','manual') || !tier_has('pro','manual') || !tier_has('plus','manual')) {fwrite(STDERR,'Falha na restrição por plano');exit(1);}
echo "OK — evolução semanal e regras de planos verificadas.
";
