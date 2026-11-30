<?php
declare(strict_types=1);

function action_admin_add_student(): void {
    require_role('admin');
    $uid = create_student_account(post_string('full_name',120), strtolower(post_string('email',190)), (string)($_POST['password'] ?? ''), post_string('birth_date',10) ?: null, post_string('phone',25), null, false, true);
    audit('student.created','user',$uid);
    flash('success','Aluno cadastrado. O aluno deverá aceitar a política de privacidade ao acessar sua conta.');
}
function action_admin_save_plan(): void {
    require_role('admin');
    $id = post_int('id');
    $name = post_string('name',90); must(mb_strlen($name) >= 2,'Informe o nome do plano.');
    $description = post_string('description',400);
    $benefits = post_string('benefits',3000);
    $price = money_input('monthly_price'); must((float)$price > 0, 'O valor deve ser positivo.');
    $active = isset($_POST['active']) ? 1 : 0;
    if ($id) {
        must(one('SELECT id FROM plans WHERE id=?',[$id])!==null,'Plano não encontrado.');
        q('UPDATE plans SET name=?,description=?,benefits=?,monthly_price=?,active=? WHERE id=?',[$name,$description,$benefits,$price,$active,$id]);
        audit('plan.updated','plan',$id,['name'=>$name,'price'=>$price]);
    } else {
        q('INSERT INTO plans (name,description,benefits,monthly_price,active) VALUES (?,?,?,?,?)',[$name,$description,$benefits,$price,$active]);
        audit('plan.created','plan',(int)db()->lastInsertId());
    }
    flash('success','Plano salvo. Cobranças já emitidas preservam seus valores históricos.');
}
function action_admin_membership(): void {
    require_role('admin');
    $student=post_int('student_id');
    must(one("SELECT id FROM users WHERE id=? AND role='student'",[$student])!==null,'Aluno inválido.');
    $offer=post_int('offer_id');
    $start=post_string('start_date',10)?:date('Y-m-d');
    $billing=post_int('billing_day');
    $addon=isset($_POST['plus_personal']);
    $trainer=post_int('trainer_id')?:null;
    db()->beginTransaction();
    try {
        create_membership_from_offer($student,$offer,$addon,$trainer,$start,$billing,true);
        db()->commit();
    } catch(Throwable $ex) {db()->rollBack();throw $ex;}
    flash('success','Matrícula registrada e cobrança emitida. Acesso será liberado quando o pagamento for confirmado.');
}

function action_admin_membership_status(): void {
    require_role('admin');
    $id=post_int('membership_id'); $status=post_string('status',15);
    must(in_array($status,['active','suspended','ended'],true),'Status inválido.');
    $mem=one('SELECT * FROM memberships WHERE id=?',[$id]); must($mem!==null,'Matrícula não localizada.');
    if ($status==='active') {
        must((int)$mem['access_after_payment']===0,'Primeiro registre o pagamento da cobrança inicial no Financeiro.');
        must(!one("SELECT id FROM memberships WHERE user_id=? AND id<>? AND status='active'",[$mem['user_id'],$id]),'Já existe outra matrícula ativa. Encerre-a antes de reativar esta.');
    }
    q('UPDATE memberships SET status=?,end_date=? WHERE id=?',[$status,$status==='ended'?date('Y-m-d'):null,$id]);
    audit('membership.status','membership',$id,['from'=>$mem['status'],'to'=>$status]);
    flash('success','Situação da matrícula atualizada.');
}
function action_admin_generate_invoices(): void {
    require_role('admin');
    $month=post_string('period_month',7);
    must((bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month),'Escolha mês e ano.');
    $period=$month.'-01';
    $mems=all("SELECT m.* FROM memberships m WHERE m.status IN ('active','suspended')
        AND m.start_date<=LAST_DAY(?) AND (m.end_date IS NULL OR m.end_date>=?)
        AND (m.contract_end_date IS NULL OR m.contract_end_date>=?)",[$period,$period,$period]);
    $created=0;
    db()->beginTransaction();
    try {
        foreach ($mems as $m) {
            $start=substr($m['start_date'],0,7);
            $diff=((int)substr($month,0,4)-(int)substr($start,0,4))*12+(int)substr($month,5,2)-(int)substr($start,5,2);
            if ($diff<0 || $diff % max(1,(int)$m['billing_interval_months'])!==0) continue;
            if ((int)$m['billing_interval_months']>1 && $diff>0) continue; // pagamento único, sem renovação automática
            $due=$month.'-'.str_pad((string)$m['billing_day'],2,'0',STR_PAD_LEFT);
            $stmt=q('INSERT IGNORE INTO invoices (membership_id,period_month,due_date,amount) VALUES (?,?,?,?)',[$m['id'],$period,$due,$m['monthly_price']]);
            $created+=$stmt->rowCount();
        }
        audit('invoice.batch_generated','invoice',null,['period'=>$period,'created'=>$created]);
        db()->commit();
    } catch(Throwable $ex) {db()->rollBack();throw $ex;}
    flash('success',"{$created} cobrança(s) criada(s), respeitando parcelas mensais e períodos de 6/12 meses.");
}

function action_admin_record_payment(): void {
    require_role('admin');
    $id=post_int('invoice_id'); $amount=money_input('amount');
    $when=post_string('payment_date',10); $method=post_string('payment_method',15);
    must(valid_date($when),'Data de pagamento inválida.');
    must(in_array($method,['cash','pix','card','transfer','other'],true),'Forma de pagamento inválida.');
    db()->beginTransaction();
    try {
        $inv=one('SELECT * FROM invoices WHERE id=? FOR UPDATE',[$id]);
        must($inv!==null && $inv['status']==='pending','Mensalidade não está pendente.');
        must(abs((float)$amount-(float)$inv['amount'])<0.001,'Nesta versão, registre o valor integral da mensalidade.');
        $confirmed=scalar("SELECT COUNT(*) FROM payments WHERE invoice_id=? AND status='confirmed'",[$id]);
        must(!(int)$confirmed,'Pagamento já registrado.');
        q("INSERT INTO payments (invoice_id,amount,payment_date,payment_method,notes,recorded_by) VALUES (?,?,?,?,?,?)",[$id,$amount,$when,$method,post_string('notes',250),user_id()]);
        $payId=(int)db()->lastInsertId();
        q("UPDATE invoices SET status='paid' WHERE id=?",[$id]);
        q("UPDATE memberships SET status='active',access_after_payment=0 WHERE id=? AND status='suspended' AND access_after_payment=1",[$inv['membership_id']]);
        audit('payment.recorded','payment',$payId,['invoice'=>$id,'amount'=>$amount]);
        db()->commit();
    } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
    flash('success','Pagamento confirmado e incluído nas receitas.');
}
function action_admin_void_payment(): void {
    require_role('admin');
    $id=post_int('payment_id');
    db()->beginTransaction();
    try {
        $payment=one('SELECT * FROM payments WHERE id=? FOR UPDATE',[$id]);
        must($payment!==null && $payment['status']==='confirmed','Pagamento indisponível.');
        $inv=one('SELECT * FROM invoices WHERE id=? FOR UPDATE',[$payment['invoice_id']]);
        q("UPDATE payments SET status='voided',voided_at=NOW(),voided_by=? WHERE id=?",[user_id(),$id]);
        q("UPDATE invoices SET status='pending' WHERE id=?",[$inv['id']]);
        q("UPDATE memberships SET status='suspended',access_after_payment=1 WHERE id=? AND offer_id IS NOT NULL AND DATE_FORMAT(start_date,'%Y-%m')=DATE_FORMAT(?,'%Y-%m')",[$inv['membership_id'],$inv['period_month']]);
        audit('payment.voided','payment',$id,['invoice'=>$inv['id']]);
        db()->commit();
    } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
    flash('success','Pagamento estornado administrativamente. Registro de auditoria preservado.');
}
function action_admin_edit_invoice(): void {
    require_role('admin');
    $id=post_int('invoice_id');
    $amount=money_input('amount'); must((float)$amount>0,'Valor deve ser maior que zero.'); $due=post_string('due_date',10);
    must(valid_date($due),'Data inválida.');
    $inv=one('SELECT * FROM invoices WHERE id=?',[$id]);
    must($inv!==null && $inv['status']==='pending','Apenas mensalidades pendentes podem ser editadas.');
    q('UPDATE invoices SET amount=?,due_date=? WHERE id=?',[$amount,$due,$id]);
    audit('invoice.updated','invoice',$id,['before'=>$inv['amount'],'after'=>$amount,'due'=>$due]);
    flash('success','Cobrança corrigida.');
}
function action_admin_cancel_invoice(): void {
    require_role('admin');
    $id=post_int('invoice_id'); $inv=one('SELECT * FROM invoices WHERE id=?',[$id]);
    must($inv!==null && $inv['status']==='pending','Apenas cobranças pendentes podem ser canceladas.');
    q("UPDATE invoices SET status='canceled' WHERE id=?",[$id]);
    audit('invoice.canceled','invoice',$id); flash('success','Cobrança cancelada.');
}

function action_admin_update_student(): void {
    require_role('admin');
    $id=post_int('student_id');
    $name=post_string('full_name',120);$email=strtolower(post_string('email',190));
    $phone=post_string('phone',25);
    must(mb_strlen($name)>=3 && filter_var($email,FILTER_VALIDATE_EMAIL)!==false,'Nome ou e-mail inválido.');
    must(one("SELECT id FROM users WHERE id=? AND role='student'",[$id])!==null,'Aluno não encontrado.');
    must(!one('SELECT id FROM users WHERE email=? AND id<>?',[$email,$id]),'E-mail já cadastrado.');
    q("UPDATE users SET full_name=?,email=?,phone=? WHERE id=? AND role='student'",[$name,$email,$phone?:null,$id]);
    audit('student.admin_updated','user',$id,['email'=>$email]);
    flash('success','Dados administrativos do aluno atualizados.');
}

/**
 * Exclui definitivamente uma conta de aluno sem qualquer histórico de cobrança.
 * A operação é transacional; nenhum pagamento ou nota fiscal é apagado.
 * As imagens privadas são removidas do disco APÓS a confirmação no banco.
 */
function action_admin_delete_student(): void {
    require_role('admin');
    $id = post_int('student_id');
    $confirmationEmail = strtolower(post_string('confirm_email',190));
    must($id > 0 && $id !== user_id(), 'Conta inválida para exclusão.');
    must(($_POST['confirm_delete'] ?? '') === 'yes', 'Confirme que entende que a exclusão não pode ser desfeita.');
    $images = [];

    db()->beginTransaction();
    try {
        // O bloqueio impede que novas matrículas sejam criadas ao mesmo tempo.
        $u = one("SELECT id,full_name,email FROM users WHERE id=? AND role='student' FOR UPDATE", [$id]);
        must($u !== null, 'Aluno não encontrado ou já excluído.');
        must(hash_equals(strtolower((string)$u['email']), $confirmationEmail), 'Digite o e-mail exato do aluno para confirmar.');

        $issued = (int)scalar('SELECT COUNT(*) FROM invoices i JOIN memberships m ON m.id=i.membership_id WHERE m.user_id=?', [$id]);
        must($issued === 0, 'Esta conta possui cobranças emitidas. Para preservar o histórico financeiro, use Desativar conta.');

        $avatar = one('SELECT avatar_path FROM student_profiles WHERE user_id=?', [$id]);
        if (!empty($avatar['avatar_path'])) $images[] = (string)$avatar['avatar_path'];
        foreach (all('SELECT image_path FROM posts WHERE user_id=? AND image_path IS NOT NULL', [$id]) as $post) {
            if (!empty($post['image_path'])) $images[] = (string)$post['image_path'];
        }

        // Remover referências dependentes na ordem exigida pelas FKs do schema atual.
        q('DELETE FROM post_likes WHERE user_id=?', [$id]);
        q('DELETE FROM comments WHERE user_id=?', [$id]);
        q('DELETE FROM posts WHERE user_id=?', [$id]);  // curtidas/comentários desses posts: CASCADE
        q('UPDATE posts SET workout_session_id=NULL WHERE workout_session_id IN (SELECT id FROM workout_sessions WHERE user_id=?)', [$id]);
        q('DELETE FROM workout_sessions WHERE user_id=?', [$id]); // sessões_exercícios: CASCADE
        q('DELETE FROM workout_plans WHERE user_id=?', [$id]);    // planos_exercícios: CASCADE
        q('DELETE FROM meal_plans WHERE user_id=?', [$id]);       // itens das refeições: CASCADE
        q('DELETE FROM meal_logs WHERE user_id=?', [$id]);
        q('DELETE FROM water_logs WHERE user_id=?', [$id]);
        q('DELETE FROM ai_messages WHERE user_id=?', [$id]);
        q('DELETE FROM personal_bookings WHERE membership_id IN (SELECT id FROM memberships WHERE user_id=?)', [$id]);
        q('DELETE FROM membership_requests WHERE user_id=?', [$id]);
        q('DELETE FROM memberships WHERE user_id=?', [$id]);
        q('DELETE FROM wellness_profiles WHERE user_id=?', [$id]);
        q('DELETE FROM student_checkins WHERE user_id=?', [$id]);
        q('DELETE FROM student_progress_goals WHERE user_id=?', [$id]);
        q('DELETE FROM student_profiles WHERE user_id=?', [$id]);
        q('DELETE FROM login_attempts WHERE email=?', [$u['email']]);
        q("DELETE FROM users WHERE id=? AND role='student'", [$id]);
        audit('student.deleted','user',$id,['reason'=>'admin_requested_no_financial_history']);
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        throw $ex;
    }

    // A exclusão no MySQL já foi concluída: falhas de arquivo não podem fazê-la parecer revertida.
    try {
        foreach (array_unique($images) as $path) {
            if (!preg_match('~^/uploads/([a-f0-9]{40}\.(?:jpg|png|webp))$~', $path, $match)) continue;
            $used = (int)scalar('SELECT COUNT(*) FROM posts WHERE image_path=?', [$path]);
            $used += (int)scalar('SELECT COUNT(*) FROM student_profiles WHERE avatar_path=?', [$path]);
            if ($used !== 0) continue;
            $file = dirname(__DIR__) . '/storage/uploads/' . $match[1];
            if (is_file($file) && !is_link($file) && !@unlink($file)) {
                error_log('Fit Zone: falha ao remover imagem após exclusão de aluno id=' . $id);
            }
        }
    } catch (Throwable $ex) {
        error_log('Fit Zone: falha na limpeza de imagens do aluno excluído ' . $id . ': ' . $ex->getMessage());
    }
    flash('success', 'Conta do aluno excluída permanentemente, junto com seus dados vinculados.');
}
