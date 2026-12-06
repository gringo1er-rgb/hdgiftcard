# HDGiftCard — Cartes Cadeaux (Moyen de paiement comptable) pour PrestaShop

**Auteur :** Hervé D  
**Version :** 1.0.0  
**Compatibilité PrestaShop :** `1.7.7.0` → `9.x.x` (PrestaShop 1.7, 8 et 9)  
**Compatibilité PHP :** `7.2` → `8.5`  
**Overrides du cœur :** Aucun (`0` override)

---

## Pourquoi HDGiftCard ? (Conformité TVA & Gratuité des frais de port)

Contrairement aux modules classiques qui transforment la carte cadeau en `CartRule` (bon de réduction) — ce qui fausse la TVA et annule le franco de port — **HDGiftCard** traite la carte cadeau comme un **véritable moyen de paiement** (`PaymentModule`) conforme à la directive européenne sur les **bons à usages multiples (BUM)** :

* **À l'achat de la carte cadeau :** produit virtuel paramétré à **TVA 0 %**, sans frais de port.
* **À la dépense (paiement) :** la facture finale porte **100 % de la TVA** sur chaque article et **la gratuité des frais de port reste calculée sur 100 % du panier**.
* **Paiement mixte universel (compatible Paybox, CAWL, Monetico, Systempay, PayPlug, PayPal, Stripe, virement…) :** si le solde de la carte est inférieur au panier (ex. carte 50 € sur panier 85 €), le client règle simplement le complément exact de 35 € (en TVA 0 % sans frais de port) via **n'importe quel module de paiement déjà installé**, et sa commande produits de 85 € TTC est validée automatiquement dès confirmation !
* **Journal comptable immuable & Export CSV :** suivi des émissions, compléments, débits, remboursements et encours (dette cartes actives).

---

## Visuels, Aperçu temps réel & PDF imprimable

* **5 visuels vectoriels inclus** : *Signature Boutique, Anniversaire, Fêtes & Noël, Merci & Attention, Célébration & Mariage*.
* **Téléversement libre en Back-Office** : ajoutez vos propres images (JPG / PNG / WebP).
* **Aperçu en direct** côté client (visuel, montant, bénéficiaire, expéditeur, message).
* **E-mail au bénéficiaire** (immédiat ou programmé à date choisie via CRON) + **carte PDF imprimable** générée avec le moteur TCPDF natif de PrestaShop.

---

## Comment l'ajouter dans votre boutique (4 méthodes sans coder)

1. **Page dédiée prête à l'emploi :** `/module/hdgiftcard/buy` *(raccourcissable en `/carte-cadeau` dans Paramètres de la boutique → Trafic & SEO)*, à lier dans le menu principal ou le pied de page.
2. **Shortcode dans n'importe quelle page CMS :** insérez simplement `[hdgiftcard]` dans une page (*Apparence → Pages*).
3. **Bandeau page d'accueil + Espace client :** activable en 1 clic en Back-Office + lien automatique **« Mes cartes cadeaux & soldes »** dans *Mon compte*.
4. **Catalogue produit :** rendez le produit « Carte cadeau » visible dans le catalogue en 1 clic si vous souhaitez qu'il apparaisse dans vos catégories et la recherche.
