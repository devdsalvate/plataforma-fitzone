<?php
/** Teste offline: simula consultas e garante autorização, bloqueios e exclusão. */
declare(strict_types=1);
class MockDB {
    public bool $inTransaction=false;
    public bool $committed=false;
    public bool $rolledBack=false;
    public function beginTransaction(): void {$this->inTransaction=true;}
    public function inTransaction(): bool {return $this->inTransaction;}
    public function commit(): void {$this->inTransaction=false;$this->committed=true;}
    public function rollBack(): void {$this->inTransaction=false;$this->rolledBack=true;}
}
$GLOBALS['mockDb']=new MockDB();
$GLOBALS['fake']=['admin'=>true,'issued'=>0,'row'=>true,'queries'=>[],'flash'=>null];
function require_role(string $r): void {if (!$GLOBALS['fake']['admin'] || $r!=='admin') throw new RuntimeException('Não autorizado');}
function user_id(): int {return 1;}
function post_int(string $k): int {return (int)($_POST[$k]??0);}
function post_string(string $k, int $max=1000): string {return substr(trim((string)($_POST[$k]??'')),0,$max);}
function must(bool $b,string $m): void {if (!$b) throw new RuntimeException($m);}
function db(): MockDB {return $GLOBALS['mockDb'];}
function one(string $s, array $p=[]): ?array {
    if (str_contains($s,'FROM users')) return $GLOBALS['fake']['row']?['id'=>2,'full_name'=>'Aluno Demo','email'=>'aluno@example.test']:null;
    if (str_contains($s,'FROM student_profiles')) return ['avatar_path'=>null];
    throw new RuntimeException('SELECT inesperado: '.$s);
}
function all(string $s,array $p=[]): array {if(str_contains($s,'FROM posts')) return []; throw new RuntimeException('SELECT inesperado');}
function scalar(string $s,array $p=[]): int {if(str_contains($s,'FROM invoices')) return $GLOBALS['fake']['issued']; if(str_contains($s,'FROM posts')||str_contains($s,'FROM student_profiles')) return 0; throw new RuntimeException('COUNT inesperado');}
function q(string $s,array $p=[]): void {$GLOBALS['fake']['queries'][]=$s;}
function audit(string $a,string $t,?int $id=null,array $details=[]):void {$GLOBALS['fake']['queries'][]='AUDIT '.$a;}
function flash(string $kind,string $text):void {$GLOBALS['fake']['flash']=$kind;}
require dirname(__DIR__).'/app/Admin.php';
function runCase(bool $admin, int $invoices, string $email, bool $confirm, bool $success):void {
    $GLOBALS['mockDb']=new MockDB();
    $GLOBALS['fake']=['admin'=>$admin,'issued'=>$invoices,'row'=>true,'queries'=>[],'flash'=>null];
    $_POST=['student_id'=>'2','confirm_email'=>$email,'confirm_delete'=>$confirm?'yes':''];
    $failed=false;
    try {action_admin_delete_student();} catch(RuntimeException $e) {$failed=true;}
    if ($success && ($failed || !$GLOBALS['mockDb']->committed || !in_array("DELETE FROM users WHERE id=? AND role='student'",$GLOBALS['fake']['queries'],true))) throw new RuntimeException('Falha no cenário positivo');
    if (!$success && (!$failed || $GLOBALS['mockDb']->committed || in_array("DELETE FROM users WHERE id=? AND role='student'",$GLOBALS['fake']['queries'],true))) throw new RuntimeException('Falha no cenário bloqueado');
}
runCase(false,0,'aluno@example.test',true,false);
runCase(true,0,'errado@example.test',true,false);
runCase(true,0,'aluno@example.test',false,false);
runCase(true,2,'aluno@example.test',true,false);
runCase(true,0,'aluno@example.test',true,true);
echo "5 cenários aprovados (mock; não altera MySQL)\n";
