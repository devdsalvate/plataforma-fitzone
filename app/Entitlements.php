<?php
declare(strict_types=1);

function age_years(?string $date): ?int {
    if (!$date || !valid_date($date)) return null;
    $born=new DateTimeImmutable($date);
    $now=new DateTimeImmutable('today');
    if ($born>$now) return null;
    return $born->diff($now)->y;
}
function has_onboard(int $uid=0): bool {
    return one('SELECT user_id FROM wellness_profiles WHERE user_id=?',[$uid?:user_id()])!==null;
}
function current_membership_for(int $uid=0): ?array {
    return one("SELECT m.*,p.code AS plan_code,p.name AS plan_name,o.term AS offer_term,o.price_total AS base_offer_price,t.full_name AS trainer_name
       FROM memberships m JOIN plans p ON p.id=m.plan_id
       LEFT JOIN plan_offers o ON o.id=m.offer_id
       LEFT JOIN personal_trainers t ON t.id=m.plus_trainer_id
       WHERE m.user_id=? AND m.status='active' AND m.start_date<=CURDATE()
       AND (m.end_date IS NULL OR m.end_date>=CURDATE())
       AND (m.contract_end_date IS NULL OR m.contract_end_date>=CURDATE())
       ORDER BY m.id DESC LIMIT 1",[$uid?:user_id()]);
}
function tier_code(?array $membership): string {
    if (!$membership) return 'none';
    $code=(string)($membership['plan_code']??'');
    if (in_array($code,['basic','pro','plus'],true)) return $code;
    return match(mb_strtolower((string)($membership['plan_name']??''))) {
       'plus','black'=>'plus','pro','premium'=>'pro',default=>'basic'
    };
}
function tier_has(string $tier,string $feature): bool {
    return match($feature) {
        'community' => in_array($tier,['basic','pro','plus'],true),
        'manual' => in_array($tier,['pro','plus'],true),
        'ai' => $tier==='plus',
        'personal' => $tier==='plus',
        default => false
    };
}
function feature_name(string $feature): string {
    return ['community'=>'comunidade','manual'=>'treinos e alimentação manuais','ai'=>'inteligência artificial','personal'=>'Personal Plus'][$feature]??$feature;
}
function require_feature(string $feature): array {
    require_role('student');
    must(student_has_consent(),'Aceite a política de privacidade nas configurações.');
    must(has_onboard(),'Preencha primeiro suas estatísticas iniciais.');
    $membership=current_membership_for();
    must(tier_has(tier_code($membership),$feature),'Seu plano atual não inclui '.feature_name($feature).'. Consulte Minha matrícula.');
    if ($feature==='personal') must($membership && (int)$membership['plus_personal']===1 && $membership['plus_trainer_id']!==null,'O Personal Plus exige o adicional de R$ 40/mês e um profissional atribuído pela administração.');
    return $membership;
}
function term_label(string $term): string {return ['monthly'=>'Mensal sem fidelidade','semester'=>'Semestral (6 meses)','annual'=>'Anual (12 meses)'][$term]??$term;}
function term_months(string $term): int {return ['monthly'=>1,'semester'=>6,'annual'=>12][$term]??1;}
function surcharge_for_term(string $term): string {
    return number_format(term_months($term)*40,2,'.','');
}
function offer_total(array $offer, bool $personal): string {
    return number_format((float)$offer['price_total'] + ($personal && $offer['plan_code']==='plus' ? 40*term_months($offer['term']) : 0),2,'.','');
}
function offers_available(): array {
    return all("SELECT o.*,p.name AS plan_name,p.code AS plan_code,p.benefits,p.description FROM plan_offers o
      JOIN plans p ON p.id=o.plan_id WHERE o.active=1 AND p.active=1 AND p.code IN ('basic','pro','plus')
      ORDER BY FIELD(p.code,'basic','pro','plus'),FIELD(o.term,'monthly','semester','annual')");
}
