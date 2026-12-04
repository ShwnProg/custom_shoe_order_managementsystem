const test = require('node:test');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {randomBytes} = require('node:crypto');
const {startPhpServer,phpExecutable} = require('../tools/php-server.cjs');

test('variants: add, edit, photo replacement, validation, authorization, deletion and customer availability', {timeout:120000}, async () => {
    const db = 'veltra_variant_test_' + randomBytes(5).toString('hex');
    const password = 'Variant-check-98765';
    const env = {...process.env,VARIANT_TEST_DB:db,VARIANT_TEST_PASSWORD:password};
    const php = code => execFileSync(phpExecutable(), ['-r', code], {env,encoding:'utf8',windowsHide:true}).trim();
    const query = code => php(`require 'autoload.php';$conn->exec('USE '.getenv('VARIANT_TEST_DB'));${code}`);
    let server;
    try {
        php(`require 'autoload.php';$definition=$conn->query('SHOW CREATE TABLE users')->fetch(PDO::FETCH_NUM)[1];$conn->exec('CREATE DATABASE '.getenv('VARIANT_TEST_DB').' CHARACTER SET utf8mb4');$conn->exec('USE '.getenv('VARIANT_TEST_DB'));$conn->exec($definition);if($conn->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch())$conn->exec('ALTER TABLE users DROP COLUMN role');$conn->exec(file_get_contents('database/schema.sql'));foreach(['012_custom_design_requests','013_user_roles','014_manage_catalog','015_ready_pair_orders','016_ready_pair_payment_methods','017_cart_checkout','018_studio_saved_designs','025_admin_security','020_admin_operations','023_product_deletion','024_variant_management','028_inventory_workspace'] as $m)$conn->exec(file_get_contents('database/migrations/'.$m.'.sql'));$q=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,'Test',?,?,'09123456789','2000-01-01',?)");foreach(['admin','customer'] as $role)$q->execute([$role,$role.'@example.test',password_hash(getenv('VARIANT_TEST_PASSWORD'),PASSWORD_DEFAULT),$role]);`);
        server = await startPhpServer(process.cwd(), {env:{DB_NAME:db}});
        function client() {
            const cookies = new Map();
            return async (path, options={}) => {
                const response = await fetch(server.url+path,{...options,redirect:'manual',headers:{...options.headers,Cookie:[...cookies].map(([k,v])=>k+'='+v).join('; ')}});
                for (const cookie of response.headers.getSetCookie()) { const [key,...rest]=cookie.split(';')[0].split('='); cookies.set(key,rest.join('=')); }
                return response;
            };
        }
        const admin=client(), customer=client();
        const csrf = html => { const m=html.match(/name="csrf_token" value="([^"]+)"/);assert(m,'CSRF input missing');return m[1]; };
        for (const [request,role] of [[admin,'admin'],[customer,'customer']]) {
            const login=await request('/views/auth/login.php');
            const token=csrf(await login.text());
            const response=await request('/controllers/login_process.php',{method:'POST',body:new URLSearchParams({csrf_token:token,email:role+'@example.test',password})});
            assert.equal((await response.json()).success,true);
        }
        const base='/views/admin/customization-requests.php?view=products&product=1';
        let page=await admin(base+'&variant=new');
        assert.equal(page.status,200);
        const token=csrf(await page.text());
        const image=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1+0AAAAASUVORK5CYII=','base64');
        async function save(fields,photo=image) {
            const body=new FormData();
            for(const [key,value] of Object.entries({csrf_token:token,action:'save_variant',variant_id:0,color_id:'new',new_color_name:'Test Brown',new_color_swatch:'#886644',size_id:36,variant_price:'1999.50',variant_stock:5,...fields})) body.set(key,String(value));
            if(photo)body.set('variant_photo',new Blob([photo],{type:'image/png'}),'shoe.png');
            return admin(base+'&variant='+((fields?.variant_id)||'new'),{method:'POST',body});
        }
        let response=await save({}); assert.equal(response.status,303);
        const row=()=>JSON.parse(query(`echo json_encode($conn->query("SELECT v.* FROM product_variants v JOIN product_colors c ON c.id=v.color_id WHERE c.name='Test Brown' AND v.product_id=1")->fetch(PDO::FETCH_ASSOC));`));
        let variant=row(); assert.equal(Number(variant.stock_quantity),5);assert.equal(Number(variant.price),1999.5);
        const photoPath='/controllers/color_photo.php?id='+variant.color_id;
        response=await customer(photoPath); assert.equal(response.status,200);assert.deepEqual(Buffer.from(await response.arrayBuffer()),image);
        const catalog=JSON.parse(query(`echo json_encode((new Catalog($conn))->storefrontData());`));
        const product=catalog.products.find(p=>p.id===1);
        assert(product.images[0].src.includes(photoPath));
        assert(product.variants.some(v=>v.id===Number(variant.id)&&v.price===1999.5));
        response=await customer('/index.php?page=design-request');
        assert((await response.text()).includes('controllers/color_photo.php?id='+variant.color_id));
        response=await save({},null); assert.equal(response.status,200);assert((await response.text()).includes('already exists'));
        const edit={variant_id:variant.id,color_id:variant.color_id,size_id:36,variant_version:variant.version,original_stock:variant.stock_quantity,variant_stock:7,variant_price:'2050.00',stock_reason:'New delivery'};
        response=await save(edit,null);assert.equal(response.status,200);assert((await response.text()).includes('Use Inventory'));
        query(`(new Inventory($conn))->move((int)$conn->query("SELECT user_id FROM users WHERE role='admin' LIMIT 1")->fetchColumn(),['variant_id'=>'${variant.id}','quantity'=>'2','expected_stock'=>'5','direction'=>'in','reason'=>'New delivery','submission_key'=>str_repeat('b',32)]);`);variant=row();edit.variant_version=variant.version;edit.original_stock=7;
        response=await save(edit,null);assert.equal(response.status,303);variant=row();assert.equal(Number(variant.stock_quantity),7);assert.equal(Number(variant.price),2050);
        response=await save(edit,null);assert.equal(response.status,200);assert((await response.text()).includes('changed while you were editing'));
        response=await save({...edit,variant_version:variant.version,original_stock:7},image);assert.equal(response.status,200);assert((await response.text()).includes('Use Edit color'));
        let colorPage=await (await admin(base+'&panel=variants&color='+variant.color_id)).text();
        assert(colorPage.includes('Shared color photo'));assert(colorPage.includes('Save color'));
        const colorVersion=colorPage.match(/name="color_version" value="([^"]+)"/)[1];
        const replacement=Buffer.concat([image,Buffer.from('\n')]);
        async function editColor(photo,overrides={}){const body=new FormData();for(const [key,value] of Object.entries({csrf_token:token,action:'save_color',color_id:variant.color_id,color_version:colorVersion,color_name:'Test Brown',color_swatch:'#775533',...overrides}))body.set(key,String(value));if(photo)body.set('color_photo',new Blob([photo],{type:'image/png'}),'color.png');return admin(base+'&panel=variants&color='+variant.color_id,{method:'POST',body});}
        response=await editColor(Buffer.from('invalid'));assert.equal(response.status,200);assert((await response.text()).includes('JPG, PNG or WebP'));
        response=await customer(base,{method:'POST',body:new URLSearchParams({csrf_token:token,action:'save_color',color_id:variant.color_id})});assert.equal(response.status,403);
        response=await editColor(replacement,{csrf_token:'invalid'});assert.equal(response.status,200);assert((await response.text()).includes('form expired'));
        response=await save({color_id:variant.color_id,size_id:37,variant_stock:3},null);assert.equal(response.status,303);
        const sibling=query(`echo $conn->query('SELECT COUNT(*) FROM product_variants WHERE color_id=${variant.color_id} AND deleted_at IS NULL')->fetchColumn();`);assert.equal(sibling,'2');
        const beforeColorEdit=row();response=await editColor(replacement);assert.equal(response.status,303);variant=row();assert.equal(variant.price,beforeColorEdit.price);assert.equal(variant.stock_quantity,beforeColorEdit.stock_quantity);
        response=await editColor(null);assert.equal(response.status,200);assert((await response.text()).includes('color changed'));
        response=await customer(photoPath);assert.deepEqual(Buffer.from(await response.arrayBuffer()),replacement);
        const sizeHtml=await (await admin(base+'&panel=variants&variant='+variant.id)).text();assert(sizeHtml.includes('Edit size'));assert(!sizeHtml.includes('name="variant_photo"'));assert(!sizeHtml.includes('name="color_photo"'));
        assert.equal(query(`echo $conn->query('SELECT COUNT(*) FROM product_color_photos WHERE color_id=${variant.color_id}')->fetchColumn();`),'1','both sizes use one color photo');
        assert.equal(query(`echo $conn->query('SELECT stock_quantity FROM product_variants WHERE color_id=${variant.color_id} AND size_id=37')->fetchColumn();`),'3','color edits preserve sibling stock');
        const invalidCsrf=new URLSearchParams({csrf_token:'invalid',action:'delete_variant',variant_id:variant.id,variant_version:variant.version,original_stock:7});
        response=await admin(base,{method:'POST',body:invalidCsrf});assert.equal(response.status,200);assert((await response.text()).includes('form expired'));assert.equal(row().deleted_at,null);
        response=await customer(base,{method:'POST',body:invalidCsrf});assert.equal(response.status,403);
        const orderId=Number(query(`$owner=(int)$conn->query("SELECT user_id FROM users WHERE role='customer' LIMIT 1")->fetchColumn();echo (new ReadyPairOrders($conn))->create($owner,${variant.id},1,['checkout_key'=>bin2hex(random_bytes(16)),'unit_centavos'=>'205000','fulfillment'=>'delivery','payment_method'=>'cod','delivery_centavos'=>'0','contact_name'=>'Variant Test','contact_phone'=>'09123456789','delivery_address'=>'Test address'],0);`));
        assert(orderId>0);variant=row();
        response=await save({...edit,variant_version:variant.version,original_stock:variant.stock_quantity,variant_stock:variant.stock_quantity,size_id:37},null);assert.equal(response.status,200);assert((await response.text()).includes('belongs to existing orders'));
        response=await admin(base,{method:'POST',body:new URLSearchParams({csrf_token:token,action:'delete_variant',variant_id:variant.id,variant_version:variant.version,original_stock:variant.stock_quantity})});assert.equal(response.status,303);assert(row().deleted_at);
        assert.equal(query(`echo $conn->query('SELECT COUNT(*) FROM ready_pair_order_items WHERE order_id=${orderId} AND variant_id=${variant.id}')->fetchColumn();`),'1');
        assert.equal(query(`echo (new ReadyPairOrders($conn))->selection(${variant.id})===null?'unavailable':'available';`),'unavailable');
        assert.equal(query(`echo count(array_filter((new Catalog($conn))->availablePairs(true),fn($v)=>(int)$v['id']===${variant.id}));`),'0');
        assert.equal(query(`$owner=(int)$conn->query("SELECT user_id FROM users WHERE role='customer' LIMIT 1")->fetchColumn();echo (new ReadyPairOrders($conn))->cancel($owner,${orderId},'Test cancellation')?'cancelled':'failed';`),'cancelled');
        // Re-adding the same combination restores its reference instead of violating the unique key.
        response=await save({color_id:variant.color_id,size_id:36,variant_stock:row().stock_quantity},null);assert.equal(response.status,303);assert.equal(row().id,variant.id);assert.equal(row().deleted_at,null);
        console.log('Verified actual admin forms, multipart image upload, customer previews, validation and deletion.');
    } finally {
        await server?.close();
        if(/^veltra_variant_test_[a-f0-9]{10}$/.test(db)) php(`require 'autoload.php';$conn->exec('DROP DATABASE IF EXISTS '.getenv('VARIANT_TEST_DB'));`);
    }
});
