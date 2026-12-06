# HDGiftCard — Cartes Cadeaux (Moyen de paiement & TVA conforme)

Module PrestaShop (**1.7.7 à 9.x.x**, zéro override) par **Hervé D**.

## Présentation

**HDGiftCard** vend et encaisse des cartes cadeaux traitées comme un **véritable moyen de paiement** (`PaymentModule`) et non comme un bon de réduction (`CartRule`) :
- Conformité fiscale européenne **Bon à Usages Multiples (BUM)** : **TVA 0 %** à l'achat et au rechargement, **TVA 100 %** sur les articles lors de la dépense.
- **Seuils de gratuité des frais de port préservés**.
- Utilisation en une ou plusieurs fois jusqu'à épuisement du solde ou date d'expiration.
- **Paiement mixte universel** : complément TVA 0 % sans frais de port payable via n'importe quel module installé (Paybox, CAWL, Monetico, PayPal, Stripe, virement, chèque…), suivi de la validation automatique de la commande produits initiale.
- Configurateur client temps réel + intégration dans n'importe quelle page CMS via le shortcode `[hdgiftcard]`.
- 5 visuels SVG intégrés + upload libre (JPG, PNG, WebP), PDF imprimable natif (TCPDF), envoi différé CRON et export comptable CSV.

## Installation

Téléchargez l'archive `hdgiftcard-vX.Y.Z.zip` depuis l'onglet **Releases** et importez-la dans **Modules → Gestionnaire de modules → Installer un module**.

## Historique des versions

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
