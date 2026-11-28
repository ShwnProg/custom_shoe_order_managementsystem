const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('staff navigation permissions also protect direct requests and offer recovery',{timeout:120000},async()=>{
 const f=await fixture();try{
  f.php(`foreach(['inventory','production','payments','review'] as $role){$q=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,'Test',?,?,'09123456789','2000-01-01','admin')");$q->execute([$role,$role.'@example.test',password_hash(getenv('FIXTURE_PASSWORD'),PASSWORD_DEFAULT)]);$q=$conn->prepare('INSERT INTO admin_staff_permissions(user_id,role_key) VALUES(?,?)');$q->execute([(int)$conn->lastInsertId(),$role]);}`);
  const allowed={inventory:['dashboard','notifications','security','products'],production:['dashboard','notifications','security','orders','requests','studio','ready','production','fulfillment'],payments:['dashboard','notifications','security','orders','requests','studio','ready','payments','reports'],review:['dashboard','notifications','security','orders','requests','studio','ready']};
  const allSections=['dashboard','orders','requests','studio','ready','payments','production','fulfillment','products','templates','reports','notifications','audit','settings','security','staff'];
  const policy=Object.fromEntries(Object.entries(allowed).map(([role,views])=>[role,Object.fromEntries(allSections.map(view=>[view,views.includes(view)]))]));
  for(const [role,sections] of Object.entries(policy)){
   const client=f.client();const login=await f.login(client,role);assert.equal((await login.json()).success,true);
   for(const [section,allowed] of Object.entries(sections)){
    const response=await client('/views/admin/customization-requests.php?view='+section);const html=await response.text();
    assert.equal(response.status,allowed?200:403,role+':'+section);
    assert(!/Fatal error|Warning:|SQLSTATE/.test(html),role+':'+section);
    if(!allowed){assert(html.includes('Back to dashboard'));assert(!html.includes('name="action" value="payment_verify"'));}
   }
  }
 }finally{await f.close();}
});
