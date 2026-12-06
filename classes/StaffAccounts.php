<?php
final class StaffAccounts
{
    public function __construct(private PDO $db) {}
    public function create(int $actor, array $in): int {
        if (!AdminAccess::allowed($this->db,$actor)) throw new DomainException('Admin access required.');
        $text=static function(string $key,int $max) use($in): string {
            $value=is_string($in[$key]??null)?trim($in[$key]):'';
            if($value===''||mb_strlen($value)>$max) throw new DomainException('Enter valid Staff account details.');
            return $value;
        };
        $first=$text('firstname',50);$last=$text('lastname',50);$email=mb_strtolower($text('email',200));
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email address.');
        $password=$in['password']??null;
        if(!is_string($password)||strlen($password)<8||strlen($password)>72||$password!==($in['confirm_password']??null)) throw new DomainException('Use matching passwords between 8 and 72 characters.');
        $ops=new AdminOperations($this->db);$this->db->beginTransaction();
        try {
            if($ops->query('SELECT user_id FROM users WHERE email=? LIMIT 1',[$email])->fetchColumn()) throw new DomainException('This email is already registered. Use a separate Staff email.');
            $q=$this->db->prepare("INSERT INTO users(firstname,lastname,name,email,password,role,active) VALUES(?,?,?,?,?,'staff',1)");
            $q->execute([$first,$last,mb_substr($first.' '.$last,0,150),$email,password_hash($password,PASSWORD_DEFAULT)]);
            $id=(int)$this->db->lastInsertId();
            $ops->audit($actor,'account',$id,'Staff account created',[],['role'=>'staff','active'=>1]);
            $this->db->commit();return $id;
        } catch(Throwable $e) {
            if($this->db->inTransaction())$this->db->rollBack();
            if($e instanceof PDOException && (int)($e->errorInfo[1]??0)===1062) throw new DomainException('This email is already registered. Use a separate Staff email.');
            throw $e;
        }
    }
    public function change(int $actor,array $in): void {
        if(!AdminAccess::allowed($this->db,$actor))throw new DomainException('Admin access required.');
        $id=filter_var($in['staff_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $target=$in['account_action']??'';if(!$id||!in_array($target,['activate','deactivate'],true))throw new DomainException('Choose Activate or Deactivate for a Staff account.');
        $ops=new AdminOperations($this->db);$this->db->beginTransaction();
        try{
            $user=$ops->query('SELECT role,active,session_version FROM users WHERE user_id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if($user&&(string)$user['session_version']!==($in['account_version']??''))throw new DomainException('This account changed. Reload first.');
            if(!$user||$user['role']!=='staff'||$id===$actor)throw new DomainException('Choose an existing Staff account.');
            if($target==='deactivate'&&$ops->query("SELECT 1 FROM admin_order_work WHERE assignee=? AND fulfillment NOT IN ('completed','cancelled') AND confirmed_at IS NOT NULL LIMIT 1 FOR UPDATE",[$id])->fetchColumn())throw new DomainException('Reassign active orders before removing Staff access.');
            if($target==='deactivate'&&RefundRequests::installed($this->db)&&$ops->query("SELECT 1 FROM refund_requests r LEFT JOIN admin_order_work w ON w.order_kind=r.order_kind AND w.order_id=r.order_id WHERE COALESCE(r.assignee,w.assignee)=? AND r.status NOT IN ('refunded','rejected') LIMIT 1",[$id])->fetchColumn())throw new DomainException('Resolve or reassign open returns and refunds before deactivating Staff.');
            $role='staff';$active=$target==='deactivate'?0:1;
            $q=$this->db->prepare('UPDATE users SET role=?,active=?,session_version=session_version+1 WHERE user_id=?');$q->execute([$role,$active,$id]);
            $ops->audit($actor,'account',$id,'Staff access '.$target,$user,['role'=>$role,'active'=>$active]);$this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
    }
}
