<div class="card panel mt-2">
  <div class="card-header panel-heading">
    <h3 class="card-header-title">HDGiftCard — Mouvements &amp; Cartes cadeaux liés</h3>
  </div>
  <div class="card-body">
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
