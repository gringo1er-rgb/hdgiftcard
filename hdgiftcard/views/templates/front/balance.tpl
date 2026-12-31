{extends file='page.tpl'}

{block name='page_title'}
  {l s='Mes cartes cadeaux & solde' mod='hdgiftcard'}
{/block}

{block name='page_content'}
<div class="hdgc-wrap" style="--hdgc-primary: {$hdgc_cfg.accent_color|escape:'html':'UTF-8'}; --hdgc-secondary: {$hdgc_cfg.secondary_color|escape:'html':'UTF-8'};">
  <div class="hdgc-balance-box">
    <h3>Vérifier le solde d’une carte cadeau</h3>
    <form method="get" action="{$hdgc_balance_url|escape:'html':'UTF-8'}" class="hdgc-balance-form">
      <input type="text" name="code" value="{$hdgc_code_input|escape:'html':'UTF-8'}" class="hdgc-input" placeholder="Ex. GIFT-XXXX-XXXX" required>
      <button type="submit" class="hdgc-submit-btn" style="width:auto;padding:11px 22px;">Consulter</button>
    </form>

    {if $hdgc_check_error}
      <div class="hdgc-alert hdgc-alert--error" style="margin-top:12px;">{$hdgc_check_error|escape:'html':'UTF-8'}</div>
    {/if}

    {if $hdgc_checked_card}
      <div class="hdgc-balance-result">
        <div>
          <strong>Carte {$hdgc_checked_card.code|escape:'html':'UTF-8'}</strong>
          <span>Statut : {$hdgc_checked_card.status|escape:'html':'UTF-8'} · Valable jusqu’au {$hdgc_checked_card.expires_fr|escape:'html':'UTF-8'}</span>
        </div>
        <div class="hdgc-balance-val">
          Solde disponible : <strong>{$hdgc_checked_card.remaining_amount|number_format:2:',':' '} €</strong>
          <small>(valeur initiale : {$hdgc_checked_card.initial_amount|number_format:2:',':' '} €)</small>
        </div>
        <div>
          <a href="{$hdgc_checked_card.pdf_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener" class="hdgc-outline-btn">Télécharger la carte PDF ↗</a>
        </div>
      </div>
    {/if}
  </div>

  {if !empty($hdgc_pending_topups)}
    <div class="hdgc-balance-box" style="margin-top:24px;border-left:4px solid var(--hdgc-secondary);">
      <h3>Panier(s) en attente de paiement complémentaire</h3>
      <p style="font-size:0.9rem;color:#555;margin-bottom:14px;">
        Dès que le paiement du complément de votre panier (virement, chèque ou validation bancaire) est confirmé, votre commande complète est validée automatiquement. Vous pouvez aussi retrouver votre panier à tout moment si vous souhaitez le modifier ou choisir un autre mode de règlement.
      </p>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr><th>Panier initial</th><th>Carte utilisée</th><th>Complément panier</th><th>Statut du complément</th><th>Actions</th></tr>
          </thead>
          <tbody>
            {foreach from=$hdgc_pending_topups item=pt}
              <tr>
                <td><strong>#{$pt.source_cart_id|intval}</strong> ({$pt.source_items_count|intval} article(s) — <strong>{$pt.source_total|number_format:2:',':' '} €</strong>)</td>
                <td><code>{$pt.code|escape:'html':'UTF-8'}</code></td>
                <td>{$pt.amount|number_format:2:',':' '} €{if $pt.topup_payment}<br><small>{$pt.topup_payment|escape:'html':'UTF-8'}</small>{/if}</td>
                <td>
                  {if $pt.topup_paid}
                    <span class="badge badge-success">Complément réglé</span>
                  {elseif $pt.topup_order_id > 0}
                    <span class="badge badge-warning">En attente de règlement (cmd #{$pt.topup_order_id|intval})</span>
                  {else}
                    <span class="badge badge-secondary">Règlement non finalisé</span>
                  {/if}
                </td>
                <td style="white-space:nowrap;">
                  <a href="{$pt.restore_url|escape:'html':'UTF-8'}" class="hdgc-outline-btn" style="padding:6px 12px;font-size:0.84rem;">Retrouver mon panier</a>
                  {if $pt.topup_order_id > 0}
                    <a href="{$pt.resume_url|escape:'html':'UTF-8'}" class="hdgc-submit-btn" style="width:auto;padding:7px 12px;font-size:0.84rem;">Finaliser</a>
                  {/if}
                </td>
              </tr>
            {/foreach}
          </tbody>
        </table>
      </div>
    </div>
  {/if}

  {if !empty($hdgc_my_cards)}
    <div class="hdgc-balance-box" style="margin-top:24px;">
      <h3>Mes cartes cadeaux</h3>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr><th>Code</th><th>Bénéficiaire</th><th>Valeur initiale</th><th>Solde restant</th><th>Expiration</th><th>Statut</th><th>PDF</th></tr>
          </thead>
          <tbody>
            {foreach from=$hdgc_my_cards item=mc}
              <tr>
                <td><code>{$mc.code|escape:'html':'UTF-8'}</code></td>
                <td>{$mc.recipient_name|escape:'html':'UTF-8'}</td>
                <td>{$mc.initial_amount|number_format:2:',':' '} €</td>
                <td><strong>{$mc.remaining_amount|number_format:2:',':' '} €</strong></td>
                <td>{$mc.expires_fr|escape:'html':'UTF-8'}</td>
                <td>{$mc.status|escape:'html':'UTF-8'}</td>
                <td><a href="{$mc.pdf_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">Télécharger PDF</a></td>
              </tr>
            {/foreach}
          </tbody>
        </table>
      </div>
    </div>
  {/if}

  <div style="margin-top:20px;">
    <a href="{$hdgc_buy_url|escape:'html':'UTF-8'}" class="hdgc-outline-btn">Offrir une nouvelle carte cadeau →</a>
  </div>
</div>
{/block}
