<?php
declare(strict_types=1);

/** API Groq via PHP; servidor valida e restringe os resultados antes de salvar. */
function groq_complete(array $messages,bool $jsonMode=false,array $settings=[]): string {
    $key=trim(env('GROQ_API_KEY'));
    must($key!=='','IA indisponível. Configure GROQ_API_KEY no .env do servidor.');
    must(function_exists('curl_init'),'Habilite a extensão cURL do PHP no XAMPP.');
    // Uma semana completa pode exigir mais tempo que uma mensagem de chat.
    if (function_exists('set_time_limit')) @set_time_limit(120);
    $model=trim(env('GROQ_MODEL','openai/gpt-oss-120b'));
    must($model!=='' && strlen($model)<=150,'Modelo Groq inválido.');
    // GPT-OSS usa parte dos tokens para raciocinar. 1800 tokens eram insuficientes
    // para JSON de uma semana completa; use um orçamento independente por operação.
    $maxTokens=(int)($settings['max_tokens']??2400);
    $maxTokens=max(512,min(12000,$maxTokens));
    $payload=['model'=>$model,'messages'=>$messages,'temperature'=>0.3,'max_completion_tokens'=>$maxTokens,'stream'=>false];
    if (str_starts_with($model,'openai/gpt-oss-')) {
        $payload['reasoning_effort']='low';
        $payload['reasoning_format']='hidden';
    }
    if ($jsonMode) $payload['response_format']=['type'=>'json_object'];
    $encoded=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    $curl=curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($curl,[
        CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_POSTFIELDS=>$encoded,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],
        CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>(int)($settings['timeout']??80),CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS
    ]);
    $result=curl_exec($curl);$code=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);
    must($result!==false,'Falha de comunicação com a Groq. Confira internet e cURL.');
    if (in_array($code,[401,403],true)) throw new RuntimeException('Groq recusou a chave. Gere uma chave nova e configure o .env.');
    if ($code===404) throw new RuntimeException('Modelo Groq não encontrado. Confira GROQ_MODEL.');
    if ($code===429) throw new RuntimeException('Limite da API Groq atingido. Tente mais tarde.');
    if ($code===400) throw new RuntimeException('A Groq recusou o formato enviado (HTTP 400). Confira o modelo configurado e tente novamente.');
    if ($code>=500) throw new RuntimeException('A Groq está temporariamente indisponível (HTTP '.$code.'). Tente novamente.');
    must($code>=200 && $code<300,'A API Groq retornou HTTP '.$code.'.');
    $obj=json_decode((string)$result,true);
    $answer=trim((string)($obj['choices'][0]['message']['content']??''));
    $finish=$obj['choices'][0]['finish_reason']??null;
    if ($finish==='length') throw new RuntimeException('A IA não terminou a resposta. Tente novamente com menos dias ou altere o modelo.');
    must($answer!=='','A Groq não retornou conteúdo válido. Tente novamente ou verifique o modelo no .env.');
    return $answer;
}
function groq_json(array $messages,array $settings=[]): array {
    $raw=groq_complete($messages,true,$settings);
    $data=json_decode($raw,true);
    must(is_array($data),'Resposta de IA fora do formato esperado. Não foi salva.');
    return $data;
}
function ai_wellness_context(): array {
    $profile=one('SELECT * FROM wellness_profiles WHERE user_id=?',[user_id()]);
    must($profile!==null,'Preencha primeiro suas estatísticas.');
    $user=current_user();$age=age_years($user['birth_date']??null);
    must($age!==null,'Data de nascimento necessária.');
    return [$profile,$age];
}
function action_ai_send(): string {
    require_feature('ai');
    $message=post_string('message',1200);
    must($message!=='' && mb_strlen($message)<=1200,'Escreva uma pergunta de até 1.200 caracteres.');
    $history=all('SELECT role,content FROM ai_messages WHERE user_id=? ORDER BY id DESC LIMIT 12',[user_id()]);
    [$profile,$age]=ai_wellness_context();
    $sys='Você é Fit Zone AI, assistente educativo, não um personal nem nutricionista humano. Responda em português de forma clara e responsável. Evite promessas, diagnósticos, prescrição clínica e dietas extremas. Não forneça orientações para substituir profissionais. Não peça dados sensíveis.';
    if ($age<18) $sys.=' O aluno é menor de 18 anos: não forneça dietas individualizadas, cálculos de calorias ou emagrecimento, metas de peso ou treino de alta intensidade sem avaliação profissional; ofereça somente educação geral sobre movimento, alimentação e bem-estar.';
    $messages=[['role'=>'system','content'=>$sys]];
    foreach (array_reverse($history) as $h) $messages[]=['role'=>$h['role'],'content'=>$h['content']];
    $messages[]=['role'=>'user','content'=>$message];
    $answer=groq_complete($messages);
    db()->beginTransaction();
    try {
       q("INSERT INTO ai_messages (user_id,role,content) VALUES (?,'user',?)",[user_id(),$message]);
       q("INSERT INTO ai_messages (user_id,role,content) VALUES (?,'assistant',?)",[user_id(),$answer]);
       db()->commit();
    } catch(Throwable $e) {db()->rollBack();throw $e;}
    return $answer;
}
function action_ai_clear(): void {require_feature('ai');q('DELETE FROM ai_messages WHERE user_id=?',[user_id()]);flash('success','Seu histórico de chat foi excluído.');}
function action_ai_generate_meals(): void {
    require_feature('ai');
    [$profile,$age]=ai_wellness_context();
    must($age>=18,'Para menores de 18 anos, a alimentação nesta plataforma oferece somente orientações gerais, sem geração de cardápio individualizado. Consulte um nutricionista.');
    $context=[
      'idade'=>$age,'objetivo'=>$profile['goal'],'nivel_atividade'=>$profile['activity_level'],
      'metabolismo_basal_estimado_educativo'=>$profile['bmr_estimate']===null?null:(float)$profile['bmr_estimate']
    ];
    $types=['breakfast','morning_snack','lunch','afternoon_snack','dinner','supper'];
    $data=groq_json([
      ['role'=>'system','content'=>'Você fornece apenas ideias alimentares educativas para adultos, sem prescrever necessidades calóricas, porções rígidas, suplementação ou metas de peso. Não inclua números de kcal ou restrições extremas. Retorne somente JSON válido no formato {"title":"Sugestões da semana","meals":{"breakfast":"texto","morning_snack":"texto","lunch":"texto","afternoon_snack":"texto","dinner":"texto","supper":"texto"}}. Cada sugestão 1-3 frases, alternativas de alimentos comuns no Brasil. Nunca se identifique como nutricionista.'],
      ['role'=>'user','content'=>'Sugira refeições variadas, respeitando este objetivo e contexto geral: '.json_encode($context,JSON_UNESCAPED_UNICODE)]
    ]);
    must(isset($data['meals']) && is_array($data['meals']),'A IA não retornou refeições estruturadas.');
    foreach ($types as $t) {
        $value=$data['meals'][$t]??null;
        must(is_string($value) && mb_strlen(trim($value))>=10 && mb_strlen($value)<=1000,'Uma das sugestões alimentares retornou dados inválidos.');
        must(!preg_match('/\b\d{3,5}\s*(?:kcal|calorias)\b/iu',$value),'Resposta com metas calóricas incompatíveis. Gere outra sugestão.');
    }
    $title=trim((string)($data['title']??'Sugestões alimentares da IA'));
    $title=mb_substr($title?:'Sugestões alimentares da IA',0,120);
    db()->beginTransaction();
    try {
       q("INSERT INTO meal_plans (user_id,title,educational_only,source) VALUES (?,?,1,'ai')",[user_id(),$title]);
       $pid=(int)db()->lastInsertId();
       foreach ($types as $t) q('INSERT INTO meal_plan_items (meal_plan_id,meal_type,suggestions) VALUES (?,?,?)',[$pid,$t,trim($data['meals'][$t])]);
       db()->commit();
    } catch(Throwable $e) {db()->rollBack();throw $e;}
    flash('success','Sugestões da IA adicionadas à sua página de alimentação. Revise com um nutricionista.');
}
/**
 * Preferências do formulário. Sem notas médicas ou números corporais na solicitação.
 * A API não recebe peso, altura, data de nascimento nem outras informações sensíveis.
 */
function fitzone_workout_preferences(array $input): array {
    $days=filter_var($input['training_days']??null,FILTER_VALIDATE_INT);
    must($days!==false && $days>=1 && $days<=6,'Escolha entre 1 e 6 dias de treino por semana.');
    $allowed=[
      'goal'=>['strength','hypertrophy','weight_loss','endurance','conditioning'],
      'level'=>['beginner','intermediate','advanced'],
      'duration'=>['30','45','60','75'],
      'equipment'=>['full','machines','mixed'],
      'cardio'=>['auto','before','after','none'],
      'impact'=>['regular','low'],
      'focus'=>['balanced','upper','lower','fullbody']
    ];
    $prefs=['training_days'=>(int)$days];
    foreach($allowed as $key=>$options) {
        $value=trim((string)($input[$key]??''));
        must(in_array($value,$options,true),'Selecione uma opção válida para '.$key.'.');
        $prefs[$key]=$value;
    }
    return $prefs;
}
function fitzone_workout_weekdays(int $count): array {
    return [1=>[1],2=>[1,4],3=>[1,3,5],4=>[1,2,4,5],5=>[1,2,3,4,5],6=>[1,2,3,4,5,6]][$count]??[1,3,5];
}
/** Validação estrita do JSON da Groq antes de gravar qualquer dado. */
function fitzone_validate_ai_week(array $result,array $catalog,array $prefs): array {
    $byId=[];foreach($catalog as $exercise) $byId[(int)$exercise['id']]=$exercise;
    $days=$result['days']??null;
    $expected=fitzone_workout_weekdays($prefs['training_days']);
    must(is_array($days) && count($days)===count($expected),'A IA não retornou todos os dias do treino. Tente gerar novamente.');
    $validated=[];
    foreach($days as $index=>$day) {
        must(is_array($day),'A IA retornou um dia de treino inválido.');
        $weekday=filter_var($day['day_of_week']??null,FILTER_VALIDATE_INT);
        must($weekday!==false && $weekday===$expected[$index],'A IA retornou dias diferentes do solicitado.');
        $items=$day['exercises']??null;
        must(is_array($items) && count($items)>=3 && count($items)<=6,'Cada dia precisa ter de 3 a 6 exercícios.');
        $title=trim((string)($day['title']??''));
        $warmup=trim((string)($day['warmup']??''));
        $notes=trim((string)($day['notes']??''));
        must(mb_strlen($title)>=3 && mb_strlen($title)<=90,'A IA retornou um título inválido.');
        must(mb_strlen($warmup)<=180 && mb_strlen($notes)<=200,'Descrição do treino muito extensa.');
        $seen=[];$validItems=[];
        foreach($items as $item) {
            must(is_array($item),'Exercício retornado em formato inválido.');
            $id=filter_var($item['id']??null,FILTER_VALIDATE_INT);
            $sets=filter_var($item['sets']??null,FILTER_VALIDATE_INT);
            $rest=filter_var($item['rest_seconds']??null,FILTER_VALIDATE_INT);
            $reps=trim((string)($item['reps']??''));
            must($id!==false && isset($byId[$id]),'A IA sugeriu um exercício fora do catálogo da academia.');
            must(!isset($seen[$id]),'A IA repetiu um exercício no mesmo dia.');
            must($sets!==false && $sets>=1 && $sets<=5,'Número de séries inválido.');
            must($rest!==false && $rest>=30 && $rest<=240,'Intervalo de descanso inválido.');
            must((bool)preg_match('/^\d{1,2}(?:\s*[-–]\s*\d{1,2})?(?:\s*min)?$/u',$reps) && mb_strlen($reps)<=30,'Formato de repetições inválido.');
            $seen[$id]=true;$validItems[]=['id'=>(int)$id,'sets'=>(int)$sets,'reps'=>$reps,'rest'=>(int)$rest];
        }
        $description=trim(implode(' • ',array_filter([$warmup!==''?'Preparação: '.$warmup:'',$notes])));
        $validated[]=['weekday'=>(int)$weekday,'title'=>$title,'description'=>mb_substr($description?:'Sugestão educativa, não revisada por profissional.',0,500),'exercises'=>$validItems];
    }
    return $validated;
}
function action_ai_generate_workout(): void {
    require_feature('ai');
    [$profile,$age]=ai_wellness_context();
    must($age>=18,'Treinos individualizados para menores de 18 anos precisam de acompanhamento profissional.');
    $prefs=fitzone_workout_preferences($_POST);
    $catalog=all('SELECT id,name,muscle_group FROM exercises ORDER BY id LIMIT 100');
    must(count($catalog)>=4,'Cadastre pelo menos quatro exercícios no catálogo para usar a IA.');
    $weekdayLabels=[1=>'Segunda',2=>'Terça',3=>'Quarta',4=>'Quinta',5=>'Sexta',6=>'Sábado',7=>'Domingo'];
    $weekdays=fitzone_workout_weekdays($prefs['training_days']);
    $context=[
       'dias_exatos'=>array_map(static fn(int $day): array=>['day_of_week'=>$day,'nome'=>$weekdayLabels[$day]],$weekdays),
       'objetivo'=>$prefs['goal'], 'experiencia'=>$prefs['level'],
       'duracao_minutos'=>(int)$prefs['duration'], 'estrutura'=>$prefs['equipment'],
       'foco'=>$prefs['focus'],'cardio'=>$prefs['cardio'],'impacto'=>$prefs['impact'],
       'catalogo_ids'=>$catalog
    ];
    $system=<<<'SYS'
Você é um auxiliar educativo de treinamento físico para ADULTOS. Não substitui educador físico.
Gere uma semana equilibrada com os dias EXATOS e NA ORDEM indicados em dias_exatos, respeitando recuperação e experiência. Use APENAS IDs do catálogo. Considere apenas preferências dadas; não invente lesões, condições ou dados médicos. Não prescreva cargas, teste de máximo nem resultados garantidos.
Força: para experientes, foque movimentos básicos com 3-6 repetições e repousos maiores; para iniciantes prefira faixas moderadas e técnica. Hipertrofia: aproximadamente 6-12 repetições. Resistência/condicionamento: exercícios adequados e faixas moderadas. Evite excessos e sobrecargas.
Se objetivo for conditioning ou weight_loss, inclua no texto warmup de cada dia uma sugestão suave de cardio (p.ex. caminhada/esteira/bicicleta 8-15 min) quando cabível; se cardio='before', coloque o cardio antes; se 'after', coloque depois no notes; se 'none', não imponha cardio. Ajuste exercícios e texto quando impacto='low'. Indique aquecimento leve e opção de adaptação conforme tolerância.
Produza SOMENTE um JSON válido e enxuto: {"days":[{"day_of_week":1,"title":"Treino A - ...","warmup":"...","notes":"...","exercises":[{"id":1,"sets":3,"reps":"8-12","rest_seconds":90}]}]}.
Gere EXATAMENTE o número de dias solicitados, cada dia com 3 a 6 exercícios DIFERENTES entre si, séries entre 1 e 5, descanso 30 a 240 segundos, repetições 1-20 ou '10-15 min' apenas para exercício de cardio. Não dê conselhos clínicos. Resultado é rascunho sujeito a avaliação profissional.
SYS;
    $messages=[['role'=>'system','content'=>$system],['role'=>'user','content'=>'Monte a semana a partir destas escolhas: '.json_encode($context,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]];
    // Uma tentativa extra somente se a IA retornar estrutura inadequada.
    $week=null;$lastError=null;
    for($attempt=0;$attempt<2;$attempt++) {
        try {
            $result=groq_json($messages,['max_tokens'=>10000,'timeout'=>100]);
            $week=fitzone_validate_ai_week($result,$catalog,$prefs);
            break;
        } catch(RuntimeException $err) {
            $lastError=$err;
            if ($attempt===1) break;
            // Não reenvie quando o problema for autenticação, indisponibilidade ou limite.
            if (preg_match('/chave|Limite|HTTP|cURL|Falha de comunicação|indisponível|Modelo Groq/iu',$err->getMessage())) break;
        }
    }
    if ($week===null) throw $lastError??new RuntimeException('Não foi possível montar o treino. Tente novamente.');
    db()->beginTransaction();
    try {
        foreach($week as $day) {
            q("INSERT INTO workout_plans (user_id,title,day_of_week,description,review_status,source) VALUES (?,?,?,?,'draft','ai')",[user_id(),$day['title'],$day['weekday'],$day['description']]);
            $planId=(int)db()->lastInsertId();
            foreach($day['exercises'] as $order=>$item) {
                q('INSERT INTO workout_plan_items (workout_plan_id,exercise_id,sets,reps,rest_seconds,sort_order) VALUES (?,?,?,?,?,?)',[$planId,$item['id'],$item['sets'],$item['reps'],$item['rest'],$order]);
            }
        }
        db()->commit();
    } catch(Throwable $err) {db()->rollBack();throw $err;}
    flash('success','Sua semana de '.$prefs['training_days'].' dia(s) foi gerada e salva em Meus Treinos. Revise com um profissional antes de seguir.');
}
