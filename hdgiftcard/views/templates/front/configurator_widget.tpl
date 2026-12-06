{* HDGiftCard — Interactive Live-Preview Configurator (works on /module/hdgiftcard/buy AND via [hdgiftcard] CMS shortcode) *}
<div class="hdgc-wrap" id="hdgc-configurator"
     style="--hdgc-primary: {$hdgc_cfg.accent_color|escape:'html':'UTF-8'}; --hdgc-secondary: {$hdgc_cfg.secondary_color|escape:'html':'UTF-8'};"
     data-add-url="{$hdgc_add_url|escape:'html':'UTF-8'}"
     data-min="{$hdgc_cfg.min_amount|floatval}"
     data-max="{$hdgc_cfg.max_amount|floatval}">

  <div class="hdgc-grid">
    {* LEFT : LIVE PREVIEW CARD *}
    <div class="hdgc-preview-col">
      {assign var="firstDesign" value=$hdgc_designs[0]}
      <div class="hdgc-card-preview" id="hdgc-live-card"
           style="background-image:url('{$firstDesign.image_url|escape:'html':'UTF-8'}'); color:{$firstDesign.text_color|escape:'html':'UTF-8'};">
        <div class="hdgc-card-preview__top">
          <div class="hdgc-card-preview__brand">
            {if $hdgc_shop_logo}
              <img src="{$hdgc_shop_logo|escape:'html':'UTF-8'}" alt="{$hdgc_shop_name|escape:'html':'UTF-8'}" class="hdgc-card-preview__logo">
            {/if}
            <div>
              <span class="hdgc-card-preview__eyebrow">CARTE CADEAU</span>
              <strong class="hdgc-card-preview__shop">{$hdgc_shop_name|escape:'html':'UTF-8'}</strong>
            </div>
          </div>
          <div class="hdgc-card-preview__amount" id="hdgc-prev-amount">
            {if isset($hdgc_cfg.preset_amounts[1])}{$hdgc_cfg.preset_amounts[1]|number_format:0:',':' '}{else}{$hdgc_cfg.preset_amounts[0]|number_format:0:',':' '}{/if} €
          </div>
        </div>

        <div class="hdgc-card-preview__body">
          <div class="hdgc-card-preview__to">
            Pour : <strong id="hdgc-prev-recipient">Votre proche</strong>
          </div>
          <p class="hdgc-card-preview__msg" id="hdgc-prev-message">« Un petit plaisir à choisir librement sur la boutique… »</p>
        </div>

        <div class="hdgc-card-preview__bottom">
          <span>De la part de : <strong id="hdgc-prev-sender">Vous</strong></span>
          <span class="hdgc-card-preview__valid">Valable {$hdgc_cfg.validity_months|intval} mois · Utilisable en 1 ou plusieurs fois</span>
        </div>
      </div>

      <div class="hdgc-perks">
        <div>✓ <strong>Moyen de paiement intégral</strong> : conserve la gratuité des frais de port</div>
        <div>✓ <strong>E-mail + PDF imprimable</strong> prêt à glisser dans une enveloppe</div>
        <div>✓ <strong>Utilisable en plusieurs fois</strong> pendant {$hdgc_cfg.validity_months|intval} mois</div>
        <div>✓ <a href="{$hdgc_balance_url|escape:'html':'UTF-8'}">Déjà une carte cadeau ? Consulter votre solde →</a></div>
      </div>
    </div>

    {* RIGHT : FORM *}
    <div class="hdgc-form-col">
      <div class="hdgc-step">
        <label class="hdgc-label">1. Choisissez votre visuel</label>
        <div class="hdgc-designs-grid">
          {foreach from=$hdgc_designs item=d name=dloop}
            <button type="button"
                    class="hdgc-design-btn {if $smarty.foreach.dloop.first}is-selected{/if}"
                    data-id="{$d.id_design|intval}"
                    data-img="{$d.image_url|escape:'html':'UTF-8'}"
                    data-text-color="{$d.text_color|escape:'html':'UTF-8'}">
              <span class="hdgc-design-thumb" style="background-image:url('{$d.image_url|escape:'html':'UTF-8'}');"></span>
              <span class="hdgc-design-name">{$d.name|escape:'html':'UTF-8'}</span>
            </button>
          {/foreach}
        </div>
      </div>

      <div class="hdgc-step">
        <label class="hdgc-label">2. Choisissez le montant</label>
        <div class="hdgc-amounts">
          {foreach from=$hdgc_cfg.preset_amounts item=amt name=aloop}
            <button type="button"
                    class="hdgc-amt-btn {if ($smarty.foreach.aloop.index == 1) || ($hdgc_cfg.preset_amounts|@count == 1 && $smarty.foreach.aloop.first)}is-selected{/if}"
                    data-amount="{$amt|floatval}">
              {$amt|number_format:0:',':' '} €
            </button>
          {/foreach}
        </div>
        {if $hdgc_cfg.allow_custom_amount}
          <div class="hdgc-custom-amt">
            <label for="hdgc-custom-amount">Ou montant libre ({$hdgc_cfg.min_amount|number_format:0:',':' '} € – {$hdgc_cfg.max_amount|number_format:0:',':' '} €)</label>
            <input type="number" id="hdgc-custom-amount" class="hdgc-input"
                   min="{$hdgc_cfg.min_amount|floatval}" max="{$hdgc_cfg.max_amount|floatval}" step="1"
                   placeholder="Ex. 65">
          </div>
        {/if}
      </div>

      <div class="hdgc-step">
        <label class="hdgc-label">3. Personnalisez votre cadeau</label>
        <div class="hdgc-field-row">
          <div class="hdgc-field">
            <label for="hdgc-recipient-name">Prénom / Nom du bénéficiaire</label>
            <input type="text" id="hdgc-recipient-name" class="hdgc-input" placeholder="Ex. Camille">
          </div>
          <div class="hdgc-field">
            <label for="hdgc-sender-name">De la part de</label>
            <input type="text" id="hdgc-sender-name" class="hdgc-input" placeholder="Ex. Paul & Marie">
          </div>
        </div>
        <div class="hdgc-field-row">
          <div class="hdgc-field">
            <label for="hdgc-recipient-email">E-mail du bénéficiaire <small>(laissez vide pour la recevoir vous-même)</small></label>
            <input type="email" id="hdgc-recipient-email" class="hdgc-input" placeholder="beneficiaire@exemple.fr">
          </div>
          <div class="hdgc-field">
            <label for="hdgc-send-date">Date d’envoi souhaitée</label>
            <input type="date" id="hdgc-send-date" class="hdgc-input" min="{$hdgc_today|escape:'html':'UTF-8'}" value="{$hdgc_today|escape:'html':'UTF-8'}">
          </div>
        </div>
        <div class="hdgc-field">
          <label for="hdgc-message">Message personnel (optionnel)</label>
          <textarea id="hdgc-message" class="hdgc-input" rows="3" maxlength="300" placeholder="Joyeux anniversaire ! Profite bien de cette carte cadeau…"></textarea>
        </div>
      </div>

      <div id="hdgc-form-error" class="hdgc-alert hdgc-alert--error" style="display:none;"></div>

      <button type="button" id="hdgc-add-btn" class="hdgc-submit-btn">
        Offrir cette carte cadeau — <span id="hdgc-btn-amount">{if isset($hdgc_cfg.preset_amounts[1])}{$hdgc_cfg.preset_amounts[1]|number_format:0:',':' '}{else}{$hdgc_cfg.preset_amounts[0]|number_format:0:',':' '}{/if} €</span>
      </button>
    </div>
  </div>
</div>
