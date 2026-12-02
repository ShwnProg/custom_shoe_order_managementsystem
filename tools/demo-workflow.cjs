// Disposable demonstration only: no accounts or orders are added to the application database.
const {fixture}=require('../tests/helpers/fixture.cjs');
(async()=>{
 const f=await fixture();
 try{
  const {defaultDesign}=await import('../src/js/studio/state.js');const config=defaultDesign(101);config.size=40;
  f.run(`require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';$conn->exec('USE '.getenv('FIXTURE_DB'));
   $conn->exec("UPDATE users SET role='staff',session_version=2 WHERE user_id=3");
   $conn->exec("UPDATE users SET firstname='Demo',lastname='Staff',email='staff@example.test' WHERE user_id=3");
   $details=['contact_name'=>'Demo Customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Demo address, Maasin, Southern Leyte'];
   (new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],$details+['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cod','delivery_centavos'=>'12500'],12500);
   $shoe=StudioCatalog::snapshot(json_decode(getenv('DEMO_CONFIG'),true),1);$key=bin2hex(random_bytes(16));$image=['mime'=>'image/png','content'=>file_get_contents('assets/models/white-court-pair-preview.png')];
   StudioOrders::place($conn,2,['user'=>2,'key'=>$key,'quantities'=>[],'designs'=>['demo'=>['source'=>'studio','shoe'=>$shoe,'notes'=>'Demo custom design','images'=>['reference'=>$image]]]],$details+['checkout_key'=>$key,'payment_method'=>'cod','delivery_centavos'=>'12500','design_prices'=>['demo'=>(string)$shoe['pricing']['lineCentavos']]],12500);
   $requests=new CustomDesignRequests($conn);$id=$requests->submit(2,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>['request_details'=>$details],'notes'=>'Blue panels from the uploaded reference','images'=>['reference'=>$image]]);$r=$requests->find($id,null);
   $requests->change($id,1,true,$r['version'],'quote',['customization_cost'=>'1000','delivery_cost'=>'125','shoe_instructions'=>'Customer sends shoes to VELTRA and pays inbound shipping. Finished-order delivery is included in the quote.']);
  `,{DEMO_CONFIG:JSON.stringify(config)});
  console.log(JSON.stringify({url:f.server.url,admin:'admin@example.test',customer:'customer@example.test',staff:'staff@example.test',password:f.password,note:'Isolated demo database. Type close to remove it.'}));
  let closing=false;const close=async()=>{if(closing)return;closing=true;await f.close();process.exit(0);};
  process.on('SIGINT',close);process.on('SIGTERM',close);process.stdin.on('end',close);process.stdin.resume();process.stdin.on('data',d=>{if(d.toString().includes('close'))close();});
 }catch(e){await f.close();throw e;}
})().catch(e=>{console.error(e.message);process.exit(1);});
