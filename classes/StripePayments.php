<?php

/** Sandbox-only Stripe Checkout. All credits require a server-retrieved paid session. */
final class StripePayments
{
    private AdminOperations $ops;
    public function __construct(private PDO $db, private ?Closure $transport = null)
    {
        $this->ops = new AdminOperations($db);
    }

    public static function installed(PDO $db): bool
    {
        return AdminOperations::enabled($db) && (bool)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='stripe_demo_checkouts'")->fetchColumn();
    }

    public static function available(PDO $db): bool
    {
        return PaymentEnvironment::configured() && self::installed($db);
    }

    public function active(string $kind, int $id): ?array
    {
        if (!self::installed($this->db)) return null;
        return $this->ops->query("SELECT * FROM stripe_demo_checkouts WHERE order_kind=? AND order_id=? AND state IN ('creating','open') ORDER BY created_at DESC LIMIT 1", [$kind,$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function guardManual(PDO $db, string $kind, int $id): void
    {
        if ((new self($db))->active($kind,$id) || (new StripeCardPayments($db))->active($kind,$id)) throw new DomainException('A card payment is open. Check or close it in Payments before changing payment or cancelling the order.');
    }

    public static function caBundle(): ?string
    {
        $configured=trim((string)getenv('STRIPE_CA_BUNDLE'));
        if ($configured!=='') {
            if (!is_file($configured) || !is_readable($configured)) throw new DomainException('The Stripe certificate bundle is unavailable. Check STRIPE_CA_BUNDLE on the server.');
            return $configured;
        }
        foreach ([ini_get('curl.cainfo'),getenv('CURL_CA_BUNDLE'),getenv('SSL_CERT_FILE')] as $candidate) {
            if (is_string($candidate) && $candidate!=='' && is_file($candidate) && is_readable($candidate)) return $candidate;
        }
        // Standalone Windows PHP often has no CA path; Git maintains a trusted Mozilla bundle.
        $gitBundle='C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt';
        return PHP_OS_FAMILY==='Windows' && is_readable($gitBundle)?$gitBundle:null;
    }

    public function api(string $method, string $path, array $fields = [], ?string $key = null): array
    {
        $secret = (string)getenv('STRIPE_SECRET_KEY');
        if (!PaymentEnvironment::configured()) throw new DomainException('Card payments are not configured for this environment.');
        if ($this->transport) return ($this->transport)($method,$path,$fields,$key);
        if (!function_exists('curl_init')) throw new DomainException('Stripe requires PHP cURL.');
        $caBundle=self::caBundle();
        $curl = curl_init('https://api.stripe.com/v1/'.$path);
        $headers = ['Stripe-Version: 2025-02-24.acacia'];
        if ($key !== null) $headers[] = 'Idempotency-Key: veltra-demo-'.$key;
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_USERPWD=>$secret.':',CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        if ($caBundle!==null) curl_setopt($curl,CURLOPT_CAINFO,$caBundle);
        if ($method==='POST') curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($fields)]);
        $raw = curl_exec($curl); $status = curl_getinfo($curl,CURLINFO_HTTP_CODE); $error = curl_errno($curl); curl_close($curl);
        if ($raw===false || $status<200 || $status>=300) {
            // Never log provider payloads, authorization headers, or API keys.
            error_log('Stripe demo API request failed; HTTP '.(int)$status.', cURL '.$error);
            throw new DomainException($error===60?'The server could not verify Stripe\'s certificate. Configure a trusted STRIPE_CA_BUNDLE and retry. Your order is saved.':($status===0?'VELTRA could not connect to Stripe. Check the server internet connection, then continue checkout to retry safely. Your order is saved.':'Stripe could not complete this request. Please retry. Your order is saved.'),(int)$status);
        }
        $result = json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if (!is_array($result)) throw new DomainException('Stripe returned an invalid response. Please retry.');
        return $result;
    }

    public function baseUrl(): string
    {
        $base = rtrim((string)(getenv('STRIPE_RETURN_BASE_URL') ?: 'http://localhost:8000'.app_base_url()),'/');
        $url = parse_url($base);
        if (!$url || empty($url['host']) || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])
            || !(($url['scheme']??'')==='https' || (($url['scheme']??'')==='http' && in_array($url['host'],['localhost','127.0.0.1'],true)))) {
            throw new DomainException('Configure a valid STRIPE_RETURN_BASE_URL for card payments.');
        }
        return $base;
    }

    private function eligible(string $kind, array $order): int
    {
        $work = $this->ops->work($kind,$order,true);
        if (($kind==='request' && $order['status']!=='accepted') || ($kind==='ready' && $order['status']!=='awaiting_payment')
            || $work['legacy_verified'] || $order['due_centavos']===false) throw new DomainException('This order is not awaiting payment.');
        if ($this->ops->query("SELECT 1 FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending' AND entry_kind='payment'",[$kind,$order['id']])->fetchColumn()) throw new DomainException('Your payment proof is already under review.');
        $amount = (int)$order['due_centavos']-$this->ops->totals($kind,(int)$order['id'])['received'];
        if ($amount<1) throw new DomainException('This order is already paid.');
        (new OrderReservations($this->db))->ensure($kind,$order,(int)$order['user_id']);
        return $amount;
    }

    public function start(string $kind, int $id, int $owner): string
    {
        if (!self::available($this->db)) throw new DomainException('Card payments are unavailable.');
        if ((new StripeCardPayments($this->db))->active($kind,$id)) throw new DomainException('An inline card payment is already open. Continue it from Payments.');
        $this->ops->order($kind,$id,$owner);
        $prior = $this->active($kind,$id);
        if ($prior && $prior['session_id']) $this->refresh($prior['id'],$owner);
        $base = $this->baseUrl();
        $this->db->beginTransaction();
        try {
            $order = $this->ops->order($kind,$id,$owner,true);
            if(DeliveryWorkflow::managed($order)&&($order['payment_method']??'card')==='cod')throw new DomainException('This order uses Cash on Delivery.');
            if((new StripeCardPayments($this->db))->active($kind,$id))throw new DomainException('An inline card payment is already open. Continue it from Payments.');
            $amount = $this->eligible($kind,$order);
            $attempt = $this->active($kind,$id);
            if (!$attempt) {
                $attempt = ['id'=>bin2hex(random_bytes(16)), 'amount_centavos'=>$amount,'expires_at'=>time()+3600,'session_id'=>null,'return_base'=>$base,'environment'=>PaymentEnvironment::mode()];
                $this->ops->query('INSERT INTO stripe_demo_checkouts(id,order_kind,order_id,user_id,amount_centavos,expires_at,return_base,environment) VALUES(?,?,?,?,?,?,?,?)',[$attempt['id'],$kind,$id,$owner,$amount,$attempt['expires_at'],$base,$attempt['environment']]);
            }
            PaymentEnvironment::check($attempt);
            if ((int)$attempt['amount_centavos']!==$amount) throw new DomainException('Close the previous checkout before paying the updated balance.');
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
        if (!empty($attempt['checkout_url'])) return $attempt['checkout_url'];
        $return = $attempt['return_base'].'/controllers/stripe_payment.php';
        try { $session = $this->api('POST','checkout/sessions',[
            'mode'=>'payment','payment_method_types'=>['card'],'client_reference_id'=>$attempt['id'],
            'metadata'=>['veltra_attempt'=>$attempt['id']],
            'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>'php','unit_amount'=>$amount,
                'product_data'=>['name'=>'VELTRA / '.($kind==='ready'?'VP-':'VR-').str_pad((string)$id,5,'0',STR_PAD_LEFT)]]]],
            'expires_at'=>(int)$attempt['expires_at'],
            'success_url'=>$return.'?action=return&attempt='.$attempt['id'].'&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'=>$return.'?action=return&attempt='.$attempt['id'],
        ],$attempt['id']); } catch (DomainException $e) {
            // A definite rejected request has no checkout; uncertain network outcomes retain the retry key.
            if (in_array($e->getCode(),[400,401,403,404,422],true)) $this->ops->query("UPDATE stripe_demo_checkouts SET state='expired' WHERE id=? AND session_id IS NULL AND state='creating'",[$attempt['id']]);
            throw $e;
        }
        $this->validate($attempt,$session);
        if (in_array($session['status']??'',['complete','expired'],true)) {
            // Recover a session that completed/expired after an earlier response was lost.
            $this->ops->query('UPDATE stripe_demo_checkouts SET session_id=? WHERE id=?',[$session['id'],$attempt['id']]);
            $state=$this->settle($attempt['id'],$session);
            throw new DomainException($state==='expired'?'The previous checkout expired. You can start a new checkout.':($state==='paid'?'Your payment is already confirmed.':'This checkout needs a payment status check.'));
        }
        if (!is_string($session['url']??null) || !str_starts_with($session['url'],'https://checkout.stripe.com/')) throw new DomainException('Stripe did not provide a valid checkout address.');
        $this->ops->query("UPDATE stripe_demo_checkouts SET session_id=?,checkout_url=?,state=IF(state='creating','open',state) WHERE id=?",[$session['id'],$session['url'],$attempt['id']]);
        return $session['url'];
    }

    private function validate(array $attempt, array $session): void
    {
        PaymentEnvironment::check($attempt);
        if (($session['livemode']??null)!==PaymentEnvironment::live() || ($session['mode']??'')!=='payment'
            || ($session['currency']??'')!=='php' || (int)($session['amount_total']??0)!==(int)$attempt['amount_centavos']
            || ($session['client_reference_id']??'')!==$attempt['id'] || ($session['metadata']['veltra_attempt']??'')!==$attempt['id']
            || !preg_match(PaymentEnvironment::live()?'/^cs_live_[A-Za-z0-9]+$/D':'/^cs_test_[A-Za-z0-9]+$/D',(string)($session['id']??''))
            || (!empty($attempt['session_id']) && $attempt['session_id']!==$session['id'])) throw new DomainException('Stripe payment details do not match this order.');
    }

    public function attempt(string $id, ?int $owner = null): array
    {
        $row = $this->ops->query('SELECT * FROM stripe_demo_checkouts WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
        if (!$row || ($owner!==null && (int)$row['user_id']!==$owner)) throw new DomainException('Checkout not found.');
        PaymentEnvironment::check($row);
        return $row;
    }

    public function refresh(string $id, ?int $owner = null): string
    {
        $attempt = $this->attempt($id,$owner);
        if (in_array($attempt['state'],['paid','attention'],true)) return $attempt['state'];
        if (!$attempt['session_id']) throw new DomainException('Checkout creation is still pending. Use Continue checkout to retry safely.');
        $session = $this->api('GET','checkout/sessions/'.rawurlencode($attempt['session_id']));
        return $this->settle($id,$session);
    }

    /** Called only with a session fetched from Stripe's authenticated API. */
    private function settle(string $id, array $session): string
    {
        $initial = $this->attempt($id);
        $this->validate($initial,$session);
        $this->db->beginTransaction();
        try {
            // Same lock order as manual operations: order first, attempt second.
            $order = $this->ops->order($initial['order_kind'],(int)$initial['order_id'],null,true);
            $attempt = $this->ops->query('SELECT * FROM stripe_demo_checkouts WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if (in_array($attempt['state'],['paid','attention'],true)) { $this->db->commit(); return $attempt['state']; }
            $this->validate($attempt,$session);
            $state = ($session['status']??'')==='expired'?'expired':'open';
            if (($session['status']??'')==='complete' && ($session['payment_status']??'')==='paid') {
                $reference = $session['payment_intent']??'';
                if (!is_string($reference) || !preg_match('/^pi_[A-Za-z0-9]+$/D',$reference)) throw new DomainException('Stripe payment reference is missing.');
                $kind = $attempt['order_kind']; $orderId = (int)$attempt['order_id']; $owner = (int)$attempt['user_id'];
                $balance = (int)$order['due_centavos']-$this->ops->totals($kind,$orderId)['received'];
                // Preserve late payments for admin review rather than over-crediting a changed/cancelled order.
                $credit = ($kind==='ready'?$order['status']==='awaiting_payment':$order['status']==='accepted') && $balance===(int)$attempt['amount_centavos'];
                if ($credit) { try { (new OrderReservations($this->db))->ensure($kind,$order,$owner); } catch (DomainException) { $credit=false; } }
                $this->ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,reference,reference_key,status,payment_date,submitted_by,verified_at,reason,submission_key) VALUES(?,?,'payment',?,'card',?,?,?,CURRENT_DATE(),?,IF(?=1,NOW(),NULL),?,?)",[
                    $kind,$orderId,$attempt['amount_centavos'],$reference,hash('sha256','stripe-demo:'.$reference),$credit?'verified':'pending',$owner,(int)$credit,
                    $credit?'Card payment confirmed automatically by Stripe.':'Card payment requires admin reconciliation.',$id]);
                if ($credit) {
                    (new OrderReservations($this->db))->deadline($kind,$orderId,false);
                    if ($kind==='ready') $this->ops->query("UPDATE ready_pair_orders SET status='paid' WHERE id=?",[$orderId]);
                    else $this->ops->query('UPDATE custom_design_requests SET payment_verified=1,version=version+1 WHERE id=?',[$orderId]);
                }
                $this->ops->work($kind,$order,true);
                $this->ops->query('UPDATE admin_order_work SET version=version+1 WHERE order_kind=? AND order_id=?',[$kind,$orderId]);
                $this->ops->audit($owner,$kind,$orderId,$credit?'Card payment confirmed':'Card payment needs reconciliation',null,['session'=>$session['id'],'centavos'=>(int)$attempt['amount_centavos'],'test_mode'=>!PaymentEnvironment::live()]);
                $state = $credit?'paid':'attention';
            }
            $this->ops->query('UPDATE stripe_demo_checkouts SET state=? WHERE id=?',[$state,$id]);
            $kind=$initial['order_kind'];$orderId=(int)$initial['order_id'];
            if($state==='expired'&&$this->ops->totals($kind,$orderId)['received']===0&&($kind==='ready'?$order['status']==='awaiting_payment':$order['status']==='accepted')&&!$this->active($kind,$orderId)&&!(new StripeCardPayments($this->db))->active($kind,$orderId))(new OrderReservations($this->db))->release($kind,$order,(int)$order['user_id'],'Expired unpaid checkout');
            $this->db->commit(); return $state;
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    public function close(string $id, int $owner): string
    {
        $attempt = $this->attempt($id,$owner);
        if (!$attempt['session_id']) {
            // An API timeout may have created a session. Retry with its original idempotency key first.
            $this->start($attempt['order_kind'],(int)$attempt['order_id'],$owner);
            $attempt = $this->attempt($id,$owner);
        }
        $state = $this->refresh($id,$owner);
        if ($state!=='open') return $state;
        try { $this->api('POST','checkout/sessions/'.rawurlencode($attempt['session_id']).'/expire'); }
        catch (DomainException $e) { if ($this->refresh($id,$owner)==='open') throw $e; }
        return $this->refresh($id,$owner);
    }

    public static function webhookEvent(string $body, string $header, string $secret, ?int $now = null): array
    {
        if (!str_starts_with($secret,'whsec_')) throw new DomainException('Webhook signing secret is not configured.');
        $timestamp = null; $signatures = [];
        foreach (explode(',',$header) as $part) {
            [$name,$value] = array_pad(explode('=',trim($part),2),2,'');
            if ($name==='t' && ctype_digit($value)) $timestamp = (int)$value;
            if ($name==='v1') $signatures[] = $value;
        }
        if (!$timestamp || abs(($now??time())-$timestamp)>300) throw new DomainException('Invalid webhook timestamp.');
        $expected = hash_hmac('sha256',$timestamp.'.'.$body,$secret); $valid = false;
        foreach ($signatures as $signature) $valid = hash_equals($expected,$signature) || $valid;
        if (!$valid) throw new DomainException('Invalid webhook signature.');
        $event = json_decode($body,true,512,JSON_THROW_ON_ERROR);
        if (!is_array($event) || ($event['livemode']??null)!==PaymentEnvironment::live()) throw new DomainException('Payment event environment mismatch.');
        return $event;
    }

    public function handleEvent(array $event): void
    {
        if (!in_array($event['type']??'',['checkout.session.completed','checkout.session.async_payment_succeeded','checkout.session.expired'],true)) return;
        $session = $event['data']['object']??[];
        $id = $session['metadata']['veltra_attempt']??'';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D',$id)) return; // Another app's checkout.
        $attempt = $this->attempt($id);
        if (!empty($attempt['session_id']) && $attempt['session_id']!==($session['id']??'')) throw new DomainException('Webhook session mismatch.');
        $remote = $this->api('GET','checkout/sessions/'.rawurlencode((string)$session['id']));
        $this->validate($attempt,$remote);
        if (!$attempt['session_id']) $this->ops->query('UPDATE stripe_demo_checkouts SET session_id=? WHERE id=? AND session_id IS NULL',[$remote['id'],$id]);
        if ($attempt['state']!=='attention') $this->settle($id,$remote);
    }
}
