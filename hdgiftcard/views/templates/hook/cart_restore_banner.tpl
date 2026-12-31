{* Shown on the cart page if the logged-in customer has a saved original cart awaiting gift card top-up confirmation *}
{if !empty($hdgc_pending_topups)}
  <div class="hdgc-confirm-box" style="margin:16px 0;border-left:4px solid #b9653f;">
    <h4 style="margin-top:0;">Votre panier initial est sauvegardé !</h4>
    {foreach from=$hdgc_pending_topups item=pt}
      <p style="margin-bottom:10px;">
        Panier <strong>#{$pt.source_cart_id|intval}</strong> ({$pt.source_items_count|intval} article(s) — <strong>{$pt.source_total|number_format:2:',':' '} €</strong>)
        en attente de validation du paiement complémentaire de <strong>{$pt.amount|number_format:2:',':' '} €</strong> (en complément de votre carte cadeau <code>{$pt.code|escape:'html':'UTF-8'}</code>).
      </p>
      <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
        <a href="{$pt.restore_url|escape:'html':'UTF-8'}" class="btn btn-primary btn-sm">Retrouver mon panier initial ({$pt.source_total|number_format:2:',':' '} €)</a>
        {if $pt.topup_order_id > 0}
          <a href="{$pt.resume_url|escape:'html':'UTF-8'}" class="btn btn-default btn-sm">Vérifier / Finaliser ma commande</a>
        {/if}
      </div>
    {/foreach}
  </div>
{/if}
