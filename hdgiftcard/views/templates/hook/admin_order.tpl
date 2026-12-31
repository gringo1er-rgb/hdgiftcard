<div class="card panel mt-2">
  <div class="card-header panel-heading">
    <h3 class="card-header-title">HDGiftCard — Mouvements &amp; Cartes cadeaux liés</h3>
  </div>
  <div class="card-body">
    {if $hdgc_topup_info}
      <div class="alert {if $hdgc_topup_info.final_order_id > 0}alert-success{else}alert-info{/if}">
        <strong>Complément de paiement panier via carte cadeau ({$hdgc_topup_info.card_code|escape:'html':'UTF-8'}) : +{$hdgc_topup_info.topup_amount|number_format:2:',':' '} € (TVA 0 %)</strong><br>
        Panier produits initial sauvegardé : <strong>#{$hdgc_topup_info.source_cart_id|intval}</strong>
        ({$hdgc_topup_info.source_items|intval} article(s) — <strong>{$hdgc_topup_info.source_total|number_format:2:',':' '} € TTC</strong>).<br>
        {if $hdgc_topup_info.final_order_id > 0}
          ✅ La commande produits finale <strong>#{$hdgc_topup_info.final_order_id|intval}</strong> a été validée avec le détail exact des 2 règlements (Carte cadeau + complément). Cette commande technique est passée en statut <em>Complément panier — Transféré (hors CA)</em> (<code>valid = 0</code>) afin d’éviter tout doublon dans les extractions comptables.
        {else}
          ⏳ <strong>Action attendue :</strong> dès que vous passez cette commande de complément au statut <em>Paiement accepté</em>, la commande produits de <strong>{$hdgc_topup_info.source_total|number_format:2:',':' '} €</strong> sera créée automatiquement avec les 2 paiements (Carte cadeau + complément), et cette commande technique basculera automatiquement en statut hors CA.
        {/if}
      </div>
    {/if}

    {if $hdgc_issued}
      <p>
        <strong>Carte émise :</strong> <code>{$hdgc_issued.code|escape:'html':'UTF-8'}</code>
        · Valeur : <strong>{$hdgc_issued.initial_amount|number_format:2:',':' '} €</strong> (TVA 0 % — Bon à usages multiples)
        · Solde actuel : <strong>{$hdgc_issued.remaining_amount|number_format:2:',':' '} €</strong>
        · <a href="{$hdgc_pdf_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">PDF ↗</a>
      </p>
    {/if}

    {if !empty($hdgc_movements)}
      <table class="table table-condensed table-striped mb-0">
        <thead><tr><th>Date</th><th>Code</th><th>Type</th><th>Montant</th><th>Solde après</th><th>Libellé</th></tr></thead>
        <tbody>
          {foreach from=$hdgc_movements item=m}
            <tr>
              <td>{$m.date_add|escape:'html':'UTF-8'}</td>
              <td><code>{$m.code|escape:'html':'UTF-8'}</code></td>
              <td>{$m.type|escape:'html':'UTF-8'}</td>
              <td><strong>{$m.amount|number_format:2:',':' '} €</strong></td>
              <td>{$m.balance_after|number_format:2:',':' '} €</td>
              <td>{$m.note|escape:'html':'UTF-8'}</td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    {/if}
  </div>
</div>
