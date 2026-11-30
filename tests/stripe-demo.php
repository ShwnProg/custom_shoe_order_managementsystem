<?php
require __DIR__.'/../autoload.php';
require_once __DIR__.'/../config/custom_requests.php';
require_once __DIR__.'/../config/ready_orders.php';
$source = (string)$conn->query('SELECT DATABASE()')->fetchColumn();
$testDb = 'veltra_stripe_test_'.bin2hex(random_bytes(5));
$created = false; $checks = 0;
$originalStripeKey = getenv('STRIPE_SECRET_KEY');
$keepFixture = false;
function check(bool $ok, string $message): void { global $checks; if (!$ok) throw new RuntimeException($message); $checks++; }
function rejects(Closure $fn, string $message): void { try { $fn(); } catch (DomainException $e) { check(true,$message); return; } throw new RuntimeException($message); }
try {
    $usersDefinition = $conn->query('SHOW CREATE TABLE users')->fetch(PDO::FETCH_NUM)[1];
    $conn->exec('CREATE DATABASE '.$testDb.' CHARACTER SET utf8mb4'); $created = true;
    $conn->exec('USE '.$testDb); $conn->exec($usersDefinition); $conn->exec('ALTER TABLE users DROP COLUMN role');
    $conn->exec(file_get_contents(__DIR__.'/../database/schema.sql'));
    foreach (['012_custom_design_requests','013_user_roles','014_manage_catalog','015_ready_pair_orders','016_ready_pair_payment_methods','017_cart_checkout','018_studio_saved_designs','025_admin_security','020_admin_operations','021_stripe_demo','022_stripe_card_fields','026_payment_environments','023_product_deletion','024_variant_management'] as $m) $conn->exec(file_get_contents(__DIR__.'/../database/migrations/'.$m.'.sql'));
    $ops = new AdminOperations($conn);
    foreach (['customer','other','admin'] as $who) $ops->query("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,'Test',?,'unused','09123456789','2000-01-01',?)",[$who,$who.'@example.test',$who==='admin'?'admin':'customer']);
    $owner = (int)$conn->query("SELECT user_id FROM users WHERE firstname='customer'")->fetchColumn();
    $other = (int)$conn->query("SELECT user_id FROM users WHERE firstname='other'")->fetchColumn();
    $admin = (int)$conn->query("SELECT user_id FROM users WHERE role='admin'")->fetchColumn();
    $variant = (int)$conn->query('SELECT id FROM product_variants LIMIT 1')->fetchColumn();
    $ops->query('UPDATE product_variants SET stock_quantity=100 WHERE id=?',[$variant]); // Independent payment scenarios need their own available pairs.
    putenv('STRIPE_SECRET_KEY=sk_test_fixture');
    putenv('STRIPE_PUBLISHABLE_KEY=pk_test_fixture');
    $sessions=[]; $creations=0; $timeout=false;
    $transport = function($method,$path,$fields,$key) use (&$sessions,&$creations,&$timeout): array {
        if ($method==='POST' && $path==='checkout/sessions') {
            if (!isset($sessions[$key])) {
                $creations++;
                $sessions[$key]=['id'=>'cs_test_'.$key,'url'=>'https://checkout.stripe.com/c/pay/'.$key,'livemode'=>false,'mode'=>'payment','currency'=>'php',
                    'amount_total'=>$fields['line_items'][0]['price_data']['unit_amount'],'client_reference_id'=>$key,'metadata'=>['veltra_attempt'=>$key],
                    'status'=>'open','payment_status'=>'unpaid','payment_intent'=>'pi_'.$key];
            }
            if ($timeout) { $timeout=false; throw new DomainException('Simulated connection loss.'); }
            return $sessions[$key];
        }
        foreach ($sessions as $k=>$s) if (str_contains($path,$s['id'])) {
            if (str_ends_with($path,'/expire')) $sessions[$k]['status']='expired';
            return $sessions[$k];
        }
        throw new RuntimeException('Unexpected Stripe request.');
    };
    $gateway = new StripePayments($conn,$transport);
    $ready = function() use ($ops,$owner,$variant,$conn): int {
        $snapshot=json_encode(array_intersect_key((new ReadyPairOrders($conn))->selection($variant),array_flip(['name','slug','sku','color','eu_size'])));
        $ops->query("INSERT INTO ready_pair_orders(user_id,variant_id,checkout_key,product_snapshot,quantity,unit_centavos,subtotal_centavos,total_centavos,fulfillment,payment_method,contact_name,contact_phone) VALUES(?,?,?,?,1,150000,150000,150000,'pickup','card','Test customer','09123456789')",[$owner,$variant,bin2hex(random_bytes(16)),$snapshot]);
        return (int)$conn->lastInsertId();
    };
    $request = function(string $status) use ($ops,$owner,$conn): int {
        $ops->query("INSERT INTO custom_design_requests(user_id,submission_key,shoe_source,notes,status) VALUES(?,?,'own','Demo',?)",[$owner,bin2hex(random_bytes(16)),$status]);
        $id=(int)$conn->lastInsertId();
        $ops->query("INSERT INTO custom_request_quotes VALUES(?,75000,0,0,'','','')",[$id]); return $id;
    };
    check(StripePayments::available($conn),'test mode enabled');
    $id=$ready(); rejects(fn()=>$gateway->start('ready',$id,$other),'ownership enforced');
    $url=$gateway->start('ready',$id,$owner); $a=$gateway->active('ready',$id); $key=$a['id'];
    check(str_starts_with($url,'https://checkout.stripe.com/'),'hosted checkout URL');
    check($sessions[$key]['amount_total']===150000,'amount comes from order');
    check($gateway->start('ready',$id,$owner)===$url && $creations===1,'retry reuses checkout');
    rejects(fn()=>StripePayments::guardManual($conn,'ready',$id),'manual entry blocked while open');
    rejects(fn()=>$ops->act('ready',$id,$owner,false,'cancel',['work_version'=>'1','reason'=>'test']),'cancellation blocked while open');
    check($gateway->refresh($key,$owner)==='open' && $ops->totals('ready',$id)['received']===0,'unpaid return does not credit');
    rejects(fn()=>$gateway->refresh($key,$other),'return ownership enforced');
    foreach (['livemode'=>true,'amount_total'=>1,'currency'=>'usd','client_reference_id'=>'wrong'] as $field=>$bad) {
        $good=$sessions[$key][$field]; $sessions[$key][$field]=$bad;
        rejects(fn()=>$gateway->refresh($key,$owner),'mismatch rejected: '.$field); $sessions[$key][$field]=$good;
    }
    $sessions[$key]['status']='complete'; $sessions[$key]['payment_status']='paid';
    check($gateway->refresh($key,$owner)==='paid','paid session confirmed');
    check($gateway->refresh($key,$owner)==='paid' && $ops->totals('ready',$id)['received']===150000,'duplicate return one credit');
    check($ops->order('ready',$id)['status']==='paid','ready order advanced');
    rejects(fn()=>$gateway->start('ready',$id,$owner),'paid order cannot pay twice');
    $event=['livemode'=>false,'type'=>'checkout.session.completed','data'=>['object'=>$sessions[$key]]];
    $gateway->handleEvent($event); $gateway->handleEvent($event);
    check((int)$ops->query('SELECT COUNT(*) FROM admin_payments WHERE order_id=? AND order_kind=\'ready\'',[$id])->fetchColumn()===1,'duplicate webhook one credit');
    $id2=$ready(); $gateway->start('ready',$id2,$owner); $a2=$gateway->active('ready',$id2);
    check($gateway->close($a2['id'],$owner)==='expired' && !$gateway->active('ready',$id2),'close expires remote session');
    StripePayments::guardManual($conn,'ready',$id2); check(true,'manual flow unblocked');
    $gateway->start('ready',$id2,$owner); check($gateway->active('ready',$id2)['id']!==$a2['id'],'fresh attempt after close');
    $id3=$request('quoted'); rejects(fn()=>$gateway->start('request',$id3,$owner),'quote must be accepted');
    $ops->query("UPDATE custom_design_requests SET status='accepted' WHERE id=?",[$id3]);
    $gateway->start('request',$id3,$owner); $a3=$gateway->active('request',$id3);
    $sessions[$a3['id']]['status']='complete'; $sessions[$a3['id']]['payment_status']='paid';
    $gateway->refresh($a3['id'],$owner);
    check((bool)$ops->order('request',$id3)['payment_verified'],'accepted quote verified');
    $id4=$ready(); $timeout=true; $before=$creations;
    rejects(fn()=>$gateway->start('ready',$id4,$owner),'connection loss surfaced');
    $gateway->start('ready',$id4,$owner); check($creations===$before+1,'timeout preserves idempotency key');
    $id5=$ready(); $gateway->start('ready',$id5,$owner); $a5=$gateway->active('ready',$id5);
    $ops->query("UPDATE ready_pair_orders SET status='cancelled' WHERE id=?",[$id5]);
    $sessions[$a5['id']]['status']='complete'; $sessions[$a5['id']]['payment_status']='paid';
    check($gateway->refresh($a5['id'],$owner)==='attention','late collection needs reconciliation');
    check($gateway->refresh($a5['id'],$owner)==='attention' && $ops->totals('ready',$id5)['received']===0,'late collection not automatically credited');
    $id6=$ready(); $ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,reference,status,payment_date,submitted_by,submission_key) VALUES('ready',?,'payment',100,'gcash','proof','pending',CURRENT_DATE(),?,?)",[$id6,$owner,bin2hex(random_bytes(16))]);
    rejects(fn()=>$gateway->start('ready',$id6,$owner),'pending proof blocks checkout');
    $id7=$ready(); $timeout=true;
    rejects(fn()=>$gateway->start('ready',$id7,$owner),'lost response before completion');
    $a7=$gateway->active('ready',$id7); $sessions[$a7['id']]['status']='complete'; $sessions[$a7['id']]['payment_status']='paid';
    rejects(fn()=>$gateway->start('ready',$id7,$owner),'completed lost response recovered');
    check($ops->order('ready',$id7)['status']==='paid','lost completed checkout credits once');
    $id8=$ready(); $timeout=true;
    rejects(fn()=>$gateway->start('ready',$id8,$owner),'lost response before expiration');
    $a8=$gateway->active('ready',$id8); $sessions[$a8['id']]['status']='expired';
    rejects(fn()=>$gateway->start('ready',$id8,$owner),'expired lost response recovered');
    check(!$gateway->active('ready',$id8),'expired lost checkout releases manual payment');
    $intents=[]; $cardTimeout=false; $cardCreates=0;
    $cardTransport=function($method,$path,$fields,$key)use(&$intents,&$cardTimeout,&$cardCreates):array {
        if($method==='POST'&&$path==='payment_intents') {
            $attempt=$fields['metadata']['veltra_card'];
            if(!isset($intents[$attempt])) {$cardCreates++;$intents[$attempt]=['id'=>'pi_'.$attempt,'livemode'=>false,'amount'=>$fields['amount'],'currency'=>'php','metadata'=>['veltra_card'=>$attempt],'status'=>'requires_payment_method','client_secret'=>'pi_'.$attempt.'_secret_fixture','amount_received'=>0];}
            if($cardTimeout){$cardTimeout=false;throw new DomainException('Simulated lost response.');}
            return $intents[$attempt];
        }
        foreach($intents as $id=>$intent)if(str_contains($path,$intent['id'])){if(str_ends_with($path,'/cancel'))$intents[$id]['status']='canceled';return $intents[$id];}
        throw new RuntimeException('Unexpected Intent request.');
    };
    $cards=new StripeCardPayments($conn,$cardTransport);$cardOrder=$ready();
    check(StripeCardPayments::available($conn),'inline card available');
    check(array_keys(ReadyPairOrders::checkoutMethods($conn))===['card','cod'],'card and COD only');
    rejects(fn()=>$cards->start('ready',$cardOrder,$other),'card owner checked');
    $prepared=$cards->start('ready',$cardOrder,$owner);$ca=$cards->active('ready',$cardOrder);$cid=$ca['id'];
    check($intents[$cid]['amount']===150000,'card amount comes from database');
    check(str_contains($prepared['client_secret'],'_secret_'),'card confirmation secret returned only to owner');
    $cards->start('ready',$cardOrder,$owner);check($cardCreates===1,'card retries reuse Intent');
    check($cards->refresh($cid,$owner)==='requires_payment_method'&&$ops->totals('ready',$cardOrder)['received']===0,'declined/unpaid card does not credit');
    rejects(fn()=>StripePayments::guardManual($conn,'ready',$cardOrder),'open card blocks manual operations');
    rejects(fn()=>$gateway->start('ready',$cardOrder,$owner),'open inline card blocks hosted checkout');
    rejects(fn()=>$cards->start('ready',$id2,$owner),'open hosted checkout blocks inline card');
    foreach(['livemode'=>true,'amount'=>1,'currency'=>'usd'] as $field=>$bad){$good=$intents[$cid][$field];$intents[$cid][$field]=$bad;rejects(fn()=>$cards->refresh($cid,$owner),'card mismatch rejected: '.$field);$intents[$cid][$field]=$good;}
    $intents[$cid]['status']='succeeded';$intents[$cid]['amount_received']=1;
    rejects(fn()=>$cards->refresh($cid,$owner),'received amount checked');
    $intents[$cid]['amount_received']=150000;
    check($cards->refresh($cid,$owner)==='succeeded','card success confirmed');
    check($cards->refresh($cid,$owner)==='succeeded'&&$ops->totals('ready',$cardOrder)['received']===150000,'card return counted once');
    $cardEvent=['livemode'=>false,'type'=>'payment_intent.succeeded','data'=>['object'=>$intents[$cid]]];$cards->handleEvent($cardEvent);$cards->handleEvent($cardEvent);
    check((int)$ops->query("SELECT COUNT(*) FROM admin_payments WHERE order_kind='ready' AND order_id=?",[$cardOrder])->fetchColumn()===1,'card webhook duplicates counted once');
    $cardOrder2=$ready();$cards->start('ready',$cardOrder2,$owner);$ca2=$cards->active('ready',$cardOrder2);
    check($cards->close($ca2['id'],$owner)==='canceled'&&!$cards->active('ready',$cardOrder2),'close card releases order');
    $cardOrder3=$ready();$cardTimeout=true;rejects(fn()=>$cards->start('ready',$cardOrder3,$owner),'card timeout reported');$beforeCard=$cardCreates;$cards->start('ready',$cardOrder3,$owner);check($cardCreates===$beforeCard,'card timeout retry idempotent');
    $cardRequest=$request('accepted');$cards->start('request',$cardRequest,$owner);$car=$cards->active('request',$cardRequest);$intents[$car['id']]['status']='succeeded';$intents[$car['id']]['amount_received']=75000;$cards->refresh($car['id'],$owner);
    check((bool)$ops->order('request',$cardRequest)['payment_verified'],'inline card verifies quote');
    $cardOrder4=$ready();$cards->start('ready',$cardOrder4,$owner);$ca4=$cards->active('ready',$cardOrder4);$ops->query("UPDATE ready_pair_orders SET status='cancelled' WHERE id=?",[$cardOrder4]);$intents[$ca4['id']]['status']='succeeded';$intents[$ca4['id']]['amount_received']=150000;
    check($cards->refresh($ca4['id'],$owner)==='attention'&&$ops->totals('ready',$cardOrder4)['received']===0,'late card collection held for review');
    $body=json_encode($event); $now=time(); $secret='whsec_fixture'; $sig=hash_hmac('sha256',$now.'.'.$body,$secret);
    check(StripePayments::webhookEvent($body,'t='.$now.',v1=bad,v1='.$sig,$secret)['type']==='checkout.session.completed','signed webhook accepted');
    rejects(fn()=>StripePayments::webhookEvent($body.' ','t='.$now.',v1='.$sig,$secret),'tampered body rejected');
    rejects(fn()=>StripePayments::webhookEvent($body,'t='.$now.',v1='.$sig,$secret,$now+301),'old signature rejected');
    putenv('STRIPE_SECRET_KEY=sk_live_fixture'); check(!StripePayments::available($conn),'live keys disabled');
    rejects(fn()=>$gateway->start('ready',$ready(),$owner),'live key cannot create checkout');
    if (in_array('--stripe-smoke',$argv,true)) {
        putenv('STRIPE_SECRET_KEY='.$originalStripeKey);
        $remote = new StripePayments($conn);
        $smokeId=$ready();
        $checkoutUrl=$remote->start('ready',$smokeId,$owner);
        check(str_starts_with($checkoutUrl,'https://checkout.stripe.com/'),'real sandbox API created checkout');
        $remoteAttempt=$remote->active('ready',$smokeId);
        check($remote->refresh($remoteAttempt['id'],$owner)==='open','real sandbox API retrieves unpaid checkout');
        check($remote->close($remoteAttempt['id'],$owner)==='expired','real sandbox API expires checkout');
        $remoteCard=new StripeCardPayments($conn);
        $remoteCardId=$ready();$remoteCardPrepared=$remoteCard->start('ready',$remoteCardId,$owner);
        check(isset($remoteCardPrepared['client_secret']),'real sandbox creates inline card Intent');
        check($remoteCard->refresh($remoteCardPrepared['attempt'],$owner)==='requires_payment_method','real sandbox retrieves unpaid Intent');
        check($remoteCard->close($remoteCardPrepared['attempt'],$owner)==='canceled','real sandbox cancels unpaid Intent');
    }
    if (in_array('--browser-fixture',$argv,true)) {
        $ops->query('UPDATE users SET password=?',[password_hash('Stripe-browser-fixture-47',PASSWORD_DEFAULT)]);
        $fixtureReady=$ready(); $fixtureQuoted=$request('quoted'); $fixtureAccepted=$request('accepted');
        // A mock-created session is only persisted in this isolated test database.
        putenv('STRIPE_SECRET_KEY=sk_test_fixture');
        $fixtureOpen=$ready(); $gateway->start('ready',$fixtureOpen,$owner);
        $fixtureAttempt=$gateway->active('ready',$fixtureOpen)['id'];
        (new AdminSettings($ops))->shop($admin,['delivery_fee'=>'125','payment_instructions'=>'','contact'=>'Test shop contact','pickup'=>'Test pickup location','settings_version'=>'0']);
        $fixtureCardOpen=$ready();$cards->start('ready',$fixtureCardOpen,$owner);
        $keepFixture=true;
        echo json_encode(['database'=>$testDb,'ready'=>$fixtureReady,'quoted'=>$fixtureQuoted,'accepted'=>$fixtureAccepted,'open'=>$fixtureOpen,'card_open'=>$fixtureCardOpen,'paid'=>$cardOrder,'reconcile'=>$cardOrder4,'attempt'=>$fixtureAttempt,'variant'=>$variant]).PHP_EOL;
    } else echo json_encode(['passed'=>$checks,'database'=>'isolated fixtures','real_money'=>false]).PHP_EOL;
} finally {
    if ($created && !$keepFixture && preg_match('/^veltra_stripe_test_[a-f0-9]{10}$/D',$testDb)) { $conn->exec('USE `'.$source.'`'); $conn->exec('DROP DATABASE '.$testDb); }
}
