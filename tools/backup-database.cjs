// Private local backup before tracked schema changes. Never prints database credentials.
const fs=require('node:fs'),path=require('node:path'),{execFileSync}=require('node:child_process');
const {phpExecutable}=require('./php-server.cjs');
function backupDatabase(){
 const config=JSON.parse(execFileSync(phpExecutable(),['-r',"require 'autoload.php';if(!$conn)exit(1);echo json_encode(['host'=>getenv('DB_HOST'),'port'=>getenv('DB_PORT')?:'3306','user'=>getenv('DB_USER'),'password'=>getenv('DB_PASSWORD'),'database'=>$conn->query('SELECT DATABASE()')->fetchColumn()]);"],{encoding:'utf8',windowsHide:true}));
 const folder=path.resolve('storage/backups');fs.mkdirSync(folder,{recursive:true});
 const stamp=new Date().toISOString().replace(/[:.]/g,'-'),target=path.join(folder,'before-workflow-'+stamp+'.sql'),defaults=path.join(folder,'.backup-'+stamp+'.cnf');
 const quoted=value=>'"'+String(value).replaceAll('\\','\\\\').replaceAll('"','\\"').replaceAll('\n','\\n').replaceAll('\r','\\r')+'"';
 fs.writeFileSync(defaults,'[client]\nhost='+quoted(config.host)+'\nport='+config.port+'\nuser='+quoted(config.user)+'\npassword='+quoted(config.password)+'\n',{mode:0o600});
 try{
  execFileSync('mysqldump',['--defaults-extra-file='+defaults,'--single-transaction','--hex-blob','--no-tablespaces','--set-gtid-purged=OFF','--column-statistics=0','--result-file='+target,config.database],{windowsHide:true,stdio:['ignore','pipe','pipe']});
  fs.chmodSync(target,0o600);const stat=fs.statSync(target);if(stat.size<1024||!fs.readFileSync(target,'utf8').includes('Dump completed'))throw Error('Backup verification failed.');
  return {file:target,bytes:stat.size};
 }catch(error){throw Error('Database backup failed; no migration was applied. Check the local MySQL backup tool and permissions.');}
 finally{fs.unlinkSync(defaults);}
}
module.exports={backupDatabase};
if(require.main===module){try{console.log(JSON.stringify(backupDatabase()));}catch(error){console.error(error.message);process.exitCode=1;}}
