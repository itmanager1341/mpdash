<?php
// MortgagePoint media license audit — read-only inventory + disposition classifier.
// Run: ssh mortgagepoint 'wp eval-file -' < this.php > out.csv
error_reporting(0);
global $wpdb;
$p   = $wpdb->prefix;
$ud  = wp_upload_dir();
$base = rtrim($ud['basedir'], '/');

$rows = $wpdb->get_results(
  "SELECT p.ID, p.post_date, p.post_parent, p.post_title, p.post_mime_type,
          fm.meta_value AS file, mm.meta_value AS metadata
   FROM {$p}posts p
   LEFT JOIN {$p}postmeta fm ON fm.post_id=p.ID AND fm.meta_key='_wp_attached_file'
   LEFT JOIN {$p}postmeta mm ON mm.post_id=p.ID AND mm.meta_key='_wp_attachment_metadata'
   WHERE p.post_type='attachment'
   ORDER BY p.post_date ASC",
  ARRAY_A
);

$clean = function($s){ return trim(preg_replace('/\s+/', ' ', (string)$s)); };

$out = fopen('php://stdout', 'w');
fputcsv($out, [
  'id','upload_date','parent_post_id','mime','filename',
  'source','adobe_id','credit','copyright','caption',
  'disposition','reason','file_missing'
]);

foreach ($rows as $r) {
  $file  = (string)$r['file'];
  $fname = $file !== '' ? basename($file) : '';
  $meta  = $r['metadata'] ? @unserialize($r['metadata']) : null;
  $im    = (is_array($meta) && !empty($meta['image_meta'])) ? $meta['image_meta'] : [];
  $credit    = $clean($im['credit']    ?? '');
  $copyright = $clean($im['copyright'] ?? '');
  $caption   = mb_substr($clean($im['caption'] ?? ''), 0, 160);

  // Adobe asset id from filename
  $adobe_id = '';
  if (preg_match('/AdobeStock[_-]?(\d{5,})/i', $fname, $m)) $adobe_id = $m[1];

  $hay = strtolower($fname.' '.$credit.' '.$copyright);

  // Source fingerprint
  if ($adobe_id !== '' || strpos($hay,'stock.adobe.com') !== false || strpos($hay,'adobestock') !== false) {
    $source = 'adobe';
  } elseif (strpos($hay,'getty') !== false || strpos($hay,'gettyimages') !== false) {
    $source = 'getty';
  } elseif (strpos($hay,'shutterstock') !== false) {
    $source = 'shutterstock';
  } elseif (strpos($hay,'istock') !== false) {
    $source = 'istock';
  } elseif (strpos($hay,'depositphotos') !== false) {
    $source = 'depositphotos';
  } elseif (strpos($hay,'dreamstime') !== false) {
    $source = 'dreamstime';
  } elseif (strpos($hay,'123rf') !== false) {
    $source = '123rf';
  } elseif (preg_match('/(unsplash|pexels|pixabay)/', $hay, $m2)) {
    $source = $m2[1];
  } elseif ($credit !== '') {
    $source = 'other-credited';
  } else {
    $source = 'none';
  }

  // Disposition + reason
  switch ($source) {
    case 'adobe':
      if ($adobe_id !== '') { $disp='likely-licensed-adobe'; $reason='Adobe asset ID '.$adobe_id.' in filename; verify against license list'; }
      else { $disp='likely-licensed-adobe'; $reason='Adobe credit "'.$credit.'"; renamed, verify by contributor/caption'; }
      break;
    case 'getty': case 'shutterstock': case 'istock':
    case 'depositphotos': case 'dreamstime': case '123rf':
      $disp='needs-review-nonadobe'; $reason=ucfirst($source).' fingerprint ('.($credit !== '' ? $credit : $fname).'); check for historical license'; break;
    case 'unsplash': case 'pexels': case 'pixabay':
      $disp='needs-review-free'; $reason=ucfirst($source).' free-stock origin; usually free but verify license terms'; break;
    case 'other-credited':
      $disp='needs-review-credit'; $reason='Credited to "'.$credit.'" — non-stock source, likely photographer/original'; break;
    default:
      $disp='no-fingerprint-keep'; $reason='No stock signal; likely original/editorial/screenshot'; break;
  }

  $missing = ($file !== '' && !file_exists($base.'/'.$file)) ? 1 : 0;

  fputcsv($out, [
    $r['ID'], $r['post_date'], $r['post_parent'], $r['post_mime_type'], $fname,
    $source, $adobe_id, $credit, $copyright, $caption,
    $disp, $reason, $missing
  ]);
}
fclose($out);
