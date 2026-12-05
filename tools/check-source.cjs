// Parse first-party sources without executing application routes or changing files.
const fs=require('node:fs'),path=require('node:path'),{execFileSync}=require('node:child_process');
const {phpExecutable}=require('./php-server.cjs');
const excluded=new Set(['.git','node_modules','vendor','storage','artifacts','.venv']);
const counts={php:0,javascript:0,json:0,css:0},failures=[];
function* files(dir='.'){
 for(const entry of fs.readdirSync(dir,{withFileTypes:true})){
  const file=path.join(dir,entry.name);
  if(entry.isSymbolicLink())continue;
  if(entry.isDirectory()){if(!excluded.has(entry.name))yield* files(file);}
  else yield file;
 }
}
(async()=>{
 const prettier=require('prettier');
 for(const file of files()){
  const ext=path.extname(file);
  try{
   if(ext==='.php'){execFileSync(phpExecutable(),['-l',file],{stdio:'pipe',windowsHide:true});counts.php++;}
   else if(['.js','.cjs','.mjs'].includes(ext)){execFileSync(process.execPath,['--check',file],{stdio:'pipe',windowsHide:true});counts.javascript++;}
   else if(ext==='.json'){JSON.parse(fs.readFileSync(file,'utf8'));counts.json++;}
   else if(ext==='.css'){await prettier.format(fs.readFileSync(file,'utf8'),{parser:'css'});counts.css++;}
  }catch(error){failures.push({file,message:String(error.stderr||error.message).trim()});}
 }
 console.log(JSON.stringify({checked:counts,errors:failures},null,2));
 process.exitCode=failures.length?1:0;
})().catch(error=>{console.error(error.message);process.exitCode=1;});
