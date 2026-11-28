<?php
final class MigrationSql
{
 public static function execute(PDO $db,string $sql): void {
  // DELIMITER is a mysql-client directive, not SQL understood by PDO.
  $parts=preg_split('/^\s*DELIMITER\s+(\S+)[ \t]*$/m',$sql,-1,PREG_SPLIT_DELIM_CAPTURE);$delimiter=';';
  foreach($parts as $index=>$part){
   if($index%2===1){$delimiter=trim($part);continue;}
   if(trim($part)==='')continue;
   foreach(self::statements($part,$delimiter) as $chunk){$statement=$db->query($chunk);if($statement){while($statement->nextRowset()){}$statement->closeCursor();}}
  }
 }
 private static function statements(string $sql,string $delimiter): array {
  $out=[];$buffer='';$quote=null;$line=false;$block=false;$length=strlen($sql);
  for($i=0;$i<$length;$i++){
   $c=$sql[$i];$next=$sql[$i+1]??'';
   if($line){if($c==="\n"){$line=false;$buffer.="\n";}continue;}
   if($block){if($c==='*'&&$next==='/'){$block=false;$i++;$buffer.=' ';}continue;}
   if($quote!==null){$buffer.=$c;if($c==='\\'&&$next!==''){$buffer.=$next;$i++;continue;}if($c===$quote){if($next===$quote){$buffer.=$next;$i++;}else $quote=null;}continue;}
   if($c==='-'&&$next==='-'&&ctype_space($sql[$i+2]??' ')){$line=true;$i++;continue;}
   if($c==='#'){$line=true;continue;}if($c==='/'&&$next==='*'){$block=true;$i++;continue;}
   if(in_array($c,["'",'"','`'],true)){$quote=$c;$buffer.=$c;continue;}
   if(substr($sql,$i,strlen($delimiter))===$delimiter){if(trim($buffer)!=='')$out[]=trim($buffer);$buffer='';$i+=strlen($delimiter)-1;continue;}$buffer.=$c;
  }
  if(trim($buffer)!=='')$out[]=trim($buffer);return $out;
 }
}
