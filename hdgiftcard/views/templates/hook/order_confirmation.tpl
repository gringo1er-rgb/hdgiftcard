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
      <h4>Complément de panier réglé &amp; commande validée !</h4>
      <p>
        Votre paiement complémentaire de <strong>{$hdgc_topup_amount|number_format:2:',':' '} €</strong> a bien été enregistré en association avec votre carte cadeau
        <strong>{$hdgc_card.code|escape:'html':'UTF-8'}</strong> : votre commande complète <strong>#{$hdgc_final_order_id|intval}</strong>
        est désormais validée et réglée intégralement !
      </p>
      <a href="{$hdgc_final_order_url|escape:'html':'UTF-8'}" class="btn btn-primary">Voir ma commande dans mon historique →</a>
    {else}
      <h4>Paiement du complément de panier ({$hdgc_topup_amount|number_format:2:',':' '} €) enregistré — Votre panier est sauvegardé</h4>
      <p>
        Votre règlement par <strong>{$hdgc_topup_payment|escape:'html':'UTF-8'}</strong> est en attente de confirmation (virement, chèque ou validation bancaire).
      </p>
      {if $hdgc_source_cart_open}
        <p style="background:#f8f5f0;border-left:4px solid #b9653f;padding:12px 14px;border-radius:6px;">
          <strong>Votre panier initial (#{$hdgc_source_cart_id|intval} — {$hdgc_source_items_count|intval} article(s) pour {$hdgc_source_total|number_format:2:',':' '} €) n’est pas perdu !</strong><br>
          • <strong>Option 1 (automatique) :</strong> dès que la boutique confirme la réception de votre règlement, le complément sera associé à votre carte cadeau <code>{$hdgc_card.code|escape:'html':'UTF-8'}</code> et votre commande complète de <strong>{$hdgc_source_total|number_format:2:',':' '} €</strong> sera validée automatiquement.<br>
          • <strong>Option 2 :</strong> vous pouvez retrouver immédiatement votre panier initial ci-dessous (ou à tout moment dans <em>Mon compte → Mes cartes cadeaux</em>) pour le modifier ou choisir un autre mode de règlement.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:12px;">
          <a href="{$hdgc_restore_url|escape:'html':'UTF-8'}" class="btn btn-primary">Retrouver mon panier ({$hdgc_source_total|number_format:2:',':' '} €)</a>
          <a href="{$hdgc_resume_url|escape:'html':'UTF-8'}" class="btn btn-default">Vérifier / Finaliser maintenant</a>
          <a href="{$hdgc_balance_url|escape:'html':'UTF-8'}" class="btn btn-default">Voir dans « Mes cartes cadeaux »</a>
        </div>
      {else}
        <a href="{$hdgc_balance_url|escape:'html':'UTF-8'}" class="btn btn-primary">Accéder à mes cartes cadeaux →</a>
      {/if}
    {/if}
  {/if}
</div>
