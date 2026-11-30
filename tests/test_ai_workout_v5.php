<?php
/** Testes sem banco de dados nem internet: exercitam entradas e resposta JSON. */
declare(strict_types=1);
require_once dirname(__DIR__).'/app/Support.php';
// Alguns ambientes de avaliação não têm mbstring; no XAMPP real é obrigatória.
if (!function_exists('mb_strlen')) { function mb_strlen(string $v): int {return strlen($v);} }
if (!function_exists('mb_substr')) { function mb_substr(string $v,int $start,int $length): string {return substr($v,$start,$length);} }
require_once dirname(__DIR__).'/app/AI.php';
function check(bool $condition,string $message): void {if (!$condition) throw new RuntimeException($message);}
function rejects(callable $test,string $message): void {$rejected=false;try{$test();}catch(RuntimeException $e){$rejected=true;}check($rejected,$message);}
$input=['training_days'=>'3','goal'=>'strength','level'=>'intermediate','duration'=>'60','equipment'=>'full','cardio'=>'auto','impact'=>'regular','focus'=>'balanced'];
$prefs=fitzone_workout_preferences($input);
check($prefs['training_days']===3,'Dias não normalizados');
check(fitzone_workout_weekdays(3)===[1,3,5],'Dia da semana incorreto');
rejects(fn()=>fitzone_workout_preferences([...$input,'training_days'=>'9']),'Dias inválidos aceitos');
rejects(fn()=>fitzone_workout_preferences([...$input,'goal'=>'invalid']),'Objetivo inválido aceito');
$catalog=[];for ($i=1;$i<=8;$i++) $catalog[]=['id'=>$i,'name'=>'Exercício '.$i,'muscle_group'=>'Geral'];
$week=['days'=>[]];
foreach ([1,3,5] as $day) $week['days'][]=['day_of_week'=>$day,'title'=>'Treino '.$day,'warmup'=>'Mobilidade leve','notes'=>'Revisão profissional necessária','exercises'=>[
    ['id'=>1,'sets'=>3,'reps'=>'6-8','rest_seconds'=>120],
    ['id'=>2,'sets'=>3,'reps'=>'8-10','rest_seconds'=>90],
    ['id'=>3,'sets'=>2,'reps'=>'10','rest_seconds'=>60]
]];
$result=fitzone_validate_ai_week($week,$catalog,$prefs);
check(count($result)===3 && $result[1]['weekday']===3,'Rotina semanal não validou');
check(count($result[0]['exercises'])===3,'Exercícios não validados');
$invalid=$week; $invalid['days'][0]['exercises'][0]['id']=999;
rejects(fn()=>fitzone_validate_ai_week($invalid,$catalog,$prefs),'ID inexistente aceito');
$invalid=$week; $invalid['days'][1]['day_of_week']=7;
rejects(fn()=>fitzone_validate_ai_week($invalid,$catalog,$prefs),'Dia diferente do solicitado aceito');
$invalid=$week; $invalid['days'][0]['exercises'][1]['id']=1;
rejects(fn()=>fitzone_validate_ai_week($invalid,$catalog,$prefs),'Duplicação de exercício aceita');
$invalid=$week; $invalid['days'][0]['exercises'][0]['sets']=999;
rejects(fn()=>fitzone_validate_ai_week($invalid,$catalog,$prefs),'Série excessiva aceita');
$invalid=$week;array_pop($invalid['days']);
rejects(fn()=>fitzone_validate_ai_week($invalid,$catalog,$prefs),'Dia faltante aceito');
echo "OK — 10 testes de validação IA Fit Zone v5 passaram.\n";
