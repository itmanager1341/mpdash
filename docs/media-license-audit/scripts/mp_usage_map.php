<?php
// Map every attachment -> articles that use it (featured + inline), with article dates.
// Read-only. Run: ssh mortgagepoint 'wp eval-file -' < this.php > usage.csv
error_reporting(0);
global $wpdb;
$p = $wpdb->prefix;

// attachment id -> relative file; basename(no size/ext) -> [ids]
$att = $wpdb->get_results("SELECT post_id id, meta_value file FROM {$p}postmeta WHERE meta_key='_wp_attached_file'", ARRAY_A);
$idByBase = [];
foreach ($att as $a) {
  $bn = pathinfo($a['file'], PATHINFO_FILENAME);          // e.g. 2024-1 or photo-1536x1024-1
  $bn = preg_replace('/-\d+x\d+$/', '', $bn);             // strip size suffix
  $idByBase[strtolower($bn)][] = (int)$a['id'];
}

// featured image map: attachment id -> [post ids]
$thumbs = $wpdb->get_results("SELECT post_id, meta_value aid FROM {$p}postmeta WHERE meta_key='_thumbnail_id'", ARRAY_A);
$featById = [];
foreach ($thumbs as $t) $featById[(int)$t['aid']][] = (int)$t['post_id'];

// published posts/pages
$posts = $wpdb->get_results(
  "SELECT ID, post_date, post_title FROM {$p}posts
   WHERE post_status='publish' AND post_type IN('post','page')", ARRAY_A);
$postDate = [];
foreach ($posts as $po) $postDate[(int)$po['ID']] = $po['post_date'];

// usage[attachment_id] = ['dates'=>[], 'posts'=>[id=>1], 'featured'=>n, 'inline'=>n]
$usage = [];
$touch = function($aid, $pid) use (&$usage, $postDate) {
  if (!isset($postDate[$pid])) return;
  if (!isset($usage[$aid])) $usage[$aid] = ['dates'=>[], 'posts'=>[], 'featured'=>0, 'inline'=>0];
  $usage[$aid]['dates'][] = $postDate[$pid];
  $usage[$aid]['posts'][$pid] = 1;
};

// featured
foreach ($featById as $aid => $pids) foreach ($pids as $pid) { $touch($aid, $pid); if(isset($usage[$aid]))$usage[$aid]['featured']++; }

// inline: scan content once per post
foreach ($posts as $po) {
  $pid = (int)$po['ID'];
  $c = $wpdb->get_var($wpdb->prepare("SELECT post_content FROM {$p}posts WHERE ID=%d", $pid));
  if (!$c) continue;
  $hit = [];
  if (preg_match_all('/wp-image-(\d+)/', $c, $m)) foreach ($m[1] as $id) $hit[(int)$id] = 1;
  if (preg_match_all('#/uploads/[^"\'\s\)]+?\.(?:jpe?g|png|webp|avif|gif)#i', $c, $m2)) {
    foreach ($m2[0] as $u) {
      $bn = pathinfo(parse_url($u, PHP_URL_PATH) ?: $u, PATHINFO_FILENAME);
      $bn = strtolower(preg_replace('/-\d+x\d+$/', '', $bn));
      if (!empty($idByBase[$bn])) foreach ($idByBase[$bn] as $id) $hit[$id] = 1;
    }
  }
  foreach (array_keys($hit) as $aid) { $touch($aid, $pid); if(isset($usage[$aid]))$usage[$aid]['inline']++; }
}

$out = fopen('php://stdout', 'w');
fputcsv($out, ['id','used_count','featured_count','inline_count','earliest_use','latest_use','sample_post_id','sample_url']);
foreach ($att as $a) {
  $aid = (int)$a['id'];
  if (empty($usage[$aid])) { fputcsv($out, [$aid,0,0,0,'','','','']); continue; }
  $u = $usage[$aid];
  sort($u['dates']);
  $pids = array_keys($u['posts']);
  $sample = $pids[0];
  fputcsv($out, [
    $aid, count($u['posts']), $u['featured'], $u['inline'],
    $u['dates'][0], end($u['dates']),
    $sample, get_permalink($sample)
  ]);
}
fclose($out);
