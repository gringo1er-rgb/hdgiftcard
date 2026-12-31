{* Shown above the PrestaShop checkout summary when the customer is paying the remaining balance of their original cart *}
<div class="hdgc-checkout-topup-recap" style="--hdgc-primary: {$hdgc_accent|escape:'html':'UTF-8'}; --hdgc-secondary: {$hdgc_secondary|escape:'html':'UTF-8'};">
  <div class="hdgc-checkout-topup-recap__head">
    <strong>Complément de paiement de votre panier</strong>
    <a href="{$hdgc_restore_url|escape:'html':'UTF-8'}" class="hdgc-checkout-topup-recap__back">← Modifier mon panier initial</a>
  </div>
  <div class="hdgc-checkout-topup-recap__lines">
    <div>
      <span>Votre panier initial ({$hdgc_source_items_count|intval} article{if $hdgc_source_items_count > 1}s{/if}, frais de port inclus)</span>
      <strong>{$hdgc_source_total|number_format:2:',':' '} €</strong>
    </div>
    <div>
      <span>Montant pris en charge par votre carte cadeau <code>{$hdgc_card_code|escape:'html':'UTF-8'}</code></span>
      <strong class="hdgc-text-ok">− {$hdgc_card_covered|number_format:2:',':' '} €</strong>
    </div>
    <div class="hdgc-checkout-topup-recap__due">
      <span>Reste à régler maintenant (sans frais de port supplémentaires)</span>
      <strong>{$hdgc_topup_amount|number_format:2:',':' '} €</strong>
    </div>
  </div>
  <p class="hdgc-checkout-topup-recap__note">
    Votre panier initial est conservé intact : dès confirmation de ce règlement complémentaire, votre commande complète de <strong>{$hdgc_source_total|number_format:2:',':' '} €</strong> sera validée automatiquement.
  </p>
</div>
