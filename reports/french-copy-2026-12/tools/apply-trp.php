<?php
// wp eval-file apply-trp.php <payload.json> : sets manual French translations (status 2) by row id.
global $wpdb;
$p = json_decode(file_get_contents($args[0]), true);
$n = array('dict' => 0, 'gettext' => 0, 'missing' => 0);
foreach (array('dict' => 'trp_dictionary_en_ca_fr_ca', 'gettext' => 'trp_gettext_fr_ca') as $k => $t) {
  foreach ($p[$k] as $r) {
    $res = $wpdb->update($wpdb->prefix . $t, array('translated' => $r['translated'], 'status' => 2), array('id' => (int) $r['id']));
    if ($res === false) { echo "ERROR {$k} {$r['id']}: {$wpdb->last_error}\n"; } elseif ($res === 0) { $n['missing']++; } else { $n[$k]++; }
  }
}
echo json_encode($n), "\n";
