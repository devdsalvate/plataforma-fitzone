<?php
declare(strict_types=1);

function action_student_request_plan(): void {
    require_role('student');
    must(has_onboard(),'Complete suas estatísticas antes de contratar um plano.');
    $offer=one('SELECT o.*,p.code AS plan_code FROM plan_offers o JOIN plans p ON p.id=o.plan_id WHERE o.id=? AND o.active=1 AND p.active=1',[post_int('offer_id')]);
    must($offer!==null,'Oferta indisponível.');
    $addon=isset($_POST['plus_personal']);
    must(!$addon || $offer['plan_code']==='plus','Personal Plus só pode ser contratado com o plano Plus.');
    must(!current_membership_for(),'Você já possui uma matrícula ativa. Solicite alteração à administração.');
    must(!one("SELECT id FROM memberships WHERE user_id=? AND status='suspended' AND access_after_payment=1",[user_id()]),'Sua matrícula já foi aprovada e aguarda pagamento na academia.');
    must(!one("SELECT id FROM membership_requests WHERE user_id=? AND status='pending'",[user_id()]),'Já existe uma solicitação pendente. A administração precisa analisá-la.');
    q("INSERT INTO membership_requests (user_id,offer_id,plus_personal,status) VALUES (?,?,?,'pending')",[user_id(),$offer['id'],$addon?1:0]);
    flash('success','Pedido enviado! A administração foi avisada no painel. Acompanhe o status nesta página; não houve cobrança automática.');
}
function create_membership_from_offer(int $student,int $offerId,bool $plusPersonal,?int $trainerId,string $start,int $billingDay,bool $awaitPayment=true): int {
    $offer=one('SELECT o.*,p.code AS plan_code FROM plan_offers o JOIN plans p ON p.id=o.plan_id WHERE o.id=? AND o.active=1 AND p.active=1',[$offerId]);
    must($offer!==null,'Oferta inativa ou inexistente.');
    must(valid_date($start),'Informe a data correta.');
    must($billingDay>=1 && $billingDay<=28,'O vencimento deve estar entre os dias 1 e 28.');
    if ($plusPersonal) {
      must($offer['plan_code']==='plus','O adicional de personal exige plano Plus.');
      must($trainerId && one('SELECT id FROM personal_trainers WHERE id=? AND active=1',[$trainerId]),'Escolha um Personal Plus ativo.');
    } else $trainerId=null;
    $months=term_months($offer['term']);
    $price=offer_total($offer,$plusPersonal);
    $end=$months>1?(new DateTimeImmutable($start))->modify('+'.$months.' months -1 day')->format('Y-m-d'):null;
    q("UPDATE memberships SET status='ended',end_date=? WHERE user_id=? AND status IN ('active','suspended')",[$start,$student]);
    q('INSERT INTO memberships (user_id,plan_id,monthly_price,status,start_date,billing_day,offer_id,billing_interval_months,contract_end_date,plus_personal,plus_trainer_id,access_after_payment) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',[
       $student,$offer['plan_id'],$price,$awaitPayment?'suspended':'active',$start,$billingDay,$offer['id'],$months,$end,$plusPersonal?1:0,$trainerId,$awaitPayment?1:0
    ]);
    $mid=(int)db()->lastInsertId();
    $period=substr($start,0,7).'-01';
    $due=max($start,substr($start,0,7).'-'.str_pad((string)$billingDay,2,'0',STR_PAD_LEFT));
    q("INSERT INTO invoices (membership_id,period_month,due_date,amount,status) VALUES (?,?,?,?,'pending')",[$mid,$period,$due,$price]);
    audit('membership.assigned','membership',$mid,['offer'=>$offerId,'term'=>$offer['term'],'plus_personal'=>$plusPersonal,'await_payment'=>$awaitPayment]);
    return $mid;
}
function action_admin_process_request(): void {
    require_role('admin');
    $id=post_int('request_id');$decision=post_string('decision',10);
    must(in_array($decision,['approve','reject'],true),'Decisão inválida.');
    $start=post_string('start_date',10)?:date('Y-m-d');
    $day=post_int('billing_day')?:10;$trainer=post_int('trainer_id')?:null;
    db()->beginTransaction();
    try {
      $request=one("SELECT * FROM membership_requests WHERE id=? FOR UPDATE",[$id]);
      must($request && $request['status']==='pending','Solicitação já processada.');
      if ($decision==='approve') {
        create_membership_from_offer((int)$request['user_id'],(int)$request['offer_id'],(bool)$request['plus_personal'],$trainer,$start,$day,true);
      }
      q('UPDATE membership_requests SET status=?,handled_by=?,handled_at=NOW() WHERE id=?',[$decision==='approve'?'approved':'rejected',user_id(),$id]);
      audit('request.'.($decision==='approve'?'approved':'rejected'),'membership_request',$id);
      db()->commit();
    } catch(Throwable $ex) {db()->rollBack();throw $ex;}
    flash('success',$decision==='approve'?'Solicitação aprovada; cobrança pendente criada. Liberação após o pagamento.':'Solicitação recusada.');
}
function action_admin_update_offer(): void {
    require_role('admin');$offerId=post_int('offer_id');$price=money_input('price_total');
    must((float)$price>0,'Valor deve ser positivo.');
    $offer=one('SELECT * FROM plan_offers WHERE id=?',[$offerId]);
    must($offer!==null,'Oferta não localizada.');
    q('UPDATE plan_offers SET price_total=?,active=? WHERE id=?',[$price,isset($_POST['active'])?1:0,$offerId]);
    audit('offer.updated','plan_offer',$offerId,['old'=>$offer['price_total'],'new'=>$price]);
    flash('success','Preço alterado somente para novos contratos; contratos e pagamentos já existentes foram preservados.');
}
function action_admin_reset_student_password(): void {
    require_role('admin');$id=post_int('student_id');
    must(one("SELECT id FROM users WHERE id=? AND role='student'",[$id])!==null,'Aluno não encontrado.');
    $temporary=bin2hex(random_bytes(9));
    q('UPDATE users SET password_hash=?,must_change_password=1 WHERE id=?',[password_hash($temporary,PASSWORD_DEFAULT),$id]);
    audit('student.password_reset','user',$id);
    flash('success','Senha temporária do aluno (exibida uma única vez): '.$temporary.' — informe-a por canal seguro. O aluno precisará criar outra senha no primeiro acesso. Senhas anteriores NÃO podem ser visualizadas.');
}
function action_admin_toggle_student(): void {
    require_role('admin');$id=post_int('student_id');
    $u=one("SELECT id,active FROM users WHERE id=? AND role='student'",[$id]);must($u!==null,'Aluno inválido.');
    $next=(int)$u['active']===1?0:1;
    q('UPDATE users SET active=? WHERE id=?',[$next,$id]);
    audit('student.access_toggled','user',$id,['active'=>$next]);
    flash('success',$next?'Conta de aluno reativada.':'Conta desativada. O aluno não poderá fazer login.');
}
function action_admin_add_trainer(): void {
    require_role('admin');$name=post_string('full_name',120);
    must(mb_strlen($name)>=3,'Informe o nome do profissional.');
    q('INSERT INTO personal_trainers (full_name) VALUES (?)',[$name]);
    audit('personal.created','personal_trainer',(int)db()->lastInsertId());
    flash('success','Personal Plus cadastrado.');
}
function action_admin_add_slot(): void {
    require_role('admin');$trainer=post_int('trainer_id');$capacity=post_int('capacity');
    $at=post_string('starts_at',16);
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$at);
    must($dt!==false && $dt->format('Y-m-d\TH:i')===$at,'Horário inválido.');
    must($dt>new DateTimeImmutable(),'Escolha um horário futuro.');
    must((int)$dt->format('i')===0,'Os atendimentos começam em horas cheias e duram 60 minutos.');
    must($capacity>=1 && $capacity<=3,'Cada horário admite de 1 a 3 alunos.');
    must(one('SELECT id FROM personal_trainers WHERE id=? AND active=1',[$trainer])!==null,'Personal Plus indisponível.');
    q('INSERT INTO personal_slots (trainer_id,starts_at,capacity) VALUES (?,?,?)',[$trainer,$dt->format('Y-m-d H:i:s'),$capacity]);
    audit('personal.slot_created','personal_slot',(int)db()->lastInsertId(),['trainer'=>$trainer,'capacity'=>$capacity]);
    flash('success','Horário de 60 minutos criado.');
}
function action_student_book_personal(): void {
    $membership=require_feature('personal');
    $slotId=post_int('slot_id');
    db()->beginTransaction();
    try {
      $slot=one('SELECT * FROM personal_slots WHERE id=? AND active=1 AND starts_at>NOW() FOR UPDATE',[$slotId]);
      must($slot!==null && (int)$slot['trainer_id']===(int)$membership['plus_trainer_id'],'Horário indisponível para seu Personal Plus.');
      must(!one("SELECT b.id FROM personal_bookings b WHERE b.membership_id=? AND b.status='booked' AND b.slot_id=?",[$membership['id'],$slotId]),'Você já reservou este horário.');
      $count=(int)scalar("SELECT COUNT(*) FROM personal_bookings WHERE slot_id=? AND status='booked'",[$slotId]);
      must($count<(int)$slot['capacity'],'Horário lotado. Escolha outro.');
      must(!one("SELECT b.id FROM personal_bookings b JOIN personal_slots s ON s.id=b.slot_id WHERE b.membership_id=? AND b.status='booked' AND s.starts_at=?",[$membership['id'],$slot['starts_at']]),'Você já possui um atendimento nesse horário.');
      q("INSERT INTO personal_bookings (slot_id,membership_id,status) VALUES (?,?,'booked') ON DUPLICATE KEY UPDATE status='booked'",[$slotId,$membership['id']]);
      db()->commit();
    } catch(Throwable $e) {db()->rollBack();throw $e;}
    flash('success','Atendimento do Personal Plus reservado.');
}
function action_student_cancel_personal(): void {
    $membership=require_feature('personal');
    q("UPDATE personal_bookings b JOIN personal_slots s ON s.id=b.slot_id SET b.status='canceled' WHERE b.id=? AND b.membership_id=? AND s.starts_at>NOW()",[post_int('booking_id'),$membership['id']]);
    flash('success','Reserva cancelada.');
}
