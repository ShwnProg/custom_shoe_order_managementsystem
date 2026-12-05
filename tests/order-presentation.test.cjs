const test=require('node:test'),assert=require('node:assert/strict'),{execFileSync}=require('node:child_process');
const {phpExecutable}=require('../tools/php-server.cjs');
test('category progress never invents quotes, payment completion, inspection or passed QC',()=>{
 const result=JSON.parse(execFileSync(phpExecutable(),['-r',`require 'classes/DeliveryWorkflow.php';require 'classes/OrderPresentation.php';$base=['status'=>'accepted','shoe_source'=>'own','payment_verified'=>0,'shoes_received'=>0,'shoes_inspected'=>0,'shoe_snapshot'=>json_encode(['request_details'=>['fulfillment'=>'pickup']])];$out=[];$make=fn($changes=[],$work=[])=>OrderPresentation::progress('request',array_replace($base,$changes),$work);
 $out['reference']=$make(['status'=>'quoted']);$out['inspection']=$make(['payment_verified'=>1,'shoes_received'=>1]);$out['catalog']=$make(['shoe_source'=>'catalog','payment_verified'=>1]);$out['studio']=$make(['shoe_source'=>'studio']);$out['legacy']=$make(['shoe_source'=>'studio','status'=>'declined']);$out['qc_fail']=$make(['status'=>'quality_check'],['qc_state'=>'fail']);$out['qc_pass']=$make(['status'=>'quality_check'],['qc_state'=>'pass']);$out['completed']=$make(['status'=>'completed']);$out['closed']=$make(['status'=>'cancelled']);$out['unknown_method']=$make(['shoe_snapshot'=>null]);$ready=['status'=>'cod_pending','fulfillment'=>'delivery','payment_method'=>'cod'];$out['cod']=OrderPresentation::progress('ready',$ready,['fulfillment'=>'packing']);$out['unpaid']=OrderPresentation::progress('ready',array_replace($ready,['status'=>'awaiting_payment','payment_method'=>'card']),['fulfillment'=>'packing']);echo json_encode($out);`],{encoding:'utf8',windowsHide:true}));
 assert.equal(result.reference.steps[result.reference.index],'Quote');
 assert.equal(result.inspection.steps[result.inspection.index],'Receive & inspect');
 assert.equal(result.catalog.steps[result.catalog.index],'Production');
 assert(!result.studio.steps.includes('Quote'));assert.equal(result.studio.steps[result.studio.index],'Payment');
 assert.equal(result.legacy.closed,false);assert.equal(result.legacy.steps[result.legacy.index],'Checkout');
 assert.equal(result.qc_fail.steps[result.qc_fail.index],'Quality check');assert.equal(result.qc_pass.steps[result.qc_pass.index],'Pickup');
 assert(result.completed.completed);assert(result.closed.closed);assert(result.unknown_method.steps.includes('Fulfillment'));
 assert(!result.cod.steps.includes('Payment'));assert(result.cod.steps.includes('Collection'));assert.equal(result.cod.steps[result.cod.index],'Preparing');
 assert.equal(result.unpaid.steps[result.unpaid.index],'Payment');
});
