// Disposable local browser-review fixture. Stop this process to remove its database.
const {fixture}=require('../tests/helpers/fixture.cjs');
(async()=>{
 const f=await fixture();
 f.php(`$owner=(int)$conn->query("SELECT user_id FROM users WHERE firstname='customer'")->fetchColumn();$r=new CustomDesignRequests($conn);for($i=0;$i<27;$i++)$r->submit($owner,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>['request_details'=>['contact_name'=>'Preview Customer','contact_phone'=>'09123456789','fulfillment'=>'pickup','delivery_address'=>'']],'notes'=>'Preview design '.($i+1),'images'=>[]]);$a=(int)$conn->query("SELECT user_id FROM users WHERE role='admin'")->fetchColumn();$ops=new AdminOperations($conn);$ops->audit($owner,'request',1,'Reference design submitted',null,[]);`);
 require('node:fs').mkdirSync('artifacts/readiness',{recursive:true});require('node:fs').writeFileSync('artifacts/readiness/preview.json',JSON.stringify({url:f.server.url,database:f.database}));
 f.php(`$requests=new CustomDesignRequests($conn);$r=$requests->find(1,null);$requests->change(1,1,true,$r['version'],'quote',['customization_cost'=>'100','delivery_cost'=>'0','payment_instructions'=>'Test fixture only: pay at shop','shoe_instructions'=>'Bring shoes to the demo shop']);$r=$requests->find(1,null);$requests->change(1,2,false,$r['version'],'accept',[]);$ready=new ReadyPairOrders($conn);$ready->createLines(2,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','payment_method'=>'cod','delivery_centavos'=>'12500','contact_name'=>'Preview Customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address'],12500);`);
 console.log(JSON.stringify({url:f.server.url,email:'admin@example.test',password:f.password}));
 let closing=false;const close=async()=>{if(closing)return;closing=true;await f.close();process.exit(0);};
 process.on('SIGINT',close);process.on('SIGTERM',close);process.stdin.on('end',close);process.stdin.resume();process.stdin.on('data',data=>{if(data.toString().includes('close'))close();});
})().catch(e=>{console.error(e.message);process.exit(1);});
