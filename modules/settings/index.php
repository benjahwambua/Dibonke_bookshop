<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../config/db.php';
if(empty($_SESSION['is_super'])){http_response_code(403);exit('Access denied.');}
$allowed=['company_name','company_type','currency','country','low_stock_threshold','timezone','vat_rate','vat_mode'];
$placeholders=implode(',',array_fill(0,count($allowed),'?'));
$q=$conn->prepare("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ($placeholders) ORDER BY setting_key");
$q->execute($allowed);$settings=[];foreach($q->fetchAll() as $s)$settings[$s['setting_key']]=$s['setting_value'];
$flash=$_SESSION['settings_flash']??null;unset($_SESSION['settings_flash']);
require_once __DIR__.'/../../includes/header.php';require_once __DIR__.'/../../includes/sidebar.php';
?>
<main class="content">
<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/index.php">Dashboard</a><span aria-hidden="true">/</span><span class="current">System Settings</span></nav>
<div class="page-heading"><div><h1>System Settings</h1><p>Configure company information, currency and document numbering.</p></div></div>
<p class="settings-note">Document numbers are generated automatically in a short date-and-sequence format. Payment gateway credentials are managed separately under M-PESA. VAT defaults to 16%. Choose whether selling prices include VAT or VAT is added at checkout.</p>
<?php if($flash):?><div class="flash"><?=e($flash)?></div><?php endif;?>
<section class="panel settings-panel"><form method="post" action="store.php"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<div class="settings-grid">
<?php foreach($allowed as $key):$value=$settings[$key]??'';?>
<div class="field"><label><?=e(ucwords(str_replace('_',' ',$key)))?></label>
<?php if($key==='vat_mode'):?>
<select name="settings[vat_mode]"><option value="exclusive" <?=($value?:'inclusive')==='exclusive'?'selected':''?>>Add VAT to selling prices</option><option value="inclusive" <?=($value?:'inclusive')==='inclusive'?'selected':''?>>Selling prices already include VAT</option></select>
<?php else:?>
<input name="settings[<?=e($key)?>]" value="<?=e($value!==''?$value:($key==='vat_rate'?'16':''))?>" <?=in_array($key,['company_name','currency'],true)?'required':''?> <?= $key==='vat_rate'?'type="number" min="0" max="100" step="0.01"':''?>>
<?php endif;?></div>
<?php endforeach;?>
</div><p><button class="btn">Save Settings</button></p></form></section></main>
<?php require_once __DIR__.'/../../includes/footer.php';?>
