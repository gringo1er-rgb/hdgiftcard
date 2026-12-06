{* HDGiftCard — Back-Office 5-Tab Management Dashboard (PS 1.7.7 to 9.x) — par Hervé D *}
<div class="hdgc-admin-wrap">
  <div class="hdgc-admin-header">
    <div class="hdgc-admin-brand">
      <img src="{$hdgc_logo_url|escape:'html':'UTF-8'}" alt="HDGiftCard" width="52" height="52">
      <div>
        <h2>HDGiftCard <small>par Hervé D</small></h2>
        <p>Cartes cadeaux — Moyen de paiement comptable (TVA 0 % émission / 100 % dépense · Ports gratuits préservés) · PS {$hdgc_ps_version|escape:'html':'UTF-8'}</p>
      </div>
    </div>
    <div class="hdgc-admin-links">
      <a href="{$hdgc_buy_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener" class="btn btn-primary">Page Carte Cadeau ↗</a>
      <a href="{$hdgc_balance_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener" class="btn btn-default">Vérification solde ↗</a>
    </div>
  </div>

  {* ACCOUNTING KPIS *}
  <div class="hdgc-kpi-grid">
    <div class="hdgc-kpi-card">
      <div class="hdgc-kpi-label">Total émis (TVA 0 %)</div>
      <div class="hdgc-kpi-val">{$hdgc_stats.total_issued|number_format:2:',':' '} €</div>
    </div>
    <div class="hdgc-kpi-card">
      <div class="hdgc-kpi-label">Total encaissé sur commandes</div>
      <div class="hdgc-kpi-val">{$hdgc_stats.total_spent|number_format:2:',':' '} €</div>
    </div>
    <div class="hdgc-kpi-card hdgc-kpi-card--accent">
      <div class="hdgc-kpi-label">Encours / Dette cartes actives</div>
      <div class="hdgc-kpi-val">{$hdgc_stats.outstanding_liability|number_format:2:',':' '} €</div>
    </div>
    <div class="hdgc-kpi-card">
      <div class="hdgc-kpi-label">Cartes actives en circulation</div>
      <div class="hdgc-kpi-val">{$hdgc_stats.active_cards|intval}</div>
    </div>
  </div>

  {foreach from=$hdgc_messages item=msg}
    <div class="alert alert-success">{$msg|escape:'html':'UTF-8'}</div>
  {/foreach}
  {foreach from=$hdgc_errors item=err}
    <div class="alert alert-danger">{$err|escape:'html':'UTF-8'}</div>
  {/foreach}

  {* TABS *}
  <ul class="hdgc-admin-tabs">
    <li class="{if $hdgc_active_tab == 'cards'}active{/if}">
      <a href="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=cards">Cartes émises &amp; Soldes ({$hdgc_cards|@count})</a>
    </li>
    <li class="{if $hdgc_active_tab == 'designs'}active{/if}">
      <a href="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=designs">Visuels ({$hdgc_designs|@count})</a>
    </li>
    <li class="{if $hdgc_active_tab == 'ledger'}active{/if}">
      <a href="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=ledger">Journal comptable &amp; CSV</a>
    </li>
    <li class="{if $hdgc_active_tab == 'settings'}active{/if}">
      <a href="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=settings">Paramètres</a>
    </li>
    <li class="{if $hdgc_active_tab == 'guide'}active{/if}">
      <a href="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=guide">Intégration &amp; Guide TVA</a>
    </li>
  </ul>

  {* ==================== TAB 1 : CARDS & MANUAL CREATION ==================== *}
  {if $hdgc_active_tab == 'cards'}
    <div class="panel hdgc-card">
      <h3>Émettre une carte cadeau manuellement (boutique physique / geste commercial)</h3>
      <form method="post" action="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=cards">
        <input type="hidden" name="hdgc_action" value="create_manual_card">
        <div class="row">
          <div class="col-md-2 form-group">
            <label>Montant (€) *</label>
            <input type="number" step="0.01" min="1" name="manual_amount" class="form-control" value="50" required>
          </div>
          <div class="col-md-2 form-group">
            <label>Visuel</label>
            <select name="manual_design" class="form-control">
              {foreach from=$hdgc_designs item=d}
                <option value="{$d.id_design|intval}">{$d.name|escape:'html':'UTF-8'}</option>
              {/foreach}
            </select>
          </div>
          <div class="col-md-2 form-group">
            <label>Bénéficiaire</label>
            <input type="text" name="manual_recipient_name" class="form-control" placeholder="Nom">
          </div>
          <div class="col-md-3 form-group">
            <label>E-mail destinataire</label>
            <input type="email" name="manual_recipient_email" class="form-control" placeholder="client@exemple.fr">
          </div>
          <div class="col-md-2 form-group">
            <label>De la part de</label>
            <input type="text" name="manual_sender_name" class="form-control" placeholder="Boutique / Nom">
          </div>
          <div class="col-md-1 form-group">
            <label>Mois</label>
            <input type="number" min="1" max="60" name="manual_validity" class="form-control" value="{$hdgc_cfg.validity_months|intval}">
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 form-group">
            <label>Message personnel (affiché sur l’e-mail et le PDF)</label>
            <input type="text" name="manual_message" class="form-control" placeholder="Bonne découverte sur notre boutique !">
          </div>
          <div class="col-md-4 form-group">
            <label>Note comptable interne</label>
            <input type="text" name="manual_note" class="form-control" placeholder="Ex. Vente comptoir CB">
          </div>
          <div class="col-md-2 form-group" style="padding-top:24px;">
            <label style="cursor:pointer;">
              <input type="checkbox" name="manual_send_email" value="1" checked> Envoyer par e-mail
            </label>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Créer la carte cadeau</button>
      </form>
    </div>

    <div class="panel hdgc-card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
        <h3 style="margin:0;">Cartes cadeaux enregistrées</h3>
        <form method="get" action="{$hdgc_base_url|escape:'html':'UTF-8'}" class="form-inline">
          <input type="hidden" name="controller" value="{$smarty.get.controller|default:'AdminModules'|escape:'html':'UTF-8'}">
          {if isset($smarty.get.configure)}<input type="hidden" name="configure" value="{$smarty.get.configure|escape:'html':'UTF-8'}">{/if}
          {if isset($smarty.get.token)}<input type="hidden" name="token" value="{$smarty.get.token|escape:'html':'UTF-8'}">{/if}
          <input type="hidden" name="hdgc_tab" value="cards">
          <input type="text" name="hdgc_search" value="{$hdgc_search|escape:'html':'UTF-8'}" class="form-control input-sm" placeholder="Code, nom, e-mail...">
          <select name="hdgc_status" class="form-control input-sm">
            <option value="all" {if $hdgc_status_filter == 'all'}selected{/if}>Tous statuts</option>
            <option value="active" {if $hdgc_status_filter == 'active'}selected{/if}>Actives</option>
            <option value="used" {if $hdgc_status_filter == 'used'}selected{/if}>Épuisées</option>
            <option value="expired" {if $hdgc_status_filter == 'expired'}selected{/if}>Expirées</option>
            <option value="cancelled" {if $hdgc_status_filter == 'cancelled'}selected{/if}>Annulées</option>
          </select>
          <button type="submit" class="btn btn-default btn-sm">Filtrer</button>
        </form>
      </div>

      {if empty($hdgc_cards)}
        <p class="text-muted">Aucune carte cadeau enregistrée pour le moment.</p>
      {else}
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr><th>Code</th><th>Visuel</th><th>Bénéficiaire</th><th>Initial</th><th>Solde</th><th>Expire le</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
              {foreach from=$hdgc_cards item=c}
                <tr>
                  <td><code>{$c.code|escape:'html':'UTF-8'}</code>{if $c.id_order_source > 0}<br><small>Cmd #{$c.id_order_source|intval}</small>{/if}</td>
                  <td>{$c.design_name|escape:'html':'UTF-8'}</td>
                  <td>{$c.recipient_name|escape:'html':'UTF-8'}{if $c.recipient_email}<br><small>{$c.recipient_email|escape:'html':'UTF-8'}</small>{/if}</td>
                  <td>{$c.initial_amount|number_format:2:',':' '} €</td>
                  <td><strong>{$c.remaining_amount|number_format:2:',':' '} €</strong></td>
                  <td>{$c.expires_fr|escape:'html':'UTF-8'}</td>
                  <td>
                    {if $c.status == 'active'}<span class="label label-success badge badge-success">Active</span>
                    {elseif $c.status == 'used'}<span class="label label-info badge badge-info">Utilisée</span>
                    {elseif $c.status == 'expired'}<span class="label label-warning badge badge-warning">Expirée</span>
                    {else}<span class="label label-danger badge badge-danger">Annulée</span>{/if}
                  </td>
                  <td style="white-space:nowrap;">
                    <a href="{$c.pdf_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener" class="btn btn-default btn-xs">PDF ↗</a>
                    {if $c.recipient_email}
                      <form method="post" action="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=cards" style="display:inline;">
                        <input type="hidden" name="hdgc_action" value="resend_card_email">
                        <input type="hidden" name="id_card" value="{$c.id_card|intval}">
                        <button type="submit" class="btn btn-default btn-xs">Renvoyer e-mail</button>
                      </form>
                    {/if}
                    {if $c.status == 'active'}
                      <form method="post" action="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=cards" style="display:inline;">
                        <input type="hidden" name="hdgc_action" value="cancel_card">
                        <input type="hidden" name="id_card" value="{$c.id_card|intval}">
                        <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Annuler définitivement cette carte ?')">Annuler</button>
                      </form>
                    {/if}
                  </td>
                </tr>
              {/foreach}
            </tbody>
          </table>
        </div>
      {/if}
    </div>
  {/if}

  {* ==================== TAB 2 : DESIGNS ==================== *}
  {if $hdgc_active_tab == 'designs'}
    <div class="panel hdgc-card">
      <h3>Ajouter un visuel personnalisé (JPG, PNG, WebP — format recommandé 800×500 px)</h3>
      <form method="post" enctype="multipart/form-data" action="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=designs">
        <input type="hidden" name="hdgc_action" value="upload_design">
        <div class="row">
          <div class="col-md-3 form-group">
            <label>Nom du visuel *</label>
            <input type="text" name="design_name" class="form-control" placeholder="Ex. Printemps / Boutique" required>
          </div>
          <div class="col-md-4 form-group">
            <label>Fichier image *</label>
            <input type="file" name="design_file" accept=".jpg,.jpeg,.png,.webp" class="form-control" required>
          </div>
          <div class="col-md-2 form-group">
            <label>Couleur du texte</label>
            <select name="design_text_color" class="form-control">
              <option value="#FFFFFF">Blanc (sur fond foncé)</option>
              <option value="#242926">Foncé (sur fond clair)</option>
            </select>
          </div>
          <div class="col-md-1 form-group">
            <label>Fond PDF</label>
            <input type="color" name="design_accent" value="#2F4A42" class="form-control" style="height:34px;padding:2px;">
          </div>
          <div class="col-md-2 form-group" style="padding-top:24px;">
            <button type="submit" class="btn btn-primary">Ajouter le visuel</button>
          </div>
        </div>
      </form>
    </div>

    <div class="panel hdgc-card">
      <h3>Visuels disponibles (5 modèles intégrés + vos visuels personnalisés)</h3>
      <div class="hdgc-designs-admin-grid">
        {foreach from=$hdgc_designs item=d}
          <div class="hdgc-design-admin-card">
            <div class="hdgc-design-admin-preview" style="background-image:url('{$d.image_url|escape:'html':'UTF-8'}');"></div>
            <div class="hdgc-design-admin-meta">
              <strong>{$d.name|escape:'html':'UTF-8'}</strong>
              <small>{if $d.is_custom}Personnalisé{else}Modèle intégré{/if} · {if $d.active}Actif{else}Masqué{/if}</small>
            </div>
            <div class="hdgc-design-admin-actions">
              <form method="post" action="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=designs" style="display:inline;">
                <input type="hidden" name="hdgc_action" value="toggle_design">
                <input type="hidden" name="id_design" value="{$d.id_design|intval}">
                <button type="submit" class="btn btn-default btn-xs">{if $d.active}Masquer{else}Activer{/if}</button>
              </form>
              {if $d.is_custom}
                <form method="post" action="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=designs" style="display:inline;">
                  <input type="hidden" name="hdgc_action" value="delete_design">
                  <input type="hidden" name="id_design" value="{$d.id_design|intval}">
                  <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Supprimer ce visuel ?')">Supprimer</button>
                </form>
              {/if}
            </div>
          </div>
        {/foreach}
      </div>
    </div>
  {/if}

  {* ==================== TAB 3 : ACCOUNTING LEDGER & CSV ==================== *}
  {if $hdgc_active_tab == 'ledger'}
    <div class="panel hdgc-card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
        <h3 style="margin:0;">Journal comptable des mouvements (TVA 0 % émission / Encaissements)</h3>
        <a href="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_export_csv=1&date_from={$hdgc_date_from|escape:'url'}&date_to={$hdgc_date_to|escape:'url'}" class="btn btn-primary btn-sm">
          Exporter en CSV (Excel / Comptabilité) ↓
        </a>
      </div>

      {if empty($hdgc_movements)}
        <p class="text-muted">Aucun mouvement comptable enregistré pour le moment.</p>
      {else}
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr><th>Date</th><th>Code</th><th>Type</th><th class="text-right">Montant</th><th class="text-right">Solde après</th><th>Commande PS</th><th>Libellé</th></tr>
            </thead>
            <tbody>
              {foreach from=$hdgc_movements item=m}
                <tr>
                  <td>{$m.date_add|escape:'html':'UTF-8'}</td>
                  <td><code>{$m.code|escape:'html':'UTF-8'}</code></td>
                  <td>{$m.type|escape:'html':'UTF-8'}</td>
                  <td class="text-right"><strong>{$m.amount|number_format:2:',':' '} €</strong></td>
                  <td class="text-right">{$m.balance_after|number_format:2:',':' '} €</td>
                  <td>{if $m.id_order > 0}#{$m.id_order|intval}{else}—{/if}</td>
                  <td>{$m.note|escape:'html':'UTF-8'}</td>
                </tr>
              {/foreach}
            </tbody>
          </table>
        </div>
      {/if}
    </div>
  {/if}

  {* ==================== TAB 4 : SETTINGS ==================== *}
  {if $hdgc_active_tab == 'settings'}
    <form method="post" action="{$hdgc_base_url|escape:'html':'UTF-8'}&hdgc_tab=settings">
      <input type="hidden" name="hdgc_action" value="save_settings">
      <div class="panel hdgc-card">
        <h3>Paramètres généraux &amp; montants</h3>
        <div class="row">
          <div class="col-md-3 form-group">
            <label>Préfixe des codes</label>
            <input type="text" name="code_prefix" class="form-control" value="{$hdgc_cfg.code_prefix|escape:'html':'UTF-8'}" maxlength="12">
          </div>
          <div class="col-md-3 form-group">
            <label>Durée de validité (mois)</label>
            <input type="number" min="1" max="60" name="validity_months" class="form-control" value="{$hdgc_cfg.validity_months|intval}">
          </div>
          <div class="col-md-3 form-group">
            <label>Montant minimum (€)</label>
            <input type="number" step="1" min="1" name="min_amount" class="form-control" value="{$hdgc_cfg.min_amount|floatval}">
          </div>
          <div class="col-md-3 form-group">
            <label>Montant maximum (€)</label>
            <input type="number" step="1" min="10" name="max_amount" class="form-control" value="{$hdgc_cfg.max_amount|floatval}">
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 form-group">
            <label>Montants prédéfinis (séparés par des virgules)</label>
            <input type="text" name="preset_amounts" class="form-control" value="{$hdgc_cfg.preset_amounts_raw|escape:'html':'UTF-8'}">
          </div>
          <div class="col-md-3 form-group">
            <label>Couleur principale</label>
            <input type="color" name="accent_color" class="form-control" style="height:34px;padding:2px;" value="{$hdgc_cfg.accent_color|escape:'html':'UTF-8'}">
          </div>
          <div class="col-md-3 form-group">
            <label>Couleur d’accent</label>
            <input type="color" name="secondary_color" class="form-control" style="height:34px;padding:2px;" value="{$hdgc_cfg.secondary_color|escape:'html':'UTF-8'}">
          </div>
        </div>

        <div class="row" style="margin-top:8px;">
          <div class="col-md-6">
            <div class="checkbox">
              <label><input type="checkbox" name="allow_custom_amount" value="1" {if $hdgc_cfg.allow_custom_amount}checked{/if}> Autoriser la saisie d’un montant libre</label>
            </div>
            <div class="checkbox">
              <label><input type="checkbox" name="show_on_home" value="1" {if $hdgc_cfg.show_on_home}checked{/if}> Afficher le bandeau « Offrir une carte cadeau » sur la page d’accueil</label>
            </div>
            <div class="checkbox">
              <label><input type="checkbox" name="show_in_catalog" value="1" {if $hdgc_cfg.show_in_catalog}checked{/if}> Rendre le produit « Carte cadeau » visible dans le catalogue &amp; la recherche</label>
            </div>
          </div>
          <div class="col-md-6">
            <div class="checkbox">
              <label><input type="checkbox" name="enable_mixed_topup" value="1" {if $hdgc_cfg.enable_mixed_topup}checked{/if}> <strong>Activer le complément universel</strong> (Paybox, CAWL, Monetico, PayPal, Stripe…) quand le solde est inférieur au panier</label>
            </div>
            <div class="checkbox">
              <label><input type="checkbox" name="auto_refund_cancel" value="1" {if $hdgc_cfg.auto_refund_cancel}checked{/if}> Recréditer automatiquement la carte cadeau si une commande payée est annulée ou remboursée</label>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top:12px;">Enregistrer les paramètres</button>
      </div>
    </form>
  {/if}

  {* ==================== TAB 5 : INTEGRATION & ACCOUNTING GUIDE ==================== *}
  {if $hdgc_active_tab == 'guide'}
    <div class="panel hdgc-card hdgc-guide">
      <h3>Comment intégrer HDGiftCard dans votre boutique</h3>
      <div class="row">
        <div class="col-md-6">
          <h4>1. Lien direct dans le menu / pied de page</h4>
          <p>Ajoutez cette URL dans votre menu principal (<code>ps_mainmenu</code>) ou votre pied de page :</p>
          <input type="text" class="form-control" readonly value="{$hdgc_buy_url|escape:'html':'UTF-8'}" onclick="this.select()">
          <p class="help-block">Astuce : vous pouvez la raccourcir en <code>/carte-cadeau</code> dans <em>Paramètres de la boutique → Trafic &amp; SEO</em>.</p>

          <h4>2. Intégration dans une page CMS (shortcode)</h4>
          <p>Collez simplement le marqueur ci-dessous dans n’importe quelle page CMS (<em>Apparence → Pages</em>) pour y afficher le configurateur interactif complet :</p>
          <pre>[hdgiftcard]</pre>

          <h4>3. Envois programmés à date choisie (CRON optionnel)</h4>
          <p>Si vos clients choisissent une date d’envoi future, appelez cette URL 1 fois par jour (ex. 8h00) :</p>
          <input type="text" class="form-control" readonly value="{$hdgc_cron_url|escape:'html':'UTF-8'}" onclick="this.select()">
        </div>

        <div class="col-md-6">
          <h4>Conformité TVA (Bons à usages multiples — BUM) &amp; Frais de port</h4>
          <ul>
            <li><strong>À l’achat de la carte :</strong> produit virtuel paramétré à <strong>TVA 0 %</strong> (pas de TVA collectée avant la dépense réelle).</li>
            <li><strong>À l’utilisation au paiement :</strong> la carte cadeau est un <strong>véritable moyen de paiement</strong> (et jamais un <code>CartRule</code> de remise). La facture finale porte donc <strong>100 % de la TVA</strong> sur chaque taux de produit, et le seuil de <strong>gratuité des frais de port</strong> reste calculé sur 100 % du panier !</li>
            <li><strong>Paiement mixte universel (Paybox, CAWL, Monetico, PayPal, Stripe…) :</strong> si le solde est inférieur au panier (ex. carte 50 € sur panier 85 €), le client règle simplement le complément exact de 35 € (en TVA 0 % sans port) via <strong>n’importe quel module CB déjà installé</strong>, puis la commande produits de 85 € TTC est validée automatiquement avec la carte cadeau !</li>
          </ul>
        </div>
      </div>
    </div>
  {/if}
</div>
