<?php
declare(strict_types=1);

/** @var string $contractToken */
/** @var string $clientName */
/** @var string $clientSignedDate */
/** @var string $studentSignatureImg */

require_once __DIR__ . '/contract_pdf_helpers.php';
require_once __DIR__ . '/burundi_contract_assets.php';
require_once __DIR__ . '/contract_branding.php';
xander_contract_ensure_branding_assets();

$clientName = trim((string) ($clientName ?? ''));
$clientSignedDate = xander_pdf_date($clientSignedDate ?? '');
$sigImg = (string) ($studentSignatureImg ?? '');
$xanderHandSigB64 = xander_contract_hand_signature_data_uri();
$xanderStampB64 = xander_contract_stamp_data_uri();
$xanderSigDate = date('F j, Y');
?>
<h3 class="bc-h3">19. SIGNATURES</h3>
<table class="pdf-sig-table" cellpadding="0" cellspacing="0">
<tr>
  <td class="pdf-sig-cell">
    <p class="pdf-sig-title">For Xander Tech LLC</p>
    <p>Name: Jean de Dieu Hakizimana</p>
    <p>Title: Owner / Managing Director</p>
    <p>Stamp/Signature:</p>
    <?php if ($xanderHandSigB64 !== '' || $xanderStampB64 !== ''): ?>
    <div style="display:flex; align-items:flex-end; gap:8pt;">
      <?php if ($xanderHandSigB64 !== ''): ?>
      <img src="<?= $xanderHandSigB64 ?>" alt="Authorized signature" class="pdf-sig-img pdf-xander-sig-img" style="max-height:3.2cm; max-width:3.6cm;">
      <?php endif; ?>
      <?php if ($xanderStampB64 !== ''): ?>
      <img src="<?= $xanderStampB64 ?>" alt="Company stamp" class="pdf-sig-img pdf-xander-sig-img" style="max-height:3.4cm; max-width:3.6cm;">
      <?php endif; ?>
    </div>
    <?php else: ?>
    <p class="pdf-sig-line">_________________________</p>
    <?php endif; ?>
    <p>Date: <?= xander_pdf_esc($xanderSigDate) ?></p>
  </td>
  <td class="pdf-sig-cell">
    <p class="pdf-sig-title">For Recruitment Partner / Exclusive Agent for Burundi</p>
    <p>Name: Jean Paul Manirakiza</p>
    <p>Company: HEERA 10 (SURL)</p>
    <p>Signature: _________________________</p>
    <p>Date: _________________________</p>
  </td>
</tr>
<tr>
  <td class="pdf-sig-cell pdf-sig-client">
    <p class="pdf-sig-title">For Client</p>
    <p><strong>Full Name:</strong> <?= xander_pdf_esc($clientName !== '' ? $clientName : '____________') ?></p>
    <p><strong>Signature:</strong></p>
    <?php if ($sigImg !== '' && str_starts_with($sigImg, 'data:image')): ?>
    <img src="<?= $sigImg ?>" alt="Client signature" class="pdf-sig-img">
    <?php else: ?>
    <p class="pdf-sig-line">_________________________</p>
    <?php endif; ?>
    <p><strong>Date signed:</strong> <?= xander_pdf_esc($clientSignedDate) ?></p>
  </td>
  <td class="pdf-sig-cell">
    <p class="pdf-sig-title">For Notary</p>
    <p>Full Name: _________________________</p>
    <p>Signature: _________________________</p>
    <p>Date: _________________________</p>
  </td>
</tr>
</table>
<p class="pdf-contract-ref">Contract Reference: <?= xander_pdf_esc($contractToken ?? '') ?></p>
