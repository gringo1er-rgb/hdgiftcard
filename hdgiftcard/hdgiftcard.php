<?php
/**
 * HDGiftCard — Module de Carte Cadeau (Moyen de paiement comptable TVA 0% / 100%, compatible PS 1.7.7 à 9.x.x).
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

require_once dirname(__FILE__) . '/classes/HdGiftCardService.php';

class HDGiftCard extends PaymentModule
{
    /** @var bool Prevent duplicate admin order box rendering */
    private static $adminOrderRendered = false;

    /** @var array Prevent recursive hook execution when transitioning technical top-up orders */
    private static $transferringOrderIds = array();

    public function __construct()
    {
        $this->name = 'hdgiftcard';
        $this->tab = 'payments_gateways';
        $this->version = '1.2.0';
        $this->author = 'Hervé D';
        $this->need_instance = 0;
        $this->currencies = true;
        $this->currencies_mode = 'checkbox';
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array(
            'min' => '1.7.7.0',
            'max' => '9.99.99',
        );

        parent::__construct();

        $this->displayName = $this->l('HDGiftCard — Cartes Cadeaux (Moyen de paiement & TVA conforme)');
        $this->description = $this->l('Vendez et encaissez des cartes cadeaux traitées comme un véritable moyen de paiement (et non une remise) : TVA 0 % à l’émission, TVA 100 % sur les produits à la dépense, gratuité des frais de port préservée, complément universel compatible Paybox / CAWL / PayPal / Stripe, visuels + PDF imprimable.');
        $this->confirmUninstall = $this->l('Désinstaller HDGiftCard ? Les données comptables de cartes cadeaux en base seront conservées par sécurité.');
    }

    public function install()
    {
        $ok = parent::install()
            && $this->installDatabase()
            && $this->installDefaultConfig()
            && $this->installDefaultDesigns()
            && $this->ensureVirtualProducts()
            && $this->ensureTransferredOrderState()
            && $this->installSeoRoutes()
            && $this->installAdminTab()
            && $this->registerHook('paymentOptions')
            && $this->registerHook('paymentReturn')
            && $this->registerHook('displayOrderConfirmation')
            && $this->registerHook('displayHeader')
            && $this->registerHook('displayHome')
            && $this->registerHook('displayCustomerAccount')
            && $this->registerHook('displayShoppingCartFooter')
            && $this->registerHook('displayCheckoutSummaryTop')
            && $this->registerHook('actionOutputHTMLBefore')
            && $this->registerHook('actionOrderStatusPostUpdate')
            && $this->registerHook('actionPaymentConfirmation')
            && $this->registerHook('actionAdminControllerSetMedia');

        if (!$ok) {
            return false;
        }

        if (version_compare(_PS_VERSION_, '8.1.0', '>=')) {
            $this->registerHook('actionProductPriceCalculation');
        }

        if (version_compare(_PS_VERSION_, '1.7.7.0', '>=')) {
            $this->registerHook('displayAdminOrderMain');
        } else {
            $this->registerHook('displayAdminOrder');
        }

        return true;
    }

    public function uninstall()
    {
        $this->uninstallAdminTab();
        return parent::uninstall();
    }

    private function installDatabase()
    {
        $sql = array();

        $sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hdgiftcard_design` (
            `id_design` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code` VARCHAR(64) NOT NULL,
            `name` VARCHAR(120) NOT NULL,
            `filename` VARCHAR(255) NOT NULL,
            `is_custom` TINYINT(1) NOT NULL DEFAULT 0,
            `accent_color` VARCHAR(16) NOT NULL DEFAULT "#2F4A42",
            `text_color` VARCHAR(16) NOT NULL DEFAULT "#FFFFFF",
            `active` TINYINT(1) NOT NULL DEFAULT 1,
            `position` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`id_design`),
            KEY `idx_design_active` (`active`, `position`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

        $sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hdgiftcard_card` (
            `id_card` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code` VARCHAR(64) NOT NULL,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
            `id_currency` INT UNSIGNED NOT NULL DEFAULT 1,
            `id_order_source` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_customer_buyer` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_customer_owner` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_design` INT UNSIGNED NOT NULL DEFAULT 1,
            `initial_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `remaining_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `recipient_name` VARCHAR(150) NOT NULL DEFAULT "",
            `recipient_email` VARCHAR(180) NOT NULL DEFAULT "",
            `sender_name` VARCHAR(150) NOT NULL DEFAULT "",
            `message` TEXT NULL,
            `send_date` DATE NULL DEFAULT NULL,
            `sent_at` DATETIME NULL DEFAULT NULL,
            `expires_at` DATETIME NULL DEFAULT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT "active",
            `pdf_token` VARCHAR(64) NOT NULL DEFAULT "",
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_card`),
            UNIQUE KEY `uniq_hdgc_code` (`code`),
            KEY `idx_hdgc_status` (`status`),
            KEY `idx_hdgc_order_source` (`id_order_source`),
            KEY `idx_hdgc_buyer` (`id_customer_buyer`),
            KEY `idx_hdgc_recipient` (`recipient_email`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

        $sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hdgiftcard_movement` (
            `id_movement` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_card` INT UNSIGNED NOT NULL,
            `id_order` INT UNSIGNED NOT NULL DEFAULT 0,
            `type` VARCHAR(20) NOT NULL,
            `amount` DECIMAL(10,2) NOT NULL,
            `balance_after` DECIMAL(10,2) NOT NULL,
            `note` VARCHAR(255) NOT NULL DEFAULT "",
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_movement`),
            KEY `idx_hdgcm_card` (`id_card`),
            KEY `idx_hdgcm_order` (`id_order`),
            KEY `idx_hdgcm_date` (`date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

        $sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hdgiftcard_pending` (
            `id_pending` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_cart` INT UNSIGNED NOT NULL,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
            `kind` VARCHAR(20) NOT NULL DEFAULT "purchase",
            `id_card` INT UNSIGNED NOT NULL DEFAULT 0,
            `source_cart_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_design` INT UNSIGNED NOT NULL DEFAULT 1,
            `amount` DECIMAL(10,2) NOT NULL DEFAULT 50.00,
            `recipient_name` VARCHAR(150) NOT NULL DEFAULT "",
            `recipient_email` VARCHAR(180) NOT NULL DEFAULT "",
            `sender_name` VARCHAR(150) NOT NULL DEFAULT "",
            `message` TEXT NULL,
            `send_date` DATE NULL DEFAULT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT "pending",
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_pending`),
            KEY `idx_hdgcp_cart` (`id_cart`, `kind`, `status`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

        foreach ($sql as $query) {
            if (!Db::getInstance()->execute($query)) {
                return false;
            }
        }

        return true;
    }

    private function installDefaultConfig()
    {
        $token = function_exists('random_bytes') ? bin2hex(random_bytes(16)) : md5(uniqid('hdgc', true));
        $defaults = array(
            'HDGIFTCARD_CODE_PREFIX' => 'GIFT-',
            'HDGIFTCARD_VALIDITY_MONTHS' => '12',
            'HDGIFTCARD_MIN_AMOUNT' => '10',
            'HDGIFTCARD_MAX_AMOUNT' => '500',
            'HDGIFTCARD_ALLOW_CUSTOM_AMOUNT' => '1',
            'HDGIFTCARD_PRESET_AMOUNTS' => '25,50,75,100,150',
            'HDGIFTCARD_SHOW_ON_HOME' => '1',
            'HDGIFTCARD_SHOW_IN_CATALOG' => '0',
            'HDGIFTCARD_AUTO_REFUND_CANCEL' => '1',
            'HDGIFTCARD_ENABLE_MIXED_TOPUP' => '1',
            'HDGIFTCARD_ACCENT_COLOR' => '#2F4A42',
            'HDGIFTCARD_SECONDARY_COLOR' => '#B9653F',
            'HDGIFTCARD_CRON_TOKEN' => $token,
        );

        foreach ($defaults as $k => $v) {
            if (Configuration::get($k) === false) {
                Configuration::updateValue($k, $v);
            }
        }

        return true;
    }

    private function installDefaultDesigns()
    {
        $db = Db::getInstance();
        $count = (int) $db->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'hdgiftcard_design`');
        if ($count > 0) {
            return true;
        }

        $presets = array(
            array('code' => 'signature', 'name' => 'Signature Boutique', 'filename' => 'signature.svg', 'accent_color' => '#243C34', 'text_color' => '#FFFFFF', 'position' => 1),
            array('code' => 'birthday', 'name' => 'Anniversaire', 'filename' => 'birthday.svg', 'accent_color' => '#F7EFE4', 'text_color' => '#242926', 'position' => 2),
            array('code' => 'christmas', 'name' => 'Fêtes & Noël', 'filename' => 'christmas.svg', 'accent_color' => '#183027', 'text_color' => '#FFFFFF', 'position' => 3),
            array('code' => 'thanks', 'name' => 'Merci & Attention', 'filename' => 'thanks.svg', 'accent_color' => '#F3EFE8', 'text_color' => '#242926', 'position' => 4),
            array('code' => 'celebration', 'name' => 'Célébration & Mariage', 'filename' => 'celebration.svg', 'accent_color' => '#F6E7DF', 'text_color' => '#242926', 'position' => 5),
        );

        foreach ($presets as $p) {
            $db->insert('hdgiftcard_design', array(
                'code' => pSQL($p['code']),
                'name' => pSQL($p['name']),
                'filename' => pSQL($p['filename']),
                'is_custom' => 0,
                'accent_color' => pSQL($p['accent_color']),
                'text_color' => pSQL($p['text_color']),
                'active' => 1,
                'position' => (int) $p['position'],
            ));
        }

        return true;
    }

    /**
     * Ensure both 0% VAT virtual products exist: Gift Card purchase + Gift Card top-up.
     *
     * @return bool
     */
    public function ensureVirtualProducts()
    {
        $cfg = HdGiftCardService::getConfig();

        // 1. Gift Card Purchase product (0% VAT, virtual, no shipping)
        $buyId = (int) Configuration::get('HDGIFTCARD_PRODUCT_BUY_ID');
        $buyLoaded = false;
        if ($buyId > 0) {
            $p = new Product($buyId);
            $buyLoaded = Validate::isLoadedObject($p);
        }
        if (!$buyLoaded) {
            $buyId = $this->createVirtualProduct(
                'Carte cadeau',
                'carte-cadeau',
                'HDGIFTCARD-BUY',
                50.00,
                $cfg['show_in_catalog'] ? 'both' : 'none'
            );
            if ($buyId > 0) {
                Configuration::updateValue('HDGIFTCARD_PRODUCT_BUY_ID', $buyId);
            }
        }

        // 2. Hidden mixed-payment remainder product (0% VAT, virtual, no shipping — for universal Paybox/CAWL/PayPal mixed payment)
        $topupId = (int) Configuration::get('HDGIFTCARD_PRODUCT_TOPUP_ID');
        $topupLoaded = false;
        if ($topupId > 0) {
            $p2 = new Product($topupId);
            $topupLoaded = Validate::isLoadedObject($p2);
        }
        if (!$topupLoaded) {
            $topupId = $this->createVirtualProduct(
                'Complément de paiement de votre panier',
                'complement-paiement-panier',
                'HDGIFTCARD-TOPUP',
                10.00,
                'none',
                '<p>Règlement du solde restant de votre panier en complément de votre carte cadeau (sans frais de port supplémentaires).</p>',
                '<p>Ce montant correspond uniquement au reste à payer de votre panier après déduction du solde disponible sur votre carte cadeau. Votre commande complète est validée automatiquement dès confirmation de ce règlement.</p>'
            );
            if ($topupId > 0) {
                Configuration::updateValue('HDGIFTCARD_PRODUCT_TOPUP_ID', $topupId);
            }
        }

        return ($buyId > 0 && $topupId > 0);
    }

    /**
     * Upgrade helper: update legacy default wording "Complément de carte cadeau" to customer-friendly
     * "Complément de paiement de votre panier" without touching merchant-customized product names.
     */
    public function syncTopupProductWording()
    {
        $topupId = (int) Configuration::get('HDGIFTCARD_PRODUCT_TOPUP_ID');
        if ($topupId <= 0) {
            return;
        }
        $p = new Product($topupId);
        if (!Validate::isLoadedObject($p)) {
            return;
        }

        $changed = false;
        foreach (Language::getLanguages(false) as $lang) {
            $idLang = (int) $lang['id_lang'];
            $curName = isset($p->name[$idLang]) ? trim((string) $p->name[$idLang]) : '';
            if ($curName === '' || $curName === 'Complément de carte cadeau') {
                $p->name[$idLang] = 'Complément de paiement de votre panier';
                $p->link_rewrite[$idLang] = 'complement-paiement-panier';
                $p->description_short[$idLang] = '<p>Règlement du solde restant de votre panier en complément de votre carte cadeau (sans frais de port supplémentaires).</p>';
                $p->description[$idLang] = '<p>Ce montant correspond uniquement au reste à payer de votre panier après déduction du solde disponible sur votre carte cadeau. Votre commande complète est validée automatiquement dès confirmation de ce règlement.</p>';
                $changed = true;
            }
        }
        if ($changed) {
            $p->update();
        }
    }

    private function createVirtualProduct($title, $slug, $ref, $price, $visibility, $descShort = null, $descLong = null)
    {
        $languages = Language::getLanguages(false);
        $product = new Product();
        $product->reference = $ref;
        $product->is_virtual = 1;
        $product->active = 1;
        $product->visibility = $visibility;
        $product->id_category_default = (int) Configuration::get('PS_HOME_CATEGORY') ?: 2;
        $product->id_tax_rules_group = 0; // Strictly 0% VAT (EU Multi-Purpose Voucher rule)
        $product->price = round((float) $price, 2);
        $product->minimal_quantity = 1;
        $product->available_for_order = 1;
        $product->show_price = 1;

        $shortHtml = $descShort !== null ? $descShort : '<p>Carte cadeau utilisable comme moyen de paiement sur toute la boutique (non soumise à TVA à l’émission).</p>';
        $longHtml = $descLong !== null ? $descLong : '<p>Bon à usages multiples (TVA 0 % à l’achat, TVA applicable sur les articles lors de la dépense). Utilisable en une ou plusieurs fois.</p>';

        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            $product->name[$idLang] = $title;
            $product->link_rewrite[$idLang] = $slug;
            $product->description_short[$idLang] = $shortHtml;
            $product->description[$idLang] = $longHtml;
        }

        if (!$product->add()) {
            return 0;
        }

        $product->addToCategories(array($product->id_category_default));
        StockAvailable::setQuantity((int) $product->id, 0, 9999);
        StockAvailable::setProductOutOfStock((int) $product->id, 1);

        return (int) $product->id;
    }

    /**
     * Create (or retrieve) the dedicated non-revenue PrestaShop OrderState used for technical mixed-payment
     * complement orders once their amount has been transferred onto the final full-VAT product order.
     * Because logable=0 and paid=0, PrestaShop sets valid=0 so Dashboard & accounting exports NEVER double-count it!
     *
     * @return int OrderState ID
     */
    public function ensureTransferredOrderState()
    {
        $existingId = (int) Configuration::get('HDGIFTCARD_OS_TOPUP_TRANSFERRED');
        if ($existingId > 0) {
            $os = new OrderState($existingId);
            if (Validate::isLoadedObject($os) && !(int) $os->deleted) {
                return $existingId;
            }
        }

        $os = new OrderState();
        $os->module_name = $this->name;
        $os->color = '#607D8B';
        $os->unremovable = 1;
        $os->hidden = 0;
        $os->send_email = 0;
        $os->delivery = 0;
        $os->shipped = 0;
        $os->logable = 0; // Sets ps_orders.valid = 0 -> excluded from PrestaShop revenue & accounting exports!
        $os->paid = 0;    // Excluded from accounting exports filtering on paid states!
        $os->invoice = 0;
        $os->pdf_invoice = 0;
        $os->pdf_delivery = 0;

        foreach (Language::getLanguages(false) as $lang) {
            $idLang = (int) $lang['id_lang'];
            $iso = strtolower((string) $lang['iso_code']);
            if ($iso === 'en') {
                $os->name[$idLang] = 'Cart remainder — Transferred (non-revenue)';
            } elseif ($iso === 'nl') {
                $os->name[$idLang] = 'Winkelwagen saldo — Overgedragen (geen omzet)';
            } else {
                $os->name[$idLang] = 'Complément panier — Transféré (hors CA)';
            }
        }

        if ($os->add()) {
            Configuration::updateValue('HDGIFTCARD_OS_TOPUP_TRANSFERRED', (int) $os->id);
            return (int) $os->id;
        }

        return 0;
    }

    /**
     * Transition a technical complement order (#2) to the dedicated non-revenue status once the final
     * product order (#3) exists, eliminating any double-counting in PrestaShop & accounting exports.
     *
     * @param int $topupOrderId
     * @param int $finalOrderId
     */
    public function markTopupOrderTransferred($topupOrderId, $finalOrderId)
    {
        $topupOrderId = (int) $topupOrderId;
        $finalOrderId = (int) $finalOrderId;
        if ($topupOrderId <= 0 || $finalOrderId <= 0) {
            return;
        }
        if (!empty(self::$transferringOrderIds[$topupOrderId])) {
            return;
        }

        $transferredStateId = $this->ensureTransferredOrderState();
        if ($transferredStateId <= 0) {
            return;
        }

        $topupOrder = new Order($topupOrderId);
        if (!Validate::isLoadedObject($topupOrder)) {
            return;
        }
        if ((int) $topupOrder->current_state === $transferredStateId && (int) $topupOrder->valid === 0) {
            return;
        }

        self::$transferringOrderIds[$topupOrderId] = true;
        try {
            $history = new OrderHistory();
            $history->id_order = $topupOrderId;
            $history->changeIdOrderState($transferredStateId, $topupOrder, true);
            $history->add(true);

            // Belt-and-suspenders: guarantee ps_orders.valid = 0 and current_state = transferredStateId
            Db::getInstance()->update(
                'orders',
                array(
                    'current_state' => $transferredStateId,
                    'valid' => 0,
                ),
                '`id_order` = ' . $topupOrderId
            );

            // Add an internal private order message for full auditability
            $msg = new Message();
            $msg->id_order = $topupOrderId;
            $msg->id_customer = (int) $topupOrder->id_customer;
            $msg->id_cart = (int) $topupOrder->id_cart;
            $msg->private = 1;
            $msg->message = 'HDGiftCard : complément de ' . number_format((float) $topupOrder->total_paid_tax_incl, 2, ',', ' ')
                . ' € transféré sur la commande produits #' . $finalOrderId
                . '. Cette commande technique est passée en statut hors CA (valid = 0) pour éviter tout doublon dans les extractions comptables.';
            $msg->add();
        } catch (Throwable $e) {
            PrestaShopLogger::addLog(
                'HDGiftCard markTopupOrderTransferred failed for order #' . $topupOrderId . ': ' . $e->getMessage(),
                2,
                null,
                'Order',
                $topupOrderId
            );
        } finally {
            unset(self::$transferringOrderIds[$topupOrderId]);
        }
    }

    /**
     * Schedule transition of technical complement order at PHP shutdown so it always runs AFTER
     * PrestaShop finishes inserting the triggering "Payment accepted" row into ps_order_history.
     *
     * @param int  $topupOrderId
     * @param int  $finalOrderId
     * @param bool $deferToShutdown
     */
    private function scheduleTopupOrderTransfer($topupOrderId, $finalOrderId, $deferToShutdown = true)
    {
        $topupOrderId = (int) $topupOrderId;
        $finalOrderId = (int) $finalOrderId;
        if ($topupOrderId <= 0 || $finalOrderId <= 0) {
            return;
        }
        if (!$deferToShutdown) {
            $this->markTopupOrderTransferred($topupOrderId, $finalOrderId);
            return;
        }

        $self = $this;
        register_shutdown_function(function () use ($self, $topupOrderId, $finalOrderId) {
            $self->markTopupOrderTransferred($topupOrderId, $finalOrderId);
        });
    }

    /**
     * Upgrade helper: transition any historical technical complement orders whose final product order already exists
     * to the dedicated non-revenue status so past periods also export without double-counting.
     *
     * @return int Number of reconciled complement orders
     */
    public function reconcileTransferredTopupOrders()
    {
        $transferredStateId = $this->ensureTransferredOrderState();
        if ($transferredStateId <= 0) {
            return 0;
        }

        $rows = Db::getInstance()->executeS(
            'SELECT o_topup.`id_order` AS `topup_order_id`,
                    o_final.`id_order` AS `final_order_id`
             FROM `' . _DB_PREFIX_ . 'hdgiftcard_pending` p
             INNER JOIN `' . _DB_PREFIX_ . 'orders` o_topup ON o_topup.`id_cart` = p.`id_cart`
             INNER JOIN `' . _DB_PREFIX_ . 'orders` o_final ON o_final.`id_cart` = p.`source_cart_id`
             WHERE p.`kind` = "topup"
               AND o_topup.`current_state` != ' . (int) $transferredStateId,
            true,
            false
        );

        $count = 0;
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $this->markTopupOrderTransferred((int) $row['topup_order_id'], (int) $row['final_order_id']);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Register clean SEO URLs in PrestaShop's native Traffic & SEO (ps_meta) table so:
     *  - /carte-cadeau (FR), /gift-card (EN), /cadeaukaart (NL)... route natively to module-hdgiftcard-buy
     *  - /solde-carte-cadeau (FR), /gift-card-balance (EN)... route natively to module-hdgiftcard-balance
     *  - Both pages are selectable in PrestaShop menus / MegaMenus and editable in Shop Parameters -> Traffic & SEO.
     *
     * @return bool
     */
    public function installSeoRoutes()
    {
        $routes = array(
            'module-' . $this->name . '-buy' => array(
                'fr' => array('title' => 'Carte cadeau', 'description' => 'Offrez une carte cadeau personnalisable utilisable sur toute la boutique.', 'slug' => 'carte-cadeau', 'fallback' => 'offrir-carte-cadeau'),
                'en' => array('title' => 'Gift card', 'description' => 'Offer a customizable gift card valid across the entire store.', 'slug' => 'gift-card', 'fallback' => 'buy-gift-card'),
                'nl' => array('title' => 'Cadeaukaart', 'description' => 'Geef een gepersonaliseerde cadeaukaart voor de hele winkel.', 'slug' => 'cadeaukaart', 'fallback' => 'cadeaubon'),
                'de' => array('title' => 'Geschenkgutschein', 'description' => 'Verschenken Sie einen personalisierten Geschenkgutschein.', 'slug' => 'geschenkgutschein', 'fallback' => 'gutschein-kaufen'),
                'es' => array('title' => 'Tarjeta regalo', 'description' => 'Regala una tarjeta regalo personalizable para toda la tienda.', 'slug' => 'tarjeta-regalo', 'fallback' => 'comprar-tarjeta-regalo'),
                'it' => array('title' => 'Carta regalo', 'description' => 'Regala una carta regalo personalizzabile valida su tutto il negozio.', 'slug' => 'carta-regalo', 'fallback' => 'acquista-carta-regalo'),
            ),
            'module-' . $this->name . '-balance' => array(
                'fr' => array('title' => 'Solde carte cadeau', 'description' => 'Consultez le solde et la validité de votre carte cadeau.', 'slug' => 'solde-carte-cadeau', 'fallback' => 'verifier-carte-cadeau'),
                'en' => array('title' => 'Gift card balance', 'description' => 'Check your gift card balance and expiration date.', 'slug' => 'gift-card-balance', 'fallback' => 'check-gift-card'),
                'nl' => array('title' => 'Saldo cadeaukaart', 'description' => 'Bekijk het saldo van uw cadeaukaart.', 'slug' => 'saldo-cadeaukaart', 'fallback' => 'saldo-cadeaubon'),
                'de' => array('title' => 'Guthaben Geschenkgutschein', 'description' => 'Prüfen Sie das Guthaben Ihres Geschenkgutscheins.', 'slug' => 'guthaben-geschenkgutschein', 'fallback' => 'gutschein-saldo'),
                'es' => array('title' => 'Saldo tarjeta regalo', 'description' => 'Consulta el saldo de tu tarjeta regalo.', 'slug' => 'saldo-tarjeta-regalo', 'fallback' => 'consultar-tarjeta-regalo'),
                'it' => array('title' => 'Saldo carta regalo', 'description' => 'Controlla il saldo della tua carta regalo.', 'slug' => 'saldo-carta-regalo', 'fallback' => 'verifica-carta-regalo'),
            ),
        );

        $db = Db::getInstance();
        $languages = Language::getLanguages(false);
        $shops = Shop::getShops(true, null, true);
        if (empty($shops)) {
            $shops = array((int) Configuration::get('PS_SHOP_DEFAULT') ?: 1);
        }

        foreach ($routes as $page => $langMap) {
            $idMeta = (int) $db->getValue(
                'SELECT `id_meta` FROM `' . _DB_PREFIX_ . 'meta` WHERE `page` = "' . pSQL($page) . '"',
                false
            );
            if ($idMeta <= 0) {
                $meta = new Meta();
                $meta->page = $page;
                $meta->configurable = 1;
                foreach ($languages as $lang) {
                    $idLang = (int) $lang['id_lang'];
                    $iso = strtolower((string) $lang['iso_code']);
                    $spec = isset($langMap[$iso]) ? $langMap[$iso] : $langMap['fr'];
                    $slug = $this->pickAvailableMetaSlug($spec['slug'], $spec['fallback'], $idLang, 0);
                    $meta->title[$idLang] = $spec['title'];
                    $meta->description[$idLang] = $spec['description'];
                    $meta->url_rewrite[$idLang] = $slug;
                }
                $meta->add();
            } else {
                // Ensure every language has a non-empty url_rewrite
                foreach ($shops as $idShop) {
                    foreach ($languages as $lang) {
                        $idLang = (int) $lang['id_lang'];
                        $iso = strtolower((string) $lang['iso_code']);
                        $spec = isset($langMap[$iso]) ? $langMap[$iso] : $langMap['fr'];
                        $existing = $db->getRow(
                            'SELECT `url_rewrite` FROM `' . _DB_PREFIX_ . 'meta_lang`
                             WHERE `id_meta` = ' . $idMeta . ' AND `id_shop` = ' . (int) $idShop . ' AND `id_lang` = ' . $idLang,
                            false
                        );
                        if (!is_array($existing) || empty($existing)) {
                            $slug = $this->pickAvailableMetaSlug($spec['slug'], $spec['fallback'], $idLang, $idMeta);
                            $db->insert('meta_lang', array(
                                'id_meta' => $idMeta,
                                'id_shop' => (int) $idShop,
                                'id_lang' => $idLang,
                                'title' => pSQL($spec['title']),
                                'description' => pSQL($spec['description']),
                                'keywords' => '',
                                'url_rewrite' => pSQL($slug),
                            ));
                        } elseif (trim((string) $existing['url_rewrite']) === '') {
                            $slug = $this->pickAvailableMetaSlug($spec['slug'], $spec['fallback'], $idLang, $idMeta);
                            $db->update(
                                'meta_lang',
                                array('url_rewrite' => pSQL($slug)),
                                '`id_meta` = ' . $idMeta . ' AND `id_shop` = ' . (int) $idShop . ' AND `id_lang` = ' . $idLang
                            );
                        }
                    }
                }
            }
        }

        return true;
    }

    /**
     * Pick a conflict-free url_rewrite for ps_meta_lang.
     *
     * @param string $preferred
     * @param string $fallback
     * @param int    $idLang
     * @param int    $excludeMetaId
     * @return string
     */
    private function pickAvailableMetaSlug($preferred, $fallback, $idLang, $excludeMetaId = 0)
    {
        $db = Db::getInstance();
        $conflict = (int) $db->getValue(
            'SELECT `id_meta` FROM `' . _DB_PREFIX_ . 'meta_lang`
             WHERE `url_rewrite` = "' . pSQL($preferred) . '"
               AND `id_lang` = ' . (int) $idLang . '
               AND `id_meta` != ' . (int) $excludeMetaId . '
             LIMIT 1',
            false
        );
        if ($conflict <= 0) {
            return $preferred;
        }
        return $fallback;
    }

    private function installAdminTab()
    {
        $existingId = (int) Tab::getIdFromClassName('AdminHdGiftCard');
        if ($existingId > 0) {
            return true;
        }

        $parentId = (int) Tab::getIdFromClassName('AdminParentOrders');
        if ($parentId <= 0) {
            $parentId = (int) Tab::getIdFromClassName('SELL');
        }

        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = 'AdminHdGiftCard';
        $tab->module = $this->name;
        $tab->id_parent = $parentId > 0 ? $parentId : 0;
        if (property_exists($tab, 'icon')) {
            $tab->icon = 'card_giftcard';
        }

        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[(int) $lang['id_lang']] = 'Cartes cadeaux';
        }

        return (bool) $tab->add();
    }

    private function uninstallAdminTab()
    {
        $id = (int) Tab::getIdFromClassName('AdminHdGiftCard');
        if ($id > 0) {
            $tab = new Tab($id);
            $tab->delete();
        }
    }

    /* =========================================================================
     * PAYMENT HOOKS (TRUE PAYMENT METHOD — PRESERVES VAT & FREE SHIPPING)
     * ========================================================================= */

    public function hookPaymentOptions($params)
    {
        if (!$this->active || empty($params['cart']) || !$params['cart'] instanceof Cart) {
            return array();
        }

        /** @var Cart $cart */
        $cart = $params['cart'];
        $cfg = HdGiftCardService::getConfig();

        // Do not allow paying a gift card purchase or top-up with another gift card
        foreach ($cart->getProducts() as $p) {
            $pid = (int) $p['id_product'];
            if ($pid === $cfg['product_buy_id'] || $pid === $cfg['product_topup_id']) {
                return array();
            }
        }

        $cartTotal = round((float) $cart->getOrderTotal(true, Cart::BOTH), 2);
        if ($cartTotal <= 0) {
            return array();
        }

        $this->context->smarty->assign(array(
            'hdgc_cart_total' => $cartTotal,
            'hdgc_cart_total_formatted' => number_format($cartTotal, 2, ',', ' ') . ' €',
            'hdgc_pay_url' => $this->context->link->getModuleLink($this->name, 'pay', array(), true),
            'hdgc_check_url' => $this->context->link->getModuleLink($this->name, 'ajax', array('action' => 'check'), true),
            'hdgc_enable_mixed_topup' => $cfg['enable_mixed_topup'],
            'hdgc_accent' => $cfg['accent_color'],
            'hdgc_secondary' => $cfg['secondary_color'],
        ));

        $option = new PaymentOption();
        $option->setModuleName($this->name)
            ->setCallToActionText($this->l('Payer par Carte Cadeau (moyen de paiement)'))
            ->setForm($this->fetch('module:hdgiftcard/views/templates/hook/payment_option.tpl'));

        return array($option);
    }

    public function hookPaymentReturn($params)
    {
        return $this->renderOrderConfirmationBlock($params);
    }

    public function hookDisplayOrderConfirmation($params)
    {
        return $this->renderOrderConfirmationBlock($params);
    }

    private function renderOrderConfirmationBlock($params)
    {
        $order = isset($params['order']) ? $params['order'] : (isset($params['objOrder']) ? $params['objOrder'] : null);
        if (!$order instanceof Order || !Validate::isLoadedObject($order)) {
            return '';
        }

        // 1. Check if this order was a universal mixed-payment TOP-UP order
        $topupPending = HdGiftCardService::getPendingByCartId((int) $order->id_cart, 'topup', false);
        if ($topupPending !== null) {
            // If already paid (e.g. CB/PayPal synchronous) and not yet auto-processed, finalize right away
            if ($order->hasBeenPaid()) {
                $this->processPaidOrder((int) $order->id);
            }

            $card = HdGiftCardService::getCardById((int) $topupPending['id_card']);
            $sourceCartId = (int) $topupPending['source_cart_id'];
            $finalOrderId = (int) Db::getInstance()->getValue(
                'SELECT `id_order` FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_cart` = ' . $sourceCartId,
                false
            );

            $sourceTotal = 0.0;
            $sourceItemsCount = 0;
            $sourceCartStillOpen = false;
            if ($finalOrderId <= 0 && $sourceCartId > 0) {
                $sc = new Cart($sourceCartId);
                if (Validate::isLoadedObject($sc) && !$sc->orderExists()) {
                    $prods = $sc->getProducts();
                    $sourceItemsCount = count($prods);
                    $sourceTotal = round((float) $sc->getOrderTotal(true, Cart::BOTH), 2);
                    $sourceCartStillOpen = ($sourceItemsCount > 0);
                }
            }

            $this->context->smarty->assign(array(
                'hdgc_mode' => 'topup',
                'hdgc_card' => $card,
                'hdgc_topup_amount' => (float) $topupPending['amount'],
                'hdgc_topup_paid' => (bool) $order->hasBeenPaid(),
                'hdgc_topup_payment' => (string) $order->payment,
                'hdgc_source_cart_id' => $sourceCartId,
                'hdgc_source_cart_open' => $sourceCartStillOpen,
                'hdgc_source_total' => $sourceTotal,
                'hdgc_source_items_count' => $sourceItemsCount,
                'hdgc_final_order_id' => $finalOrderId,
                'hdgc_final_order_url' => $this->context->link->getPageLink('history', true),
                'hdgc_balance_url' => $this->context->link->getModuleLink($this->name, 'balance', array(), true),
                'hdgc_restore_url' => $this->context->link->getModuleLink($this->name, 'pay', array('action' => 'restore_cart', 'id_pending' => (int) $topupPending['id_pending']), true),
                'hdgc_resume_url' => $this->context->link->getModuleLink($this->name, 'pay', array('action' => 'resume', 'id_pending' => (int) $topupPending['id_pending']), true),
            ));
            return $this->fetch('module:hdgiftcard/views/templates/hook/order_confirmation.tpl');
        }

        // 2. Check if this order purchased a Gift Card
        $issuedCard = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `id_order_source` = ' . (int) $order->id . ' ORDER BY `id_card` DESC'
        );
        if (is_array($issuedCard) && !empty($issuedCard)) {
            $pdfUrl = $this->context->link->getModuleLink(
                $this->name,
                'pdf',
                array('code' => $issuedCard['code'], 'token' => $issuedCard['pdf_token']),
                true
            );
            $this->context->smarty->assign(array(
                'hdgc_mode' => 'purchased',
                'hdgc_card' => $issuedCard,
                'hdgc_pdf_url' => $pdfUrl,
            ));
            return $this->fetch('module:hdgiftcard/views/templates/hook/order_confirmation.tpl');
        }

        // 3. Check if this order was paid with a Gift Card
        $debit = HdGiftCardService::findOrderDebitMovement((int) $order->id);
        if ($debit !== null) {
            $card = HdGiftCardService::getCardById((int) $debit['id_card']);
            $this->context->smarty->assign(array(
                'hdgc_mode' => 'paid',
                'hdgc_card' => $card,
                'hdgc_debited' => abs((float) $debit['amount']),
                'hdgc_balance_after' => (float) $debit['balance_after'],
            ));
            return $this->fetch('module:hdgiftcard/views/templates/hook/order_confirmation.tpl');
        }

        return '';
    }

    /* =========================================================================
     * DYNAMIC PRICING, ORDER LIFECYCLE, HOME BANNER, SHORTCODE & ACCOUNT
     * ========================================================================= */

    public function hookActionProductPriceCalculation($params)
    {
        $cfg = HdGiftCardService::getConfig();
        $productId = (int) (isset($params['id_product']) ? $params['id_product'] : 0);
        if ($productId <= 0 || ($productId !== $cfg['product_buy_id'] && $productId !== $cfg['product_topup_id'])) {
            return;
        }

        $cartId = (int) (isset($params['id_cart']) ? $params['id_cart'] : 0);
        if ($cartId <= 0 && isset($params['context']->cart) && $params['context']->cart instanceof Cart) {
            $cartId = (int) $params['context']->cart->id;
        }
        if ($cartId <= 0 && isset($this->context->cart) && $this->context->cart instanceof Cart) {
            $cartId = (int) $this->context->cart->id;
        }

        if ($cartId > 0) {
            $kind = ($productId === $cfg['product_topup_id']) ? 'topup' : 'purchase';
            $pending = HdGiftCardService::getPendingByCartId($cartId, $kind, false);
            if ($pending !== null && (float) $pending['amount'] > 0) {
                $params['price'] = (float) $pending['amount'];
                return;
            }
        }
    }

    public function hookActionPaymentConfirmation($params)
    {
        $orderId = (int) (isset($params['id_order']) ? $params['id_order'] : 0);
        if ($orderId > 0) {
            $this->processPaidOrder($orderId, true);
        }
    }

    public function hookActionOrderStatusPostUpdate($params)
    {
        $orderId = (int) (isset($params['id_order']) ? $params['id_order'] : 0);
        if ($orderId <= 0 || empty($params['newOrderStatus'])) {
            return;
        }

        $newState = $params['newOrderStatus'];
        $stateId = (int) $newState->id;

        // Paid state -> issue purchased gift card OR finalize universal top-up
        // Pass $assumePaid = true because PrestaShop fires actionOrderStatusPostUpdate BEFORE inserting into ps_order_history!
        if (!empty($newState->paid) || $stateId === (int) Configuration::get('PS_OS_PAYMENT')) {
            $this->processPaidOrder($orderId, true);
            return;
        }

        // Cancelled / Refunded state -> auto-recredit gift card if enabled
        $cfg = HdGiftCardService::getConfig();
        if ($cfg['auto_refund_cancel']) {
            $cancelIds = array_filter(array(
                (int) Configuration::get('PS_OS_CANCELED'),
                (int) Configuration::get('PS_OS_REFUND'),
            ));
            if (in_array($stateId, $cancelIds, true)) {
                $debit = HdGiftCardService::findOrderDebitMovement($orderId);
                if ($debit !== null && !HdGiftCardService::hasOrderRefundMovement($orderId)) {
                    HdGiftCardService::creditCard(
                        (int) $debit['id_card'],
                        abs((float) $debit['amount']),
                        HdGiftCardService::MOVE_REFUND,
                        $orderId,
                        'Recrédit automatique suite annulation/remboursement commande #' . $orderId
                    );
                }
            }
        }
    }

    /**
     * Process a paid order (100% idempotent — safe if triggered by both actionPaymentConfirmation and actionOrderStatusPostUpdate):
     * 1) If it bought a gift card -> issue code, log movement, send email if due today.
     * 2) If it paid a universal mixed-payment top-up -> credit card & auto-validate original product cart!
     *
     * @param int  $orderId
     * @param bool $assumePaid True when called from a confirmed paid-status transition hook (before ps_order_history insert)
     */
    public function processPaidOrder($orderId, $assumePaid = false)
    {
        $order = new Order((int) $orderId);
        if (!Validate::isLoadedObject($order)) {
            return;
        }
        if (!$assumePaid && !$order->hasBeenPaid() && !(int) $order->valid) {
            return;
        }

        $cartId = (int) $order->id_cart;

        // Case 1: Gift card purchase
        $purchase = HdGiftCardService::getPendingByCartId($cartId, 'purchase', true);
        if ($purchase !== null) {
            $alreadyIssued = Db::getInstance()->getValue(
                'SELECT `id_card` FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `id_order_source` = ' . (int) $order->id,
                false
            );
            if (!$alreadyIssued) {
                $customer = new Customer((int) $order->id_customer);
                $senderName = trim((string) $purchase['sender_name']);
                if ($senderName === '' && Validate::isLoadedObject($customer)) {
                    $senderName = trim($customer->firstname . ' ' . $customer->lastname);
                }

                $card = HdGiftCardService::createCard(array(
                    'amount' => (float) $purchase['amount'],
                    'id_shop' => (int) $order->id_shop,
                    'id_currency' => (int) $order->id_currency,
                    'id_order_source' => (int) $order->id,
                    'id_customer_buyer' => (int) $order->id_customer,
                    'id_design' => (int) $purchase['id_design'],
                    'recipient_name' => (string) $purchase['recipient_name'],
                    'recipient_email' => (string) $purchase['recipient_email'],
                    'sender_name' => $senderName,
                    'message' => (string) $purchase['message'],
                    'send_date' => !empty($purchase['send_date']) ? (string) $purchase['send_date'] : date('Y-m-d'),
                    'note' => 'Achat carte cadeau — commande #' . (int) $order->id . ' (TVA 0 %)',
                ));

                if ($card !== null) {
                    $sendDate = !empty($card['send_date']) ? (string) $card['send_date'] : date('Y-m-d');
                    if ($sendDate <= date('Y-m-d')) {
                        HdGiftCardService::sendCardEmail($card);
                    }
                }
            }
            HdGiftCardService::markPendingProcessed((int) $purchase['id_pending']);
            return;
        }

        // Case 2: Universal mixed-payment complement (Paybox, CAWL, PayPal, Monetico, Bankwire, Check...)
        // Zero-double-counting accounting flow:
        //  1) Validate original product order (#3) for full cart total (e.g. 75 EUR TTC, 100% VAT, free shipping preserved),
        //     debiting ONLY the actual gift card balance part (e.g. 50 EUR) and recording BOTH real payments in ps_order_payment (50 EUR + 25 EUR)!
        //  2) Transition this technical complement order (#2, 25 EUR) to "Complément panier — Transféré (hors CA)" (logable=0, paid=0, valid=0)
        //     so PrestaShop & accounting exports count 1 order for 75 EUR (never 2 orders for 100 EUR!).
        //  3) Fallback: if the original cart can no longer be converted (e.g. product out of stock after bankwire delay),
        //     credit the +25 EUR onto the gift card so the customer never loses a cent.
        $topup = HdGiftCardService::getPendingByCartId($cartId, 'topup', true);
        if ($topup !== null) {
            $idCard = (int) $topup['id_card'];
            $topupAmount = round((float) $topup['amount'], 2);
            $sourceCartId = (int) $topup['source_cart_id'];

            $finalOrderId = 0;
            if ($sourceCartId > 0) {
                $existingFinalId = (int) Db::getInstance()->getValue(
                    'SELECT `id_order` FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_cart` = ' . $sourceCartId,
                    false
                );
                if ($existingFinalId > 0) {
                    $finalOrderId = $existingFinalId;
                } else {
                    $finalOrderId = $this->completeSourceCartWithGiftCard($sourceCartId, $idCard, $order, $topupAmount);
                }
            }

            if ($finalOrderId > 0) {
                HdGiftCardService::markPendingProcessed((int) $topup['id_pending']);
                $this->scheduleTopupOrderTransfer((int) $order->id, $finalOrderId, (bool) $assumePaid);
                return;
            }

            // Safety fallback: source cart could not be converted (e.g. out of stock or already modified) -> credit card so customer keeps full value!
            $alreadyCredited = (bool) Db::getInstance()->getValue(
                'SELECT `id_movement` FROM `' . _DB_PREFIX_ . 'hdgiftcard_movement`
                 WHERE `id_card` = ' . $idCard . ' AND `id_order` = ' . (int) $order->id . ' AND `type` = "topup" LIMIT 1',
                false
            );

            $creditOk = true;
            if (!$alreadyCredited) {
                $creditRes = HdGiftCardService::creditCard(
                    $idCard,
                    $topupAmount,
                    HdGiftCardService::MOVE_TOPUP,
                    (int) $order->id,
                    'Crédit carte cadeau (panier initial non convertible, TVA 0 %) — commande #' . (int) $order->id . ' (' . $order->payment . ')'
                );
                $creditOk = !empty($creditRes['ok']);
                if (!$creditOk) {
                    PrestaShopLogger::addLog(
                        'HDGiftCard processPaidOrder fallback credit failed for order #' . (int) $order->id . ': ' . (isset($creditRes['error']) ? $creditRes['error'] : 'unknown'),
                        3,
                        null,
                        'Order',
                        (int) $order->id
                    );
                }
            }

            if ($creditOk) {
                HdGiftCardService::markPendingProcessed((int) $topup['id_pending']);
                PrestaShopLogger::addLog(
                    'HDGiftCard complement order #' . (int) $order->id . ' (+' . $topupAmount . ' EUR) fell back to crediting card #' . $idCard . ' because source cart #' . $sourceCartId . ' could not be auto-validated.',
                    2,
                    null,
                    'Order',
                    (int) $order->id
                );
            }
        }
    }

    /**
     * Validate the original product cart using the gift card balance (+ optional paid complement order).
     * Full 100% VAT & free shipping stay intact, and ps_order_payment reflects the exact split (Gift Card + Complement)!
     * Safely hydrates Context so it works identically from Front-Office, async bank IPN, AND Back-Office (bankwire/check validation)!
     *
     * @param int        $sourceCartId
     * @param int        $idCard
     * @param Order|null $topupOrder
     * @param float      $topupPaidAmount
     * @return int Created Order ID (or 0 on failure)
     */
    public function completeSourceCartWithGiftCard($sourceCartId, $idCard, $topupOrder = null, $topupPaidAmount = 0.0)
    {
        $sourceCartMeta = new Cart((int) $sourceCartId);
        if (!Validate::isLoadedObject($sourceCartMeta) || $sourceCartMeta->orderExists()) {
            return 0;
        }

        $card = HdGiftCardService::getCardById((int) $idCard);
        if (!$card || $card['status'] !== HdGiftCardService::STATUS_ACTIVE) {
            return 0;
        }

        $customer = new Customer((int) $sourceCartMeta->id_customer);
        if (!Validate::isLoadedObject($customer)) {
            return 0;
        }

        // Hydrate PrestaShop Context cleanly (critical when triggered from Back-Office on bankwire/check confirmation!)
        $ctx = Context::getContext();
        $prevCart = $ctx->cart;
        $prevCustomer = $ctx->customer;
        $prevCurrency = $ctx->currency;
        $prevLanguage = $ctx->language;
        $prevShop = $ctx->shop;
        $prevCountry = $ctx->country;
        $prevLink = $ctx->link;

        $ctx->shop = new Shop((int) ($sourceCartMeta->id_shop ?: Configuration::get('PS_SHOP_DEFAULT')));
        $ctx->language = new Language((int) ($sourceCartMeta->id_lang ?: Configuration::get('PS_LANG_DEFAULT')));
        $ctx->currency = new Currency((int) ($sourceCartMeta->id_currency ?: Configuration::get('PS_CURRENCY_DEFAULT')));
        $ctx->customer = $customer;
        if (!$ctx->link instanceof Link) {
            $ctx->link = new Link();
        }

        if ((int) $sourceCartMeta->id_address_delivery > 0) {
            $addr = new Address((int) $sourceCartMeta->id_address_delivery);
            if (Validate::isLoadedObject($addr) && (int) $addr->id_country > 0) {
                $ctx->country = new Country((int) $addr->id_country);
            }
        }
        if (!$ctx->country instanceof Country || !Validate::isLoadedObject($ctx->country)) {
            $ctx->country = new Country((int) Configuration::get('PS_COUNTRY_DEFAULT'));
        }

        // Instantiate a fresh Cart after Context hydration so tax/carrier/total calculation uses the exact customer & delivery country
        $sourceCart = new Cart((int) $sourceCartId);
        $ctx->cart = $sourceCart;

        $createdOrderId = 0;
        $debited = false;
        $cardDebitAmount = 0.0;
        $totalToPay = 0.0;
        $isMixed = ($topupOrder instanceof Order && Validate::isLoadedObject($topupOrder) && (float) $topupPaidAmount > 0.0);
        $complementPaid = $isMixed ? round((float) $topupPaidAmount, 2) : 0.0;

        try {
            $totalToPay = round((float) $sourceCart->getOrderTotal(true, Cart::BOTH), 2);
            $cardBalance = round((float) $card['remaining_amount'], 2);
            if ($totalToPay <= 0 || ($cardBalance + $complementPaid + 0.001) < $totalToPay) {
                PrestaShopLogger::addLog(
                    'HDGiftCard completeSourceCartWithGiftCard skipped: cart #' . (int) $sourceCartId . ' total=' . $totalToPay . ' vs card #' . (int) $idCard . ' balance=' . $cardBalance . ' + complement=' . $complementPaid,
                    2,
                    null,
                    'Cart',
                    (int) $sourceCartId
                );
                return 0;
            }

            // Compute exact Gift Card debit (never inflate the gift card ledger with the bank complement!)
            $cardDebitAmount = round(max(0.0, $totalToPay - $complementPaid), 2);
            if ($cardDebitAmount > $cardBalance) {
                $cardDebitAmount = $cardBalance;
            }
            $actualComplementPart = round(max(0.0, $totalToPay - $cardDebitAmount), 2);

            // Debit card transactionally BEFORE validating order
            if ($cardDebitAmount > 0) {
                $debit = HdGiftCardService::debitCard(
                    (int) $card['id_card'],
                    $cardDebitAmount,
                    0,
                    'Paiement commande par carte cadeau ' . $card['code'] . ' (panier #' . $sourceCartId . ')'
                );
                if (empty($debit['ok'])) {
                    PrestaShopLogger::addLog(
                        'HDGiftCard completeSourceCartWithGiftCard debit failed for cart #' . (int) $sourceCartId . ': ' . (isset($debit['error']) ? $debit['error'] : 'unknown'),
                        3,
                        null,
                        'Cart',
                        (int) $sourceCartId
                    );
                    return 0;
                }
                $debited = true;
            }

            $paymentLabel = $isMixed
                ? substr('Carte cadeau (' . $card['code'] . ') + ' . (string) $topupOrder->payment, 0, 255)
                : ('Carte cadeau (' . $card['code'] . ')');

            $this->currentOrder = 0;
            $paidStateId = (int) Configuration::get('PS_OS_PAYMENT');
            $ok = $this->validateOrder(
                (int) $sourceCart->id,
                $paidStateId,
                $totalToPay,
                $paymentLabel,
                null,
                array('transaction_id' => $card['code']),
                (int) $sourceCart->id_currency,
                false,
                (string) $customer->secure_key
            );

            if ($ok && (int) $this->currentOrder > 0) {
                $createdOrderId = (int) $this->currentOrder;

                if ($debited) {
                    Db::getInstance()->execute(
                        'UPDATE `' . _DB_PREFIX_ . 'hdgiftcard_movement`
                         SET `id_order` = ' . $createdOrderId . ', `note` = "' . pSQL('Paiement commande #' . $createdOrderId . ' par carte cadeau ' . $card['code']) . '"
                         WHERE `id_card` = ' . (int) $card['id_card'] . ' AND `id_order` = 0 AND `type` = "debit"
                         ORDER BY `id_movement` DESC LIMIT 1'
                    );
                }

                // Split ps_order_payment on the final order into exact Gift Card part + Complement part!
                if ($isMixed && $actualComplementPart > 0) {
                    $this->splitMixedOrderPayments($createdOrderId, (string) $card['code'], $cardDebitAmount, $topupOrder, $actualComplementPart);
                }

                if ((int) $card['id_customer_owner'] === 0 && (int) $sourceCart->id_customer > 0) {
                    Db::getInstance()->update(
                        'hdgiftcard_card',
                        array('id_customer_owner' => (int) $sourceCart->id_customer),
                        '`id_card` = ' . (int) $card['id_card']
                    );
                }
            }
        } catch (Throwable $e) {
            PrestaShopLogger::addLog(
                'HDGiftCard completeSourceCartWithGiftCard exception for cart #' . (int) $sourceCartId . ': ' . $e->getMessage(),
                3,
                null,
                'Cart',
                (int) $sourceCartId
            );
            $createdOrderId = 0;
        } finally {
            // Restore original Context
            $ctx->cart = $prevCart;
            $ctx->customer = $prevCustomer;
            $ctx->currency = $prevCurrency;
            $ctx->language = $prevLanguage;
            $ctx->shop = $prevShop;
            $ctx->country = $prevCountry;
            $ctx->link = $prevLink;
        }

        // Rollback gift card debit if order validation failed
        if ($debited && $createdOrderId <= 0 && $cardDebitAmount > 0) {
            HdGiftCardService::creditCard(
                (int) $card['id_card'],
                $cardDebitAmount,
                HdGiftCardService::MOVE_REFUND,
                0,
                'Annulation technique débit panier #' . $sourceCartId
            );
        }

        return $createdOrderId;
    }

    /**
     * Split ps_order_payment on a mixed-payment product order into 2 clear lines:
     *  1) Gift Card (actual debited balance, e.g. 50.00 EUR)
     *  2) Complement payment method (exact bank/PayPal/wire amount, e.g. 25.00 EUR)
     * Both linked to the order invoice so reconciliation & accounting exports match 100%.
     *
     * @param int    $finalOrderId
     * @param string $cardCode
     * @param float  $cardAmount
     * @param Order  $topupOrder
     * @param float  $complementAmount
     */
    private function splitMixedOrderPayments($finalOrderId, $cardCode, $cardAmount, Order $topupOrder, $complementAmount)
    {
        $finalOrder = new Order((int) $finalOrderId);
        if (!Validate::isLoadedObject($finalOrder) || empty($finalOrder->reference)) {
            return;
        }

        $db = Db::getInstance();
        $firstPayment = $db->getRow(
            'SELECT `id_order_payment` FROM `' . _DB_PREFIX_ . 'order_payment`
             WHERE `order_reference` = "' . pSQL($finalOrder->reference) . '"
             ORDER BY `id_order_payment` ASC',
            false
        );

        // Fetch transaction_id from the technical complement order if available
        $topupTxId = '';
        if (!empty($topupOrder->reference)) {
            $topupTxId = (string) $db->getValue(
                'SELECT `transaction_id` FROM `' . _DB_PREFIX_ . 'order_payment`
                 WHERE `order_reference` = "' . pSQL($topupOrder->reference) . '"
                 ORDER BY `id_order_payment` DESC',
                false
            );
        }
        if ($topupTxId === '') {
            $topupTxId = 'CMD-' . (int) $topupOrder->id;
        }

        if (is_array($firstPayment) && !empty($firstPayment['id_order_payment'])) {
            $firstId = (int) $firstPayment['id_order_payment'];
            if ($cardAmount > 0) {
                $db->update(
                    'order_payment',
                    array(
                        'amount' => round((float) $cardAmount, 6),
                        'payment_method' => pSQL('Carte cadeau (' . $cardCode . ')'),
                        'transaction_id' => pSQL($cardCode),
                    ),
                    '`id_order_payment` = ' . $firstId
                );

                // Insert 2nd payment row for the complement
                $compPayment = new OrderPayment();
                $compPayment->order_reference = (string) $finalOrder->reference;
                $compPayment->id_currency = (int) $finalOrder->id_currency;
                $compPayment->conversion_rate = (float) ($finalOrder->conversion_rate ?: 1);
                $compPayment->amount = round((float) $complementAmount, 6);
                $compPayment->payment_method = substr((string) $topupOrder->payment . ' (complément cmd #' . (int) $topupOrder->id . ')', 0, 255);
                $compPayment->transaction_id = substr($topupTxId, 0, 254);
                $compPayment->date_add = date('Y-m-d H:i:s');
                if ($compPayment->add()) {
                    $invoiceId = (int) $db->getValue(
                        'SELECT `id_order_invoice` FROM `' . _DB_PREFIX_ . 'order_invoice`
                         WHERE `id_order` = ' . (int) $finalOrder->id . ' ORDER BY `id_order_invoice` ASC',
                        false
                    );
                    if ($invoiceId > 0) {
                        $db->insert('order_invoice_payment', array(
                            'id_order_invoice' => $invoiceId,
                            'id_order_payment' => (int) $compPayment->id,
                            'id_order' => (int) $finalOrder->id,
                        ));
                    }
                }
            }
        }
    }

    public function hookDisplayHeader()
    {
        $cfg = HdGiftCardService::getConfig();
        $phpSelf = isset($this->context->controller->php_self) ? (string) $this->context->controller->php_self : '';
        $moduleName = (string) Tools::getValue('module');

        // If visitor lands on the virtual Gift Card product page, smoothly redirect to the interactive configurator!
        if (
            $phpSelf === 'product'
            && (int) Tools::getValue('id_product') === $cfg['product_buy_id']
        ) {
            Tools::redirect($this->context->link->getModuleLink($this->name, 'buy', array(), true));
        }

        // Load CSS/JS strictly on pages where HDGiftCard renders UI (never on regular product or category pages!)
        $needsAssets = ($moduleName === $this->name)
            || ($phpSelf === 'index' && $cfg['show_on_home'])
            || in_array($phpSelf, array('cart', 'order', 'order-confirmation', 'cms', 'my-account'), true);

        if ($needsAssets) {
            $this->context->controller->registerStylesheet(
                'module-hdgiftcard-front',
                'modules/' . $this->name . '/views/css/front.css',
                array('media' => 'all', 'priority' => 150)
            );
            $this->context->controller->registerJavascript(
                'module-hdgiftcard-front',
                'modules/' . $this->name . '/views/js/front.js',
                array('position' => 'bottom', 'priority' => 150)
            );
        }
    }

    public function hookDisplayHome()
    {
        $cfg = HdGiftCardService::getConfig();
        if (!$cfg['show_on_home']) {
            return '';
        }

        $this->context->smarty->assign(array(
            'hdgc_cfg' => $cfg,
            'hdgc_buy_url' => $this->context->link->getModuleLink($this->name, 'buy', array(), true),
            'hdgc_balance_url' => $this->context->link->getModuleLink($this->name, 'balance', array(), true),
        ));

        return $this->fetch('module:hdgiftcard/views/templates/hook/home_banner.tpl');
    }

    public function hookDisplayCustomerAccount()
    {
        $this->context->smarty->assign(array(
            'hdgc_balance_url' => $this->context->link->getModuleLink($this->name, 'balance', array(), true),
        ));

        return $this->fetch('module:hdgiftcard/views/templates/hook/customer_account.tpl');
    }

    public function hookDisplayShoppingCartFooter()
    {
        if (!$this->context->customer || !$this->context->customer->isLogged()) {
            return '';
        }

        $pendingTopups = HdGiftCardService::getCustomerPendingTopups((int) $this->context->customer->id);
        if (empty($pendingTopups)) {
            return '';
        }

        // Only show if the current active cart is NOT already the saved source cart
        $currentCartId = ($this->context->cart instanceof Cart) ? (int) $this->context->cart->id : 0;
        $filtered = array();
        foreach ($pendingTopups as $pt) {
            if ((int) $pt['source_cart_id'] === $currentCartId) {
                continue;
            }
            $pt['restore_url'] = $this->context->link->getModuleLink(
                $this->name,
                'pay',
                array('action' => 'restore_cart', 'id_pending' => (int) $pt['id_pending']),
                true
            );
            $pt['resume_url'] = $this->context->link->getModuleLink(
                $this->name,
                'pay',
                array('action' => 'resume', 'id_pending' => (int) $pt['id_pending']),
                true
            );
            $filtered[] = $pt;
        }

        if (empty($filtered)) {
            return '';
        }

        $this->context->smarty->assign(array('hdgc_pending_topups' => $filtered));
        return $this->fetch('module:hdgiftcard/views/templates/hook/cart_restore_banner.tpl');
    }

    /**
     * Show a clear breakdown above the checkout summary when the customer is paying the remaining
     * balance of their original cart (Original Cart Total − Gift Card Balance = Remaining to Pay).
     */
    public function hookDisplayCheckoutSummaryTop()
    {
        if (!$this->context->cart instanceof Cart || (int) $this->context->cart->id <= 0) {
            return '';
        }

        $pending = HdGiftCardService::getPendingByCartId((int) $this->context->cart->id, 'topup', true);
        if ($pending === null || (int) $pending['source_cart_id'] <= 0) {
            return '';
        }

        $sourceCart = new Cart((int) $pending['source_cart_id']);
        if (!Validate::isLoadedObject($sourceCart) || $sourceCart->orderExists()) {
            return '';
        }

        $prods = $sourceCart->getProducts();
        $sourceTotal = round((float) $sourceCart->getOrderTotal(true, Cart::BOTH), 2);
        $topupAmount = round((float) $pending['amount'], 2);
        $cardCovered = max(0.0, round($sourceTotal - $topupAmount, 2));
        $card = HdGiftCardService::getCardById((int) $pending['id_card']);
        $cfg = HdGiftCardService::getConfig();

        $this->context->smarty->assign(array(
            'hdgc_source_items_count' => count($prods),
            'hdgc_source_total' => $sourceTotal,
            'hdgc_card_code' => $card ? (string) $card['code'] : ('#' . (int) $pending['id_card']),
            'hdgc_card_covered' => $cardCovered,
            'hdgc_topup_amount' => $topupAmount,
            'hdgc_accent' => $cfg['accent_color'],
            'hdgc_secondary' => $cfg['secondary_color'],
            'hdgc_restore_url' => $this->context->link->getModuleLink(
                $this->name,
                'pay',
                array('action' => 'restore_cart', 'id_pending' => (int) $pending['id_pending']),
                true
            ),
        ));

        return $this->fetch('module:hdgiftcard/views/templates/hook/checkout_topup_summary.tpl');
    }

    /**
     * Replace [hdgiftcard] shortcode in any CMS page with the interactive configurator (zero coding required!).
     */
    public function hookActionOutputHTMLBefore($params)
    {
        if (empty($params['html']) || strpos((string) $params['html'], '[hdgiftcard]') === false) {
            return;
        }

        $widgetHtml = $this->renderConfiguratorWidget();
        $params['html'] = str_replace('[hdgiftcard]', $widgetHtml, (string) $params['html']);
    }

    /**
     * Render the interactive Gift Card configurator (used by /module/hdgiftcard/buy AND [hdgiftcard] shortcode).
     *
     * @return string
     */
    public function renderConfiguratorWidget()
    {
        $cfg = HdGiftCardService::getConfig();
        $designs = HdGiftCardService::getDesigns(true);
        $shopName = (string) Configuration::get('PS_SHOP_NAME');

        $logoFile = (string) Configuration::get('PS_LOGO');
        $shopLogoUrl = ($logoFile !== '' && is_file(_PS_IMG_DIR_ . $logoFile))
            ? (Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . 'img/' . $logoFile)
            : '';

        $this->context->smarty->assign(array(
            'hdgc_cfg' => $cfg,
            'hdgc_designs' => $designs,
            'hdgc_shop_name' => $shopName,
            'hdgc_shop_logo' => $shopLogoUrl,
            'hdgc_add_url' => $this->context->link->getModuleLink($this->name, 'ajax', array('action' => 'add_to_cart'), true),
            'hdgc_balance_url' => $this->context->link->getModuleLink($this->name, 'balance', array(), true),
            'hdgc_today' => date('Y-m-d'),
        ));

        return $this->fetch('module:hdgiftcard/views/templates/front/configurator_widget.tpl');
    }

    public function hookDisplayAdminOrderMain($params)
    {
        return $this->renderAdminOrderBox($params);
    }

    public function hookDisplayAdminOrder($params)
    {
        return $this->renderAdminOrderBox($params);
    }

    private function renderAdminOrderBox($params)
    {
        if (self::$adminOrderRendered) {
            return '';
        }
        $orderId = (int) (isset($params['id_order']) ? $params['id_order'] : 0);
        if ($orderId <= 0) {
            return '';
        }

        $order = new Order($orderId);
        // Auto-reconcile if this order is already Paid in DB but still has an unprocessed pending purchase/topup (e.g. from v1.0.0)
        if (Validate::isLoadedObject($order) && ($order->hasBeenPaid() || (int) $order->valid === 1)) {
            $this->processPaidOrder($orderId, false);
        }

        $issued = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `id_order_source` = ' . $orderId,
            false
        );
        $movements = Db::getInstance()->executeS(
            'SELECT m.*, c.`code`, c.`remaining_amount`, c.`pdf_token`
             FROM `' . _DB_PREFIX_ . 'hdgiftcard_movement` m
             INNER JOIN `' . _DB_PREFIX_ . 'hdgiftcard_card` c ON c.`id_card` = m.`id_card`
             WHERE m.`id_order` = ' . $orderId . '
             ORDER BY m.`id_movement` ASC',
            true,
            false
        );

        $topupInfo = null;
        if (Validate::isLoadedObject($order)) {
            $tp = HdGiftCardService::getPendingByCartId((int) $order->id_cart, 'topup', false);
            if ($tp !== null) {
                $scId = (int) $tp['source_cart_id'];
                $finalOrderId = (int) Db::getInstance()->getValue(
                    'SELECT `id_order` FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_cart` = ' . $scId,
                    false
                );
                if ($finalOrderId > 0) {
                    $this->markTopupOrderTransferred((int) $order->id, $finalOrderId);
                }
                $linkedCard = HdGiftCardService::getCardById((int) $tp['id_card']);
                $scTotal = 0.0;
                $scItems = 0;
                if ($scId > 0) {
                    try {
                        $sc = new Cart($scId);
                        if (Validate::isLoadedObject($sc)) {
                            $scItems = count($sc->getProducts());
                            $scTotal = round((float) $sc->getOrderTotal(true, Cart::BOTH), 2);
                        }
                    } catch (Throwable $e) {
                        $scTotal = 0.0;
                    }
                }
                $topupInfo = array(
                    'card_code' => $linkedCard ? $linkedCard['code'] : ('#' . (int) $tp['id_card']),
                    'topup_amount' => (float) $tp['amount'],
                    'source_cart_id' => $scId,
                    'source_total' => $scTotal,
                    'source_items' => $scItems,
                    'final_order_id' => $finalOrderId,
                    'status' => (string) $tp['status'],
                );
            }
        }

        if (empty($issued) && empty($movements) && $topupInfo === null) {
            return '';
        }

        self::$adminOrderRendered = true;
        $pdfUrl = '';
        if (is_array($issued) && !empty($issued['code'])) {
            $pdfUrl = $this->context->link->getModuleLink(
                $this->name,
                'pdf',
                array('code' => $issued['code'], 'token' => $issued['pdf_token']),
                true
            );
        }

        $this->context->smarty->assign(array(
            'hdgc_issued' => is_array($issued) ? $issued : null,
            'hdgc_movements' => is_array($movements) ? $movements : array(),
            'hdgc_topup_info' => $topupInfo,
            'hdgc_pdf_url' => $pdfUrl,
        ));

        return $this->fetch('module:hdgiftcard/views/templates/hook/admin_order.tpl');
    }

    public function hookActionAdminControllerSetMedia()
    {
        $ctrl = (string) Tools::getValue('controller');
        $conf = (string) Tools::getValue('configure');
        if ($ctrl === 'AdminHdGiftCard' || $conf === $this->name) {
            $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
        }
    }

    /**
     * Scheduled email delivery CRON (sends gift cards whose send_date <= today and sent_at IS NULL).
     *
     * @return array
     */
    public function runScheduledEmailsCron()
    {
        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_card`
             WHERE `status` = "active"
               AND `sent_at` IS NULL
               AND `recipient_email` != ""
               AND (`send_date` IS NULL OR `send_date` <= CURDATE())
             ORDER BY `id_card` ASC
             LIMIT 50'
        );

        $sent = 0;
        $failed = 0;
        if (is_array($rows)) {
            foreach ($rows as $card) {
                if (HdGiftCardService::sendCardEmail($card)) {
                    $sent++;
                } else {
                    $failed++;
                }
            }
        }

        return array(
            'ok' => true,
            'sent' => $sent,
            'failed' => $failed,
            'timestamp' => date('Y-m-d H:i:s'),
        );
    }

    /* =========================================================================
     * BACK-OFFICE 5-TAB MANAGEMENT PANEL
     * ========================================================================= */

    public function getContent()
    {
        $baseUrl = $this->context->link->getAdminLink('AdminModules', true)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        return $this->renderAdminPanel($baseUrl);
    }

    public function renderAdminPanel($baseUrl)
    {
        $this->ensureVirtualProducts();

        // Direct Accounting CSV Export
        if ((int) Tools::getValue('hdgc_export_csv') === 1) {
            $this->streamAccountingCsv(
                trim((string) Tools::getValue('date_from', '')),
                trim((string) Tools::getValue('date_to', ''))
            );
            exit;
        }

        $messages = array();
        $errors = array();
        $activeTab = (string) (Tools::getValue('hdgc_tab') ?: 'cards');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Tools::getValue('hdgc_action')) {
            $this->handleAdminPost((string) Tools::getValue('hdgc_action'), $messages, $errors, $activeTab);
        }

        $cfg = HdGiftCardService::getConfig();
        $search = trim((string) Tools::getValue('hdgc_search', ''));
        $statusFilter = trim((string) Tools::getValue('hdgc_status', 'all'));
        $dateFrom = trim((string) Tools::getValue('date_from', ''));
        $dateTo = trim((string) Tools::getValue('date_to', ''));

        $cards = HdGiftCardService::getCards($search, $statusFilter, 100);
        foreach ($cards as &$c) {
            $c['expires_fr'] = HdGiftCardService::formatDateFr((string) $c['expires_at']);
            $c['pdf_url'] = $this->context->link->getModuleLink(
                $this->name,
                'pdf',
                array('code' => $c['code'], 'token' => $c['pdf_token']),
                true
            );
        }
        unset($c);

        $designs = HdGiftCardService::getDesigns(false);
        $movements = HdGiftCardService::getMovements($dateFrom ?: null, $dateTo ?: null, 200);
        $stats = HdGiftCardService::getAccountingStats();

        $buyUrl = $this->context->link->getModuleLink($this->name, 'buy', array(), true);
        $balanceUrl = $this->context->link->getModuleLink($this->name, 'balance', array(), true);
        $cronUrl = $this->context->link->getModuleLink($this->name, 'cron', array('token' => $cfg['cron_token']), true);

        $this->context->smarty->assign(array(
            'hdgc_base_url' => $baseUrl,
            'hdgc_active_tab' => $activeTab,
            'hdgc_messages' => $messages,
            'hdgc_errors' => $errors,
            'hdgc_cfg' => $cfg,
            'hdgc_cards' => $cards,
            'hdgc_designs' => $designs,
            'hdgc_movements' => $movements,
            'hdgc_stats' => $stats,
            'hdgc_search' => $search,
            'hdgc_status_filter' => $statusFilter,
            'hdgc_date_from' => $dateFrom,
            'hdgc_date_to' => $dateTo,
            'hdgc_buy_url' => $buyUrl,
            'hdgc_balance_url' => $balanceUrl,
            'hdgc_cron_url' => $cronUrl,
            'hdgc_logo_url' => $this->_path . 'logo.png',
            'hdgc_ps_version' => _PS_VERSION_,
        ));

        return $this->display(__FILE__, 'views/templates/admin/panel.tpl');
    }

    private function handleAdminPost($action, array &$messages, array &$errors, &$activeTab)
    {
        $db = Db::getInstance();

        if ($action === 'create_manual_card') {
            $activeTab = 'cards';
            $amount = round((float) str_replace(',', '.', (string) Tools::getValue('manual_amount')), 2);
            if ($amount <= 0) {
                $errors[] = 'Le montant doit être supérieur à 0 €.';
                return;
            }
            $card = HdGiftCardService::createCard(array(
                'amount' => $amount,
                'id_design' => max(1, (int) Tools::getValue('manual_design', 1)),
                'recipient_name' => trim((string) Tools::getValue('manual_recipient_name')),
                'recipient_email' => trim((string) Tools::getValue('manual_recipient_email')),
                'sender_name' => trim((string) Tools::getValue('manual_sender_name')),
                'message' => trim((string) Tools::getValue('manual_message')),
                'validity_months' => max(1, (int) Tools::getValue('manual_validity', 12)),
                'note' => trim((string) Tools::getValue('manual_note')) ?: 'Émission manuelle Back-Office',
            ));
            if (!$card) {
                $errors[] = 'Impossible de créer la carte cadeau.';
                return;
            }
            if ((int) Tools::getValue('manual_send_email') === 1 && !empty($card['recipient_email'])) {
                HdGiftCardService::sendCardEmail($card);
            }
            $messages[] = 'Carte cadeau créée : ' . $card['code'] . ' (' . number_format($amount, 2, ',', ' ') . ' €).';
            return;
        }

        if ($action === 'resend_card_email') {
            $activeTab = 'cards';
            $card = HdGiftCardService::getCardById((int) Tools::getValue('id_card'));
            if ($card && HdGiftCardService::sendCardEmail($card)) {
                $messages[] = 'E-mail de la carte ' . $card['code'] . ' envoyé.';
            } else {
                $errors[] = 'Impossible d’envoyer l’e-mail (vérifiez l’adresse destinataire et la config SMTP).';
            }
            return;
        }

        if ($action === 'cancel_card') {
            $activeTab = 'cards';
            $id = (int) Tools::getValue('id_card');
            $card = HdGiftCardService::getCardById($id);
            if ($card) {
                $db->update('hdgiftcard_card', array('status' => HdGiftCardService::STATUS_CANCELLED, 'date_upd' => date('Y-m-d H:i:s')), '`id_card` = ' . $id);
                HdGiftCardService::recordMovement($id, 0, HdGiftCardService::MOVE_ADJUST, -(float) $card['remaining_amount'], 0.0, 'Annulation manuelle en Back-Office');
                $messages[] = 'Carte ' . $card['code'] . ' annulée.';
            }
            return;
        }

        if ($action === 'upload_design') {
            $activeTab = 'designs';
            $name = trim((string) Tools::getValue('design_name'));
            if ($name === '' || empty($_FILES['design_file']['tmp_name'])) {
                $errors[] = 'Merci de renseigner un nom et de choisir une image (JPG, PNG ou WebP).';
                return;
            }
            $tmp = $_FILES['design_file']['tmp_name'];
            $origName = (string) $_FILES['design_file']['name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp'), true)) {
                $errors[] = 'Format non autorisé. Formats acceptés : JPG, PNG, WebP.';
                return;
            }
            $imgInfo = @getimagesize($tmp);
            if ($imgInfo === false) {
                $errors[] = 'Le fichier envoyé n’est pas une image valide.';
                return;
            }

            $customDir = _PS_MODULE_DIR_ . 'hdgiftcard/views/img/custom/';
            if (!is_dir($customDir)) {
                @mkdir($customDir, 0755, true);
            }
            $fileName = 'custom-' . time() . '-' . substr(md5($origName . microtime(true)), 0, 6) . '.' . $ext;
            if (!move_uploaded_file($tmp, $customDir . $fileName)) {
                $errors[] = 'Impossible d’enregistrer l’image sur le serveur.';
                return;
            }

            $db->insert('hdgiftcard_design', array(
                'code' => pSQL('custom_' . time()),
                'name' => pSQL($name),
                'filename' => pSQL($fileName),
                'is_custom' => 1,
                'accent_color' => pSQL(preg_match('/^#[0-9a-fA-F]{6}$/', (string) Tools::getValue('design_accent')) ? (string) Tools::getValue('design_accent') : '#2F4A42'),
                'text_color' => ((string) Tools::getValue('design_text_color') === '#242926') ? '#242926' : '#FFFFFF',
                'active' => 1,
                'position' => 20,
            ));
            $messages[] = 'Visuel personnalisé « ' . $name . ' » ajouté.';
            return;
        }

        if ($action === 'toggle_design') {
            $activeTab = 'designs';
            $db->execute('UPDATE `' . _DB_PREFIX_ . 'hdgiftcard_design` SET `active` = IF(`active`=1,0,1) WHERE `id_design` = ' . (int) Tools::getValue('id_design'));
            $messages[] = 'Statut du visuel mis à jour.';
            return;
        }

        if ($action === 'delete_design') {
            $activeTab = 'designs';
            $id = (int) Tools::getValue('id_design');
            $d = HdGiftCardService::getDesign($id);
            if ($d && !empty($d['is_custom'])) {
                $path = HdGiftCardService::getDesignLocalPath($d);
                if (is_file($path)) {
                    @unlink($path);
                }
                $db->delete('hdgiftcard_design', '`id_design` = ' . $id);
                $messages[] = 'Visuel personnalisé supprimé.';
            }
            return;
        }

        if ($action === 'save_settings') {
            $activeTab = 'settings';
            $prefix = preg_replace('/[^A-Z0-9_-]/', '', strtoupper(trim((string) Tools::getValue('code_prefix', 'GIFT-'))));
            if ($prefix === '') {
                $prefix = 'GIFT-';
            }
            $showCatalog = (int) Tools::getValue('show_in_catalog') === 1 ? '1' : '0';

            Configuration::updateValue('HDGIFTCARD_CODE_PREFIX', $prefix);
            Configuration::updateValue('HDGIFTCARD_VALIDITY_MONTHS', (string) max(1, min(60, (int) Tools::getValue('validity_months', 12))));
            Configuration::updateValue('HDGIFTCARD_MIN_AMOUNT', (string) max(1, (float) str_replace(',', '.', (string) Tools::getValue('min_amount', '10'))));
            Configuration::updateValue('HDGIFTCARD_MAX_AMOUNT', (string) max(10, (float) str_replace(',', '.', (string) Tools::getValue('max_amount', '500'))));
            Configuration::updateValue('HDGIFTCARD_ALLOW_CUSTOM_AMOUNT', (int) Tools::getValue('allow_custom_amount') === 1 ? '1' : '0');
            Configuration::updateValue('HDGIFTCARD_PRESET_AMOUNTS', trim((string) Tools::getValue('preset_amounts', '25,50,75,100,150')));
            Configuration::updateValue('HDGIFTCARD_SHOW_ON_HOME', (int) Tools::getValue('show_on_home') === 1 ? '1' : '0');
            Configuration::updateValue('HDGIFTCARD_SHOW_IN_CATALOG', $showCatalog);
            Configuration::updateValue('HDGIFTCARD_AUTO_REFUND_CANCEL', (int) Tools::getValue('auto_refund_cancel') === 1 ? '1' : '0');
            Configuration::updateValue('HDGIFTCARD_ENABLE_MIXED_TOPUP', (int) Tools::getValue('enable_mixed_topup') === 1 ? '1' : '0');
            Configuration::updateValue('HDGIFTCARD_ACCENT_COLOR', preg_match('/^#[0-9a-fA-F]{6}$/', (string) Tools::getValue('accent_color')) ? (string) Tools::getValue('accent_color') : '#2F4A42');
            Configuration::updateValue('HDGIFTCARD_SECONDARY_COLOR', preg_match('/^#[0-9a-fA-F]{6}$/', (string) Tools::getValue('secondary_color')) ? (string) Tools::getValue('secondary_color') : '#B9653F');

            // Sync virtual product catalog visibility
            $buyId = (int) Configuration::get('HDGIFTCARD_PRODUCT_BUY_ID');
            if ($buyId > 0) {
                $p = new Product($buyId);
                if (Validate::isLoadedObject($p)) {
                    $p->visibility = ($showCatalog === '1') ? 'both' : 'none';
                    $p->update();
                }
            }

            $messages[] = 'Paramètres enregistrés avec succès.';
        }
    }

    private function streamAccountingCsv($dateFrom, $dateTo)
    {
        $rows = HdGiftCardService::getMovements($dateFrom ?: null, $dateTo ?: null, 5000);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="hdgiftcard-journal-comptable-' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
        $out = fopen('php://output', 'w');
        fputcsv($out, array('Date', 'ID Mouvement', 'Code Carte', 'Type', 'Montant (EUR)', 'Solde Apres (EUR)', 'Commande PS', 'Destinataire', 'Libelle'), ';');
        foreach ($rows as $r) {
            fputcsv($out, array(
                $r['date_add'],
                $r['id_movement'],
                $r['code'],
                $r['type'],
                number_format((float) $r['amount'], 2, ',', ''),
                number_format((float) $r['balance_after'], 2, ',', ''),
                $r['id_order'],
                $r['recipient_email'],
                $r['note'],
            ), ';');
        }
        fclose($out);
    }
}
