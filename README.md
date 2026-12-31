# HDGiftCard — Cartes Cadeaux (Moyen de paiement & TVA conforme)

Module PrestaShop (**1.7.7 à 9.x.x**, zéro override) par **Hervé D**.

![HDGiftCard — Configurateur Front-Office temps réel](docs/screenshot-configurator.png)

## Présentation

**HDGiftCard** vend et encaisse des cartes cadeaux traitées comme un **véritable moyen de paiement** (`PaymentModule`) et non comme un bon de réduction (`CartRule`) :
- Conformité fiscale européenne **Bon à Usages Multiples (BUM)** : **TVA 0 %** à l'achat et au rechargement, **TVA 100 %** sur les articles lors de la dépense.
- **Seuils de gratuité des frais de port préservés**.
- Utilisation en une ou plusieurs fois jusqu'à épuisement du solde ou date d'expiration.
- **Paiement en 2 temps universel (complément de panier)** : si le solde de la carte cadeau est inférieur au panier, le client règle simplement le **complément de paiement de son panier** (sans frais de port supplémentaires) via n'importe quel module installé (Paybox, CAWL, Monetico, PayPal, Stripe, virement, chèque…), puis sa commande complète est validée automatiquement.
- Configurateur client temps réel + intégration dans n'importe quelle page CMS via le shortcode `[hdgiftcard]`.
- 5 visuels SVG intégrés + upload libre (JPG, PNG, WebP), PDF imprimable natif (TCPDF), envoi différé CRON et export comptable CSV.

## Captures d'écran

### Paiement en 2 temps au tunnel de commande (complément de panier)
![Paiement en 2 temps — Complément de paiement du panier](docs/screenshot-checkout-mixed.png)

### Confirmation & continuité du panier (paiement différé par virement / chèque)
![Confirmation et continuité du panier](docs/screenshot-confirmation.png)

### Tableau de bord Back-Office & suivi comptable
![Back-Office HDGiftCard — KPI comptables et cartes émises](docs/screenshot-backoffice.png)

## Installation

Téléchargez l'archive `hdgiftcard-vX.Y.Z.zip` depuis l'onglet **Releases** et importez-la dans **Modules → Gestionnaire de modules → Installer un module**.

## Historique des versions

### v1.2.0
- **Architecture comptable sans doublon en paiement mixte** :
  - Création d'un statut PrestaShop dédié **`Complément panier — Transféré (hors CA)`** (`logable = 0`, `paid = 0`, `invoice = 0` → `valid = 0`) appliqué automatiquement à la commande technique de complément une fois la commande produits finale créée, afin que le tableau de bord PrestaShop et les extractions comptables ne comptent jamais le complément deux fois.
  - Ventilation exacte des 2 paiements dans `ps_order_payment` (et `ps_order_invoice_payment`) sur la commande produits finale : part **Carte cadeau** (montant réellement débité) + part **Complément** (CB / PayPal / virement / chèque), sans aller-retour artificiel dans le journal comptable HDGiftCard.
  - Script de mise à jour (`upgrade-1.2.0.php`) créant le statut et réconciliant automatiquement les commandes de complément déjà transférées.
- **Correctif PDF TCPDF** (v1.1.6) : correction de l'affichage `&AMP;` sur les thématiques contenant `&` (*Célébration & Mariage*, *Fêtes & Noël*…) via `mb_strtoupper()` avant `htmlspecialchars()`, suppression des en-têtes/pieds TCPDF par défaut et harmonisation du texte d'aide PDF.

### v1.1.5
- Déclaration automatique d'URLs SEO propres multilingues dans `ps_meta` (`module-hdgiftcard-buy` → `/carte-cadeau`, `/gift-card`, `/cadeaukaart`… et `module-hdgiftcard-balance` → `/solde-carte-cadeau`, `/gift-card-balance`…) avec gestion anti-conflit.
- Pages directement sélectionnables dans les menus / MegaMenus PrestaShop et personnalisables par langue dans **Paramètres de la boutique → Trafic et SEO** (`upgrade-1.1.5.php`).

### v1.1.4
- Correctif d'affichage typographique sur les thèmes PrestaShop définissant `html { font-size: 62.5%; }` (Akira, Warehouse, Panda, etc.) : conversion de toutes les tailles de police Front-Office de `rem` vers des tailles explicites en `px` (`front.css` et `balance.tpl`) avec une base lisible de `15px` sur tous les blocs `.hdgc-*`.

### v1.1.3
- Refonte de la présentation client du paiement mixte : le reste à payer est désormais présenté comme **« Complément de paiement de votre panier »** (produit virtuel, descriptions, messages AJAX, tunnel, confirmation et espace client) pour ne jamais perdre le client.
- Ajout d'un encart récapitulatif clair au-dessus du tunnel de paiement (`displayCheckoutSummaryTop`) détaillant *Panier initial − Carte cadeau = Reste à régler maintenant*, avec lien direct pour modifier le panier initial.
- Script de mise à jour (`upgrade-1.1.3.php`) enregistrant le hook et renommant automatiquement le produit virtuel existant sur les boutiques déjà équipées.

### v1.1.2
- Correction SQL transactionnelle (`LIMIT 1 FOR UPDATE` via `executeS`) dans `creditCard()` et `debitCard()`.
- Contournement du cache SQL PrestaShop (`$use_cache = false`) lors de la lecture du solde et des contrôles d'idempotence.
- Hydratation complète du contexte Back-Office et journalisation dans les Logs PrestaShop lors de la validation des paiements différés.
- Chargement conditionnel des assets CSS/JS uniquement sur les pages concernées (aucun chargement sur les fiches produits et catégories).

### v1.1.1
- Correction du déclenchement lors de la transition vers le statut Payé (`actionOrderStatusPostUpdate` / `actionPaymentConfirmation`).
- Garde d'idempotence anti-double crédit et réconciliation automatique à l'ouverture d'une commande payée en Back-Office.

### v1.1.0
- Continuité du panier pour les paiements mixtes différés (virement / chèque) : bouton de restauration en 1 clic, bandeau panier (`displayShoppingCartFooter`), suivi Mon compte et encart Back-Office commande.
- Ajout du script `upgrade-1.1.0.php`.

### v1.0.0
- Version initiale : moyen de paiement carte cadeau TVA 0 % / 100 %, paiement mixte universel, configurateur + shortcode `[hdgiftcard]`, 5 visuels + upload, PDF TCPDF, CRON et export CSV.
