<?php
global $wpdb; $t=$wpdb->prefix.'trp_dictionary_en_ca_fr_ca';
$p=json_decode(file_get_contents($args[0]),true);
foreach($p['dict'] as $r){
  $o=$wpdb->get_var($wpdb->prepare("SELECT original FROM $t WHERE id=%d",$r['id']));
  $o2=html_entity_decode((string)$o,ENT_QUOTES);
  if(trim($o2)!==trim($r['expect'])){echo "SKIP {$r['id']} original is: $o\n";continue;}
  $res=$wpdb->update($t,array('translated'=>htmlspecialchars($r['translated'],ENT_QUOTES),'status'=>2),array('id'=>(int)$r['id']));
  echo "{$r['id']} ".($res===false?'ERROR '.$wpdb->last_error:"ok $res")."\n";
}
