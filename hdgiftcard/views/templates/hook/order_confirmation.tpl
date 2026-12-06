{* Order confirmation summary for Gift Card purchase, Gift Card payment, or Universal Top-Up completion *}
<div class="hdgc-confirm-box">
  {if $hdgc_mode == 'purchased' && $hdgc_card}
    <h4>Votre carte cadeau est prête !</h4>
    <p>
      Code : <strong class="hdgc-code-pill">{$hdgc_card.code|escape:'html':'UTF-8'}</strong>
      · Valeur : <strong>{$hdgc_card.initial_amount|number_format:2:',':' '} €</strong>
    </p>
    {if $hdgc_card.recipient_email}
      <p>Elle a été programmée / envoyée à <strong>{$hdgc_card.recipient_email|escape:'html':'UTF-8'}</strong>.</p>
    {/if}
    <a href="{$hdgc_pdf_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener" class="btn btn-primary">
      Télécharger la carte cadeau imprimable (PDF) ↗
    </a>

  {elseif $hdgc_mode == 'paid' && $hdgc_card}
    <h4>Commande réglée par Carte Cadeau</h4>
    <p>
      Carte utilisée : <strong>{$hdgc_card.code|escape:'html':'UTF-8'}</strong>
      · Montant débité : <strong>{$hdgc_debited|number_format:2:',':' '} €</strong>
      · Solde restant : <strong>{$hdgc_balance_after|number_format:2:',':' '} €</strong>
    </p>

  {elseif $hdgc_mode == 'topup'}
    {if $hdgc_final_order_id > 0}
      <h4>Complément encaissé &amp; commande validée !</h4>
      <p>
        Votre complément a bien été ajouté à votre carte cadeau <strong>{$hdgc_card.code|escape:'html':'UTF-8'}</strong>
        et votre commande produits <strong>#{$hdgc_final_order_id|intval}</strong> a été validée et réglée intégralement !
      </p>
      <a href="{$hdgc_final_order_url|escape:'html':'UTF-8'}" class="btn btn-primary">Voir ma commande dans mon historique →</a>
    {else}
      <h4>Complément en attente de confirmation bancaire</h4>
      <p>
        Dès la confirmation du paiement par votre banque, votre commande produits sera validée automatiquement.
        Si vous venez de valider chez la banque, vous pouvez cliquer ci-dessous :
      </p>
      <a href="{$hdgc_resume_url|escape:'html':'UTF-8'}" class="btn btn-primary">Finaliser ma commande maintenant →</a>
    {/if}
  {/if}
</div>
