<?php

/** Fixed catalog pricing for 3D orders; reference requests retain manual quotes. */
final class StudioOrders
{
    public static function fixed(array $shoe): bool { return ($shoe['pricing_mode'] ?? '') === 'fixed'; }

    public static function prepare(PDO $db, int $owner, array $draft): array {
        if (!empty($draft['quantities']) || empty($draft['designs'])) throw new DomainException('Check out 3D designs separately from ready-to-wear shoes.');
        if (count($draft['designs']) !== 1) throw new DomainException('Check out one 3D design at a time. Your other designs stay in the cart.');
        return array_replace($draft,['user'=>$owner]);
    }

    public static function legacyDraft(PDO $db, int $owner, int $id): array {
        $requests = new CustomDesignRequests($db); $order = $requests->find($id,$owner);
        if (!$order || $order['shoe_source'] !== 'studio' || !in_array($order['status'],['under_review','quoted','declined'],true)) throw new DomainException('This design is not available for checkout. Open its current details in My Orders.');
        $shoe = json_decode($order['shoe_snapshot'],true);
        if (!is_array($shoe) || !is_array($shoe['configuration'] ?? null) || empty($shoe['quantity'])) {
            throw new DomainException('The original design details are unavailable. Contact VELTRA with your order number.');
        }
        if (self::fixed($shoe)) throw new DomainException('This order has already been checked out. Continue payment from My Orders.');
        $shoe = StudioCatalog::snapshot($shoe['configuration'],(int)$shoe['quantity']) + ['request_details'=>$shoe['request_details']??[]];
        $image = $requests->image($id,'reference');
        if (!$image) throw new DomainException('This order needs a preview. Please contact VELTRA.');
        return ['key'=>bin2hex(random_bytes(16)),'user'=>$owner,'quantities'=>[],'receipt'=>[],
            'designs'=>['existing-'.$id=>['source'=>'studio','shoe'=>$shoe,'notes'=>$order['notes'],'images'=>['reference'=>$image],'existing_id'=>$id,'existing_version'=>(int)$order['version']]]];
    }

    public static function place(PDO $db, int $owner, array $draft, array $input, ?int $fee): array {
        CustomerAccess::requireOwner($db,$owner);
        if (($draft['user']??null) !== $owner || ($input['checkout_key']??null) !== ($draft['key']??null)) throw new DomainException('This checkout expired. Reopen your cart.');
        self::prepare($db,$owner,$draft);
        if ($fee!==null && $fee<0) throw new DomainException('Delivery pricing is unavailable. Please contact VELTRA.');
        if (!in_array($input['payment_method']??'', DeliveryWorkflow::installed($db)?['card','cod']:['','card','cod'],true)) throw new DomainException('Choose a supported payment option for your 3D design.');
        $details = RequestDetails::validate($input);
        if ($details['fulfillment']==='delivery' && $fee===null) throw new DomainException('Delivery pricing is unavailable. Contact VELTRA.');
        $delivery = $details['fulfillment']==='delivery' ? $fee : 0;
        if ((string)($input['delivery_centavos']??'') !== (string)($fee??0)) throw new DomainException('Delivery pricing changed. Reload checkout before ordering.');
        $requests = new CustomDesignRequests($db); $ids=[];
        $db->beginTransaction();
        try {
            // Serialize checkout attempts for the same account and submission keys.
            $lock=$db->prepare('SELECT user_id FROM users WHERE user_id=? FOR UPDATE');$lock->execute([$owner]);
            foreach ($draft['designs'] as $item=>$design) {
                $key=substr(hash('sha256',$draft['key'].':'.$item),0,32);
                $existingId=(int)($design['existing_id']??0);
                $prior=$existingId ?: $requests->submitted($owner,$key);
                if ($prior) {
                    $lock=$db->prepare('SELECT * FROM custom_design_requests WHERE id=? AND user_id=? FOR UPDATE');$lock->execute([$prior,$owner]);$old=$lock->fetch(PDO::FETCH_ASSOC);
                    if (!$old || $old['shoe_source']!=='studio') throw new DomainException('This checkout is unavailable.');
                    if (self::fixed(json_decode($old['shoe_snapshot'],true))) { $ids[]=(int)$prior; $delivery=0; continue; }
                    if (!$existingId || !in_array($old['status'],['under_review','quoted','declined'],true) || (int)$old['version'] !== ($design['existing_version']??null)) throw new DomainException('This order changed. Reopen its details before checking out.');
                }
                $shoe=StudioCatalog::snapshot($design['shoe']['configuration'],(int)$design['shoe']['quantity']);
                $total=(int)$shoe['pricing']['lineCentavos'];
                if ($total<=0 || (string)($input['design_prices'][$item]??'') !== (string)$total) throw new DomainException('Design pricing changed. Reload checkout to review the current total.');
                $shoe['pricing_mode']='fixed'; $shoe['request_details']=$details;
                $design['shoe']=$shoe;
                $id=$existingId ?: $requests->submit($owner,$key,$design);
                if(DeliveryWorkflow::installed($db)){$q=$db->prepare('UPDATE custom_design_requests SET payment_method=?,workflow_version=1 WHERE id=?');$q->execute([$input['payment_method'],$id]);}
                // Reuse the billing ledger so existing payment and refund controls stay authoritative.
                $q=$db->prepare('REPLACE INTO custom_request_quotes(request_id,customization_centavos,shoe_centavos,delivery_centavos,payment_instructions,shoe_instructions,message) VALUES(?,?,0,?,?,?,?)');
                $q->execute([$id,$total,$delivery,StripeCardPayments::INSTRUCTIONS,'','Fixed 3D catalog price confirmed at checkout.']);
                $q=$db->prepare("UPDATE custom_design_requests SET shoe_snapshot=?,status='accepted',version=version+1 WHERE id=? AND user_id=?");$q->execute([json_encode($shoe),$id,$owner]);
                $q=$db->prepare('INSERT INTO custom_request_events(request_id,actor_id,label,message) VALUES(?,?,?,?)');$q->execute([$id,$owner,'3D order placed','Calculated design price and fulfillment confirmed. Continue to payment.']);
                if (TemplateInventory::installed($db)) {
                    TemplateInventory::adjustForOrder($db, (int) $shoe['template_id'], (int) $shoe['eu_size'], -(int) $shoe['quantity'], $owner, '3D template order stock reserved', $id);
                    if (AdminOperations::enabled($db)) {
                        $ops = new AdminOperations($db);
                        $ops->work('request', $ops->order('request', $id), true);
                        $ops->query("UPDATE admin_order_work SET stock_state='reserved' WHERE order_kind='request' AND order_id=?", [$id]);
                        (new OrderReservations($db))->deadline('request', $id, ($input['payment_method'] ?? 'card') !== 'cod');
                    }
                }
                if (AdminOperations::enabled($db)) (new AdminOperations($db))->audit($owner,'request',$id,'3D order placed',null,['total_centavos'=>$total+$delivery,'pricing_mode'=>'fixed']);
                $ids[]=$id; $delivery=0; // One delivery charge for the checkout, allocated to its first order.
            }
            $db->commit(); return $ids;
        } catch(Throwable $error) { $db->rollBack(); throw $error; }
    }
}
