<?php
final class PaymentEnvironment
{
 public static function mode(): string {return getenv('PAYMENTS_MODE')?:'test';}
 public static function live(): bool {return self::mode()==='live';}
 public static function configured(bool $public=false): bool {
  if(!in_array(self::mode(),['test','live'],true))return false;
  if(self::live()&&(getenv('APP_ENV')!=='production'||getenv('PAYMENTS_LIVE_AUTHORIZED')!=='true'))return false;
  return str_starts_with((string)getenv($public?'STRIPE_PUBLISHABLE_KEY':'STRIPE_SECRET_KEY'),($public?'pk_':'sk_').(self::live()?'live_':'test_'));
 }
 public static function check(array $attempt): void {
  if(($attempt['environment']??'test')!==self::mode())throw new DomainException('This payment belongs to a different environment. Contact the shop to reconcile it.');
 }
}
