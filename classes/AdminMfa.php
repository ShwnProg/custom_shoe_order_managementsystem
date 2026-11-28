<?php
/** RFC 6238: six digits, SHA-1, 30-second steps; encrypted storage and replay protection. */
final class AdminMfa
{
 public function __construct(private PDO $db){}
 public static function secret(): string {
  $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$bits='';foreach(str_split(random_bytes(20)) as $b)$bits.=str_pad(decbin(ord($b)),8,'0',STR_PAD_LEFT);
  $result='';foreach(str_split($bits,5) as $part)$result.=$alphabet[bindec($part)];return $result;
 }
 private static function decode(string $secret): string {
  $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$bits='';foreach(str_split($secret) as $letter){$i=strpos($alphabet,$letter);if($i===false)throw new DomainException('Invalid authenticator setup.');$bits.=str_pad(decbin($i),5,'0',STR_PAD_LEFT);}
  $result='';foreach(str_split($bits,8) as $part)if(strlen($part)===8)$result.=chr(bindec($part));return $result;
 }
 public static function code(string $secret,int $time,int $digits=6): string {
  $step=intdiv($time,30);$hash=hash_hmac('sha1',pack('N2',intdiv($step,4294967296),$step%4294967296),self::decode($secret),true);
  $offset=ord($hash[19])&15;$v=unpack('N',substr($hash,$offset,4))[1]&0x7fffffff;return str_pad((string)($v%(10**$digits)),$digits,'0',STR_PAD_LEFT);
 }
 private static function step(string $secret,string $code,?int $now=null): ?int {
  if(!preg_match('/^\d{6}$/D',$code))return null;$now??=time();foreach([0,-1,1] as $offset){$at=$now+$offset*30;if(hash_equals(self::code($secret,$at),$code))return intdiv($at,30);}return null;
 }
 private static function encrypt(string $secret): string {
  $iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($secret,'aes-256-gcm',AuthSecurity::key(),OPENSSL_RAW_DATA,$iv,$tag,'VELTRA admin MFA');if($cipher===false)throw new RuntimeException('Authenticator encryption unavailable.');return base64_encode($iv.$tag.$cipher);
 }
 private static function decrypt(string $value): string {
  $d=base64_decode($value,true);if($d===false||strlen($d)<29)throw new RuntimeException('Authenticator unavailable.');$s=openssl_decrypt(substr($d,28),'aes-256-gcm',AuthSecurity::key(),OPENSSL_RAW_DATA,substr($d,0,12),substr($d,12,16),'VELTRA admin MFA');if($s===false)throw new RuntimeException('Authenticator unavailable.');return $s;
 }
 public function enrolled(int $id): bool {$q=$this->db->prepare('SELECT 1 FROM admin_mfa WHERE user_id=?');$q->execute([$id]);return (bool)$q->fetchColumn();}
 public function enroll(int $id,string $secret,string $code,?int $now=null): array {
  $step=self::step($secret,$code,$now);if($step===null)throw new DomainException('Enter the current six-digit authenticator code.');
  $codes=[];for($i=0;$i<8;$i++)$codes[]=bin2hex(random_bytes(6));$q=$this->db->prepare('INSERT INTO admin_mfa(user_id,encrypted_secret,recovery_hashes,last_step) VALUES(?,?,?,?)');
  try{$q->execute([$id,self::encrypt($secret),json_encode(array_map(static fn($c)=>hash('sha256',$c),$codes)),$step]);}catch(PDOException $e){if($e->getCode()==='23000')throw new DomainException('An authenticator is already configured.');throw $e;}return $codes;
 }
 public function verify(int $id,string $code,?int $now=null): bool {
  $this->db->beginTransaction();try{
   $q=$this->db->prepare('SELECT * FROM admin_mfa WHERE user_id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch();$valid=false;
   if($r){$step=self::step(self::decrypt($r['encrypted_secret']),$code,$now);
    if($step!==null&&$step>(int)$r['last_step']){$q=$this->db->prepare('UPDATE admin_mfa SET last_step=? WHERE user_id=?');$q->execute([$step,$id]);$valid=true;}
    elseif(preg_match('/^[a-f0-9]{12}$/D',$code)){$hashes=json_decode($r['recovery_hashes'],true);foreach($hashes as $i=>$hash)if(hash_equals($hash,hash('sha256',$code))){unset($hashes[$i]);$q=$this->db->prepare('UPDATE admin_mfa SET recovery_hashes=? WHERE user_id=?');$q->execute([json_encode(array_values($hashes)),$id]);$valid=true;break;}}
   }$this->db->commit();return $valid;
  }catch(Throwable $e){$this->db->rollBack();throw $e;}
 }
}
