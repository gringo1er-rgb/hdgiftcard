{* Payment Option Form — True PaymentMethod preserving 100% VAT & Free Shipping *}
<form id="hdgc-payment-form" method="post" action="{$hdgc_pay_url|escape:'html':'UTF-8'}"
      class="hdgc-pay-box"
      style="--hdgc-primary: {$hdgc_accent|escape:'html':'UTF-8'}; --hdgc-secondary: {$hdgc_secondary|escape:'html':'UTF-8'};"
      data-check-url="{$hdgc_check_url|escape:'html':'UTF-8'}"
      data-mixed-enabled="{if $hdgc_enable_mixed_topup}1{else}0{/if}">

  <p class="hdgc-pay-intro">
    Saisissez le code de votre carte cadeau pour régler votre commande de <strong>{$hdgc_cart_total_formatted|escape:'html':'UTF-8'}</strong>.
    <em>La carte cadeau est utilisée comme moyen de paiement (vos frais de port offerts et la TVA de votre commande restent inchangés).</em>
  </p>

  <div class="hdgc-pay-input-row">
    <input type="text" name="hdgc_code" id="hdgc-pay-code" class="form-control" placeholder="Ex. GIFT-XXXX-XXXX" required autocomplete="off" style="text-transform:uppercase;">
    <button type="button" id="hdgc-pay-check-btn" class="btn btn-secondary">Vérifier le solde</button>
  </div>

  <div id="hdgc-pay-feedback" class="hdgc-pay-feedback" style="display:none;"></div>
</form>
