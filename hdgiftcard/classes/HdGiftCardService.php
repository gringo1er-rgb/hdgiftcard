<?php
/**
 * HDGiftCard — Core service for VAT-compliant Gift Card payment, ledger, PDF & universal mixed-payment top-up.
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class HdGiftCardService
{
    const STATUS_ACTIVE = 'active';
    const STATUS_USED = 'used';
    const STATUS_EXPIRED = 'expired';
    const STATUS_CANCELLED = 'cancelled';

    const MOVE_ISSUE = 'issue';
    const MOVE_TOPUP = 'topup';
    const MOVE_DEBIT = 'debit';
    const MOVE_REFUND = 'refund';
    const MOVE_ADJUST = 'adjust';

    /**
     * @return array
     */
    public static function getConfig()
    {
        $presetsRaw = (string) (Configuration::get('HDGIFTCARD_PRESET_AMOUNTS') ?: '25,50,75,100,150');
        $presets = array();
        foreach (explode(',', $presetsRaw) as $p) {
            $v = round((float) str_replace(',', '.', trim($p)), 2);
            if ($v > 0) {
                $presets[] = $v;
            }
        }
        if (empty($presets)) {
            $presets = array(25.0, 50.0, 100.0);
        }

        return array(
            'product_buy_id' => (int) Configuration::get('HDGIFTCARD_PRODUCT_BUY_ID'),
            'product_topup_id' => (int) Configuration::get('HDGIFTCARD_PRODUCT_TOPUP_ID'),
            'code_prefix' => (string) (Configuration::get('HDGIFTCARD_CODE_PREFIX') ?: 'GIFT-'),
            'validity_months' => max(1, (int) (Configuration::get('HDGIFTCARD_VALIDITY_MONTHS') ?: 12)),
            'min_amount' => max(1.0, (float) (Configuration::get('HDGIFTCARD_MIN_AMOUNT') ?: 10.0)),
            'max_amount' => max(10.0, (float) (Configuration::get('HDGIFTCARD_MAX_AMOUNT') ?: 500.0)),
            'allow_custom_amount' => (int) Configuration::get('HDGIFTCARD_ALLOW_CUSTOM_AMOUNT') === 1,
            'preset_amounts_raw' => $presetsRaw,
            'preset_amounts' => $presets,
            'show_on_home' => (int) Configuration::get('HDGIFTCARD_SHOW_ON_HOME') === 1,
            'show_in_catalog' => (int) Configuration::get('HDGIFTCARD_SHOW_IN_CATALOG') === 1,
            'auto_refund_cancel' => (int) Configuration::get('HDGIFTCARD_AUTO_REFUND_CANCEL') === 1,
            'enable_mixed_topup' => (int) Configuration::get('HDGIFTCARD_ENABLE_MIXED_TOPUP') === 1,
            'accent_color' => (string) (Configuration::get('HDGIFTCARD_ACCENT_COLOR') ?: '#2F4A42'),
            'secondary_color' => (string) (Configuration::get('HDGIFTCARD_SECONDARY_COLOR') ?: '#B9653F'),
            'cron_token' => (string) Configuration::get('HDGIFTCARD_CRON_TOKEN'),
        );
    }

    /**
     * PrestaShop >= 8.1 uses hookActionProductPriceCalculation; 1.7.7 - 8.0.x uses cart-scoped SpecificPrice.
     *
     * @return bool
     */
    public static function usesLegacySpecificPrice()
    {
        return version_compare(_PS_VERSION_, '8.1.0', '<');
    }

    /**
     * @param int   $cartId
     * @param int   $productId
     * @param float $amount
     */
    public static function syncCartSpecificPrice($cartId, $productId, $amount)
    {
        if ((int) $cartId <= 0 || (int) $productId <= 0) {
            return;
        }
        self::clearCartSpecificPrice((int) $cartId, (int) $productId);

        $sp = new SpecificPrice();
        $sp->id_product = (int) $productId;
        $sp->id_product_attribute = 0;
        $sp->id_shop = (int) Context::getContext()->shop->id;
        $sp->id_shop_group = 0;
        $sp->id_currency = 0;
        $sp->id_country = 0;
        $sp->id_group = 0;
        $sp->id_customer = 0;
        $sp->id_cart = (int) $cartId;
        $sp->price = round((float) $amount, 6);
        $sp->from_quantity = 1;
        $sp->reduction = 0;
        $sp->reduction_tax = 1;
        $sp->reduction_type = 'amount';
        $sp->from = '0000-00-00 00:00:00';
        $sp->to = '0000-00-00 00:00:00';
        $sp->add();
    }

    /**
     * @param int $cartId
     * @param int $productId
     */
    public static function clearCartSpecificPrice($cartId, $productId = 0)
    {
        if ((int) $cartId <= 0) {
            return;
        }
        $where = '`id_cart` = ' . (int) $cartId;
        if ((int) $productId > 0) {
            $where .= ' AND `id_product` = ' . (int) $productId;
        }
        Db::getInstance()->delete('specific_price', $where);
    }

    /* =========================================================================
     * DESIGNS
     * ========================================================================= */

    /**
     * @param bool $activeOnly
     * @return array
     */
    public static function getDesigns($activeOnly = true)
    {
        $where = $activeOnly ? 'WHERE `active` = 1' : '';
        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_design` ' . $where . ' ORDER BY `position` ASC, `id_design` ASC'
        );
        if (!is_array($rows)) {
            return array();
        }
        foreach ($rows as &$r) {
            $r['image_url'] = self::getDesignUrl($r);
        }
        unset($r);

        return $rows;
    }

    /**
     * @param int $idDesign
     * @return array|null
     */
    public static function getDesign($idDesign)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_design` WHERE `id_design` = ' . (int) $idDesign
        );
        if (!is_array($row) || empty($row)) {
            return null;
        }
        $row['image_url'] = self::getDesignUrl($row);
        return $row;
    }

    /**
     * @param array $design
     * @return string
     */
    public static function getDesignUrl(array $design)
    {
        $folder = !empty($design['is_custom']) ? 'custom/' : 'designs/';
        $base = Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . 'modules/hdgiftcard/views/img/' . $folder;
        return $base . rawurlencode((string) $design['filename']);
    }

    /**
     * @param array $design
     * @return string
     */
    public static function getDesignLocalPath(array $design)
    {
        $folder = !empty($design['is_custom']) ? 'custom/' : 'designs/';
        return _PS_MODULE_DIR_ . 'hdgiftcard/views/img/' . $folder . basename((string) $design['filename']);
    }

    /* =========================================================================
     * PENDING CONFIGURATIONS (PURCHASE & MIXED-PAYMENT TOPUP)
     * ========================================================================= */

    /**
     * @param array $data
     * @return int
     */
    public static function savePending(array $data)
    {
        $db = Db::getInstance();
        $cartId = (int) $data['id_cart'];
        $kind = (string) $data['kind'];

        // Replace any existing pending row of same kind for this cart
        $db->delete('hdgiftcard_pending', '`id_cart` = ' . $cartId . ' AND `kind` = "' . pSQL($kind) . '" AND `status` = "pending"');

        $now = date('Y-m-d H:i:s');
        $db->insert('hdgiftcard_pending', array(
            'id_cart' => $cartId,
            'id_shop' => (int) (isset($data['id_shop']) ? $data['id_shop'] : Context::getContext()->shop->id),
            'kind' => pSQL($kind),
            'id_card' => (int) (isset($data['id_card']) ? $data['id_card'] : 0),
            'source_cart_id' => (int) (isset($data['source_cart_id']) ? $data['source_cart_id'] : 0),
            'id_design' => (int) (isset($data['id_design']) ? $data['id_design'] : 1),
            'amount' => round((float) $data['amount'], 2),
            'recipient_name' => pSQL(isset($data['recipient_name']) ? (string) $data['recipient_name'] : ''),
            'recipient_email' => pSQL(isset($data['recipient_email']) ? (string) $data['recipient_email'] : ''),
            'sender_name' => pSQL(isset($data['sender_name']) ? (string) $data['sender_name'] : ''),
            'message' => pSQL(isset($data['message']) ? (string) $data['message'] : ''),
            'send_date' => !empty($data['send_date']) ? pSQL((string) $data['send_date']) : null,
            'status' => 'pending',
            'date_add' => pSQL($now),
            'date_upd' => pSQL($now),
        ), true);

        return (int) $db->Insert_ID();
    }

    /**
     * @param int         $cartId
     * @param string|null $kind
     * @param bool        $pendingOnly
     * @return array|null
     */
    public static function getPendingByCartId($cartId, $kind = null, $pendingOnly = false)
    {
        if ((int) $cartId <= 0) {
            return null;
        }
        $where = '`id_cart` = ' . (int) $cartId;
        if ($kind !== null) {
            $where .= ' AND `kind` = "' . pSQL($kind) . '"';
        }
        if ($pendingOnly) {
            $where .= ' AND `status` = "pending"';
        }
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_pending` WHERE ' . $where . ' ORDER BY `id_pending` DESC',
            false
        );
        return (is_array($row) && !empty($row)) ? $row : null;
    }

    /**
     * @param int $idPending
     */
    public static function markPendingProcessed($idPending)
    {
        Db::getInstance()->update(
            'hdgiftcard_pending',
            array('status' => 'processed', 'date_upd' => date('Y-m-d H:i:s')),
            '`id_pending` = ' . (int) $idPending
        );
    }

    /**
     * @param int $idPending
     * @return array|null
     */
    public static function getPendingById($idPending)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_pending` WHERE `id_pending` = ' . (int) $idPending,
            false
        );
        return (is_array($row) && !empty($row)) ? $row : null;
    }

    /**
     * Return saved source carts awaiting top-up confirmation for a logged-in customer.
     *
     * @param int $idCustomer
     * @return array
     */
    public static function getCustomerPendingTopups($idCustomer)
    {
        if ((int) $idCustomer <= 0) {
            return array();
        }
        $rows = Db::getInstance()->executeS(
            'SELECT p.*, c.`code`, c.`remaining_amount`,
                    o_topup.`id_order` AS `topup_order_id`,
                    o_topup.`payment` AS `topup_payment`,
                    o_final.`id_order` AS `final_order_id`
             FROM `' . _DB_PREFIX_ . 'hdgiftcard_pending` p
             INNER JOIN `' . _DB_PREFIX_ . 'cart` sc ON sc.`id_cart` = p.`source_cart_id`
             LEFT JOIN `' . _DB_PREFIX_ . 'hdgiftcard_card` c ON c.`id_card` = p.`id_card`
             LEFT JOIN `' . _DB_PREFIX_ . 'orders` o_topup ON o_topup.`id_cart` = p.`id_cart`
             LEFT JOIN `' . _DB_PREFIX_ . 'orders` o_final ON o_final.`id_cart` = p.`source_cart_id`
             WHERE p.`kind` = "topup"
               AND sc.`id_customer` = ' . (int) $idCustomer . '
               AND o_final.`id_order` IS NULL
             ORDER BY p.`id_pending` DESC
             LIMIT 10'
        );
        if (!is_array($rows)) {
            return array();
        }
        $out = array();
        foreach ($rows as $r) {
            $sc = new Cart((int) $r['source_cart_id']);
            if (!Validate::isLoadedObject($sc) || $sc->orderExists()) {
                continue;
            }
            $prods = $sc->getProducts();
            if (empty($prods)) {
                continue;
            }
            $r['source_items_count'] = count($prods);
            $r['source_total'] = round((float) $sc->getOrderTotal(true, Cart::BOTH), 2);
            $r['topup_paid'] = false;
            if ((int) $r['topup_order_id'] > 0) {
                $to = new Order((int) $r['topup_order_id']);
                $r['topup_paid'] = Validate::isLoadedObject($to) && $to->hasBeenPaid();
            }
            $out[] = $r;
        }
        return $out;
    }

    /* =========================================================================
     * CARDS & LEDGER (TRANSACTIONAL & VAT-COMPLIANT)
     * ========================================================================= */

    /**
     * @param string $prefix
     * @return string
     */
    public static function generateUniqueCode($prefix = 'GIFT-')
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $len = strlen($alphabet);
        for ($try = 0; $try < 20; $try++) {
            $part1 = '';
            $part2 = '';
            for ($i = 0; $i < 4; $i++) {
                $part1 .= $alphabet[random_int(0, $len - 1)];
                $part2 .= $alphabet[random_int(0, $len - 1)];
            }
            $code = strtoupper(trim($prefix)) . $part1 . '-' . $part2;
            $exists = Db::getInstance()->getValue(
                'SELECT `id_card` FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `code` = "' . pSQL($code) . '"'
            );
            if (!$exists) {
                return $code;
            }
        }
        return strtoupper(trim($prefix)) . strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
    }

    /**
     * Issue a new gift card and log the opening `issue` ledger movement.
     *
     * @param array $data
     * @return array|null
     */
    public static function createCard(array $data)
    {
        $cfg = self::getConfig();
        $amount = round(max(0.01, (float) $data['amount']), 2);
        $code = !empty($data['code']) ? strtoupper(trim((string) $data['code'])) : self::generateUniqueCode($cfg['code_prefix']);
        $pdfToken = bin2hex(random_bytes(16));
        $now = date('Y-m-d H:i:s');
        $validityMonths = isset($data['validity_months']) ? max(1, (int) $data['validity_months']) : $cfg['validity_months'];
        $expiresAt = !empty($data['expires_at'])
            ? (string) $data['expires_at']
            : date('Y-m-d 23:59:59', strtotime('+' . $validityMonths . ' months'));

        $db = Db::getInstance();
        $ok = $db->insert('hdgiftcard_card', array(
            'code' => pSQL($code),
            'id_shop' => (int) (isset($data['id_shop']) ? $data['id_shop'] : Context::getContext()->shop->id),
            'id_currency' => (int) (isset($data['id_currency']) ? $data['id_currency'] : Configuration::get('PS_CURRENCY_DEFAULT')),
            'id_order_source' => (int) (isset($data['id_order_source']) ? $data['id_order_source'] : 0),
            'id_customer_buyer' => (int) (isset($data['id_customer_buyer']) ? $data['id_customer_buyer'] : 0),
            'id_customer_owner' => (int) (isset($data['id_customer_owner']) ? $data['id_customer_owner'] : 0),
            'id_design' => (int) (isset($data['id_design']) ? $data['id_design'] : 1),
            'initial_amount' => $amount,
            'remaining_amount' => $amount,
            'recipient_name' => pSQL(isset($data['recipient_name']) ? (string) $data['recipient_name'] : ''),
            'recipient_email' => pSQL(isset($data['recipient_email']) ? (string) $data['recipient_email'] : ''),
            'sender_name' => pSQL(isset($data['sender_name']) ? (string) $data['sender_name'] : ''),
            'message' => pSQL(isset($data['message']) ? (string) $data['message'] : ''),
            'send_date' => !empty($data['send_date']) ? pSQL((string) $data['send_date']) : date('Y-m-d'),
            'sent_at' => null,
            'expires_at' => pSQL($expiresAt),
            'status' => pSQL(self::STATUS_ACTIVE),
            'pdf_token' => pSQL($pdfToken),
            'date_add' => pSQL($now),
            'date_upd' => pSQL($now),
        ), true);

        if (!$ok) {
            return null;
        }

        $cardId = (int) $db->Insert_ID();
        self::recordMovement(
            $cardId,
            (int) (isset($data['id_order_source']) ? $data['id_order_source'] : 0),
            self::MOVE_ISSUE,
            $amount,
            $amount,
            isset($data['note']) ? (string) $data['note'] : 'Émission carte cadeau (TVA 0 % — Bon à usages multiples)'
        );

        return self::getCardById($cardId);
    }

    /**
     * @param int $idCard
     * @return array|null
     */
    public static function getCardById($idCard)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `id_card` = ' . (int) $idCard,
            false
        );
        return (is_array($row) && !empty($row)) ? self::refreshCardExpiration($row) : null;
    }

    /**
     * @param string $code
     * @return array|null
     */
    public static function getCardByCode($code)
    {
        $clean = strtoupper(trim((string) $code));
        if ($clean === '') {
            return null;
        }
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `code` = "' . pSQL($clean) . '"',
            false
        );
        return (is_array($row) && !empty($row)) ? self::refreshCardExpiration($row) : null;
    }

    /**
     * @param array $card
     * @return array
     */
    private static function refreshCardExpiration(array $card)
    {
        if (
            $card['status'] === self::STATUS_ACTIVE
            && !empty($card['expires_at'])
            && strtotime((string) $card['expires_at']) < time()
        ) {
            Db::getInstance()->update(
                'hdgiftcard_card',
                array('status' => self::STATUS_EXPIRED, 'date_upd' => date('Y-m-d H:i:s')),
                '`id_card` = ' . (int) $card['id_card']
            );
            $card['status'] = self::STATUS_EXPIRED;
        }
        return $card;
    }

    /**
     * Validate a gift card for payment use.
     *
     * @param string $code
     * @return array
     */
    public static function validateCardForPayment($code)
    {
        $card = self::getCardByCode($code);
        if (!$card) {
            return array('ok' => false, 'error' => 'Code carte cadeau introuvable.');
        }
        if ($card['status'] === self::STATUS_CANCELLED) {
            return array('ok' => false, 'error' => 'Cette carte cadeau a été annulée.');
        }
        if ($card['status'] === self::STATUS_EXPIRED) {
            return array('ok' => false, 'error' => 'Cette carte cadeau a expiré le ' . self::formatDateFr((string) $card['expires_at']) . '.');
        }
        $balance = round((float) $card['remaining_amount'], 2);
        if ($balance <= 0) {
            return array('ok' => false, 'error' => 'Le solde de cette carte cadeau est épuisé (0,00 €).');
        }

        return array(
            'ok' => true,
            'card' => $card,
            'balance' => $balance,
        );
    }

    /**
     * Transactionally debit a gift card for an order payment (prevents double-spend race conditions).
     *
     * @param int    $idCard
     * @param float  $amount
     * @param int    $idOrder
     * @param string $note
     * @return array
     */
    public static function debitCard($idCard, $amount, $idOrder = 0, $note = '')
    {
        $amount = round((float) $amount, 2);
        if ($amount <= 0) {
            return array('ok' => false, 'error' => 'Montant à débiter invalide.');
        }

        $db = Db::getInstance();
        $db->execute('START TRANSACTION');
        try {
            // IMPORTANT: Use executeS(..., true, false) — never getRow() — because Db::getRow() appends "LIMIT 1" AFTER "FOR UPDATE", causing a MySQL/MariaDB syntax error!
            $rows = $db->executeS(
                'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `id_card` = ' . (int) $idCard . ' LIMIT 1 FOR UPDATE',
                true,
                false
            );
            $card = (is_array($rows) && isset($rows[0])) ? $rows[0] : null;
            if (!is_array($card) || empty($card) || $card['status'] !== self::STATUS_ACTIVE) {
                $db->execute('ROLLBACK');
                return array('ok' => false, 'error' => 'Carte cadeau inactive ou introuvable.');
            }
            $balance = round((float) $card['remaining_amount'], 2);
            if ($balance + 0.001 < $amount) {
                $db->execute('ROLLBACK');
                return array('ok' => false, 'error' => 'Solde carte cadeau insuffisant.');
            }

            $newBalance = max(0.0, round($balance - $amount, 2));
            $newStatus = ($newBalance <= 0.001) ? self::STATUS_USED : self::STATUS_ACTIVE;

            $updOk = $db->update('hdgiftcard_card', array(
                'remaining_amount' => $newBalance,
                'status' => pSQL($newStatus),
                'date_upd' => date('Y-m-d H:i:s'),
            ), '`id_card` = ' . (int) $idCard);

            if (!$updOk) {
                $err = (string) $db->getMsgError();
                $db->execute('ROLLBACK');
                PrestaShopLogger::addLog('HDGiftCard debitCard update failed (card #' . (int) $idCard . '): ' . $err, 3, null, 'Order', (int) $idOrder);
                return array('ok' => false, 'error' => 'Erreur SQL lors du débit de la carte cadeau.');
            }

            $movOk = self::recordMovement(
                (int) $idCard,
                (int) $idOrder,
                self::MOVE_DEBIT,
                -$amount,
                $newBalance,
                $note ?: ('Paiement commande #' . (int) $idOrder)
            );
            if (!$movOk) {
                $err = (string) $db->getMsgError();
                $db->execute('ROLLBACK');
                PrestaShopLogger::addLog('HDGiftCard debitCard movement insert failed (card #' . (int) $idCard . '): ' . $err, 3, null, 'Order', (int) $idOrder);
                return array('ok' => false, 'error' => 'Erreur SQL lors de l’enregistrement du mouvement.');
            }

            $db->execute('COMMIT');
            return array('ok' => true, 'new_balance' => $newBalance, 'status' => $newStatus);
        } catch (Throwable $e) {
            $db->execute('ROLLBACK');
            PrestaShopLogger::addLog('HDGiftCard debitCard exception (card #' . (int) $idCard . '): ' . $e->getMessage(), 3, null, 'Order', (int) $idOrder);
            return array('ok' => false, 'error' => $e->getMessage());
        }
    }

    /**
     * Transactionally credit a gift card (top-up, refund on cancelled order, or manual adjustment).
     *
     * @param int    $idCard
     * @param float  $amount
     * @param string $type
     * @param int    $idOrder
     * @param string $note
     * @return array
     */
    public static function creditCard($idCard, $amount, $type = self::MOVE_TOPUP, $idOrder = 0, $note = '')
    {
        $amount = round((float) $amount, 2);
        if ($amount <= 0) {
            return array('ok' => false, 'error' => 'Montant à créditer invalide.');
        }

        $db = Db::getInstance();
        $db->execute('START TRANSACTION');
        try {
            // IMPORTANT: Use executeS(..., true, false) — never getRow() — because Db::getRow() appends "LIMIT 1" AFTER "FOR UPDATE"!
            $rows = $db->executeS(
                'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `id_card` = ' . (int) $idCard . ' LIMIT 1 FOR UPDATE',
                true,
                false
            );
            $card = (is_array($rows) && isset($rows[0])) ? $rows[0] : null;
            if (!is_array($card) || empty($card) || $card['status'] === self::STATUS_CANCELLED) {
                $db->execute('ROLLBACK');
                return array('ok' => false, 'error' => 'Carte cadeau introuvable ou annulée.');
            }

            $newBalance = round((float) $card['remaining_amount'] + $amount, 2);
            $newStatus = self::STATUS_ACTIVE;

            $updOk = $db->update('hdgiftcard_card', array(
                'remaining_amount' => $newBalance,
                'status' => pSQL($newStatus),
                'date_upd' => date('Y-m-d H:i:s'),
            ), '`id_card` = ' . (int) $idCard);

            if (!$updOk) {
                $err = (string) $db->getMsgError();
                $db->execute('ROLLBACK');
                PrestaShopLogger::addLog('HDGiftCard creditCard update failed (card #' . (int) $idCard . '): ' . $err, 3, null, 'Order', (int) $idOrder);
                return array('ok' => false, 'error' => 'Erreur SQL lors du crédit de la carte cadeau.');
            }

            $movOk = self::recordMovement(
                (int) $idCard,
                (int) $idOrder,
                $type,
                $amount,
                $newBalance,
                $note ?: 'Crédit carte cadeau'
            );
            if (!$movOk) {
                $err = (string) $db->getMsgError();
                $db->execute('ROLLBACK');
                PrestaShopLogger::addLog('HDGiftCard creditCard movement insert failed (card #' . (int) $idCard . '): ' . $err, 3, null, 'Order', (int) $idOrder);
                return array('ok' => false, 'error' => 'Erreur SQL lors de l’enregistrement du mouvement.');
            }

            $db->execute('COMMIT');
            return array('ok' => true, 'new_balance' => $newBalance);
        } catch (Throwable $e) {
            $db->execute('ROLLBACK');
            PrestaShopLogger::addLog('HDGiftCard creditCard exception (card #' . (int) $idCard . '): ' . $e->getMessage(), 3, null, 'Order', (int) $idOrder);
            return array('ok' => false, 'error' => $e->getMessage());
        }
    }

    /**
     * @param int    $idCard
     * @param int    $idOrder
     * @param string $type
     * @param float  $amount
     * @param float  $balanceAfter
     * @param string $note
     * @return bool
     */
    public static function recordMovement($idCard, $idOrder, $type, $amount, $balanceAfter, $note)
    {
        return (bool) Db::getInstance()->insert('hdgiftcard_movement', array(
            'id_card' => (int) $idCard,
            'id_order' => (int) $idOrder,
            'type' => pSQL($type),
            'amount' => round((float) $amount, 2),
            'balance_after' => round((float) $balanceAfter, 2),
            'note' => pSQL($note),
            'date_add' => date('Y-m-d H:i:s'),
        ));
    }

    /**
     * @param string $search
     * @param string $status
     * @param int    $limit
     * @return array
     */
    public static function getCards($search = '', $status = 'all', $limit = 100)
    {
        $conds = array();
        if ($status !== '' && $status !== 'all') {
            $conds[] = 'c.`status` = "' . pSQL($status) . '"';
        }
        if ($search !== '') {
            $like = '"%' . pSQL($search) . '%"';
            $conds[] = '(c.`code` LIKE ' . $like . ' OR c.`recipient_name` LIKE ' . $like . ' OR c.`recipient_email` LIKE ' . $like . ' OR c.`sender_name` LIKE ' . $like . ')';
        }
        $where = count($conds) ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $rows = Db::getInstance()->executeS(
            'SELECT c.*, d.`name` AS `design_name`
             FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` c
             LEFT JOIN `' . _DB_PREFIX_ . 'hdgiftcard_design` d ON d.`id_design` = c.`id_design`
             ' . $where . '
             ORDER BY c.`id_card` DESC
             LIMIT ' . (int) $limit
        );
        return is_array($rows) ? $rows : array();
    }

    /**
     * Cards purchased by or sent to a customer (for My Account page).
     *
     * @param int    $idCustomer
     * @param string $email
     * @return array
     */
    public static function getCustomerCards($idCustomer, $email)
    {
        $emailNorm = strtolower(trim((string) $email));
        $rows = Db::getInstance()->executeS(
            'SELECT c.*, d.`name` AS `design_name`
             FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` c
             LEFT JOIN `' . _DB_PREFIX_ . 'hdgiftcard_design` d ON d.`id_design` = c.`id_design`
             WHERE c.`id_customer_buyer` = ' . (int) $idCustomer . '
                OR c.`id_customer_owner` = ' . (int) $idCustomer . '
                OR LOWER(c.`recipient_email`) = "' . pSQL($emailNorm) . '"
             ORDER BY c.`id_card` DESC'
        );
        return is_array($rows) ? $rows : array();
    }

    /**
     * @param string|null $dateFrom
     * @param string|null $dateTo
     * @param int         $limit
     * @return array
     */
    public static function getMovements($dateFrom = null, $dateTo = null, $limit = 200)
    {
        $conds = array();
        if (!empty($dateFrom)) {
            $conds[] = 'm.`date_add` >= "' . pSQL($dateFrom) . ' 00:00:00"';
        }
        if (!empty($dateTo)) {
            $conds[] = 'm.`date_add` <= "' . pSQL($dateTo) . ' 23:59:59"';
        }
        $where = count($conds) ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $rows = Db::getInstance()->executeS(
            'SELECT m.*, c.`code`, c.`recipient_email`
             FROM `' . _DB_PREFIX_ . 'hdgiftcard_movement` m
             LEFT JOIN `' . _DB_PREFIX_ . 'hdgiftcard_card` c ON c.`id_card` = m.`id_card`
             ' . $where . '
             ORDER BY m.`id_movement` DESC
             LIMIT ' . (int) $limit
        );
        return is_array($rows) ? $rows : array();
    }

    /**
     * Accounting KPIs for Back-Office (0% VAT liability tracking).
     *
     * @return array
     */
    public static function getAccountingStats()
    {
        $db = Db::getInstance();
        $issued = (float) $db->getValue(
            'SELECT COALESCE(SUM(`amount`), 0) FROM `' . _DB_PREFIX_ . 'hdgiftcard_movement` WHERE `type` IN ("issue", "topup")'
        );
        $debited = (float) $db->getValue(
            'SELECT COALESCE(ABS(SUM(`amount`)), 0) FROM `' . _DB_PREFIX_ . 'hdgiftcard_movement` WHERE `type` = "debit"'
        );
        $refunded = (float) $db->getValue(
            'SELECT COALESCE(SUM(`amount`), 0) FROM `' . _DB_PREFIX_ . 'hdgiftcard_movement` WHERE `type` = "refund"'
        );
        $outstanding = (float) $db->getValue(
            'SELECT COALESCE(SUM(`remaining_amount`), 0) FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `status` = "active"'
        );
        $activeCount = (int) $db->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'hdgiftcard_card` WHERE `status` = "active"'
        );

        return array(
            'total_issued' => round($issued, 2),
            'total_spent' => round(max(0.0, $debited - $refunded), 2),
            'outstanding_liability' => round($outstanding, 2),
            'active_cards' => $activeCount,
        );
    }

    /**
     * Find debit movement linked to an order (for automatic recredit on cancel/refund).
     *
     * @param int $idOrder
     * @return array|null
     */
    public static function findOrderDebitMovement($idOrder)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'hdgiftcard_movement`
             WHERE `id_order` = ' . (int) $idOrder . ' AND `type` = "debit"
             ORDER BY `id_movement` DESC',
            false
        );
        return (is_array($row) && !empty($row)) ? $row : null;
    }

    /**
     * Check if a refund movement already exists for this order.
     *
     * @param int $idOrder
     * @return bool
     */
    public static function hasOrderRefundMovement($idOrder)
    {
        return (bool) Db::getInstance()->getValue(
            'SELECT `id_movement` FROM `' . _DB_PREFIX_ . 'hdgiftcard_movement`
             WHERE `id_order` = ' . (int) $idOrder . ' AND `type` = "refund" LIMIT 1',
            false
        );
    }

    /* =========================================================================
     * EMAIL & PRINTABLE PDF GENERATION (NATIVE TCPDF — ZERO EXTERNAL DEPS)
     * ========================================================================= */

    /**
     * Send gift card email to recipient (or buyer if recipient email empty).
     *
     * @param array $card
     * @return bool
     */
    public static function sendCardEmail(array $card)
    {
        $toEmail = trim((string) $card['recipient_email']);
        if ($toEmail === '' && (int) $card['id_customer_buyer'] > 0) {
            $buyer = new Customer((int) $card['id_customer_buyer']);
            if (Validate::isLoadedObject($buyer)) {
                $toEmail = (string) $buyer->email;
            }
        }
        if ($toEmail === '' || !Validate::isEmail($toEmail)) {
            return false;
        }

        $context = Context::getContext();
        $idShop = (int) ($card['id_shop'] ?: $context->shop->id);
        $idLang = (int) ($context->language ? $context->language->id : Configuration::get('PS_LANG_DEFAULT'));
        $shopName = (string) Configuration::get('PS_SHOP_NAME', null, null, $idShop);
        $cfg = self::getConfig();

        $design = self::getDesign((int) $card['id_design']);
        $designUrl = $design ? $design['image_url'] : '';
        $pdfUrl = $context->link->getModuleLink(
            'hdgiftcard',
            'pdf',
            array('code' => $card['code'], 'token' => $card['pdf_token']),
            true,
            $idLang,
            $idShop
        );
        $shopUrl = $context->link->getPageLink('index', true, $idLang, null, false, $idShop);
        $amountFormatted = number_format((float) $card['initial_amount'], 2, ',', ' ') . ' €';
        $expiresFr = self::formatDateFr((string) $card['expires_at']);

        $templateVars = array(
            '{shop_name}' => htmlspecialchars($shopName, ENT_QUOTES, 'UTF-8'),
            '{shop_url}' => $shopUrl,
            '{accent_color}' => $cfg['accent_color'],
            '{secondary_color}' => $cfg['secondary_color'],
            '{design_url}' => $designUrl,
            '{recipient_name}' => htmlspecialchars((string) ($card['recipient_name'] ?: 'Bonjour'), ENT_QUOTES, 'UTF-8'),
            '{sender_name}' => htmlspecialchars((string) ($card['sender_name'] ?: $shopName), ENT_QUOTES, 'UTF-8'),
            '{gift_amount}' => $amountFormatted,
            '{gift_code}' => htmlspecialchars((string) $card['code'], ENT_QUOTES, 'UTF-8'),
            '{gift_message}' => nl2br(htmlspecialchars((string) $card['message'], ENT_QUOTES, 'UTF-8')),
            '{gift_message_txt}' => (string) $card['message'],
            '{expires_at}' => $expiresFr,
            '{pdf_url}' => $pdfUrl,
        );

        // Pick an installed mail folder language cleanly
        $mailLangId = $idLang;
        $iso = strtolower((string) Language::getIsoById($idLang));
        if (!is_file(_PS_MODULE_DIR_ . 'hdgiftcard/mails/' . $iso . '/gift_card.html')) {
            $frId = (int) Language::getIdByIso('fr');
            $enId = (int) Language::getIdByIso('en');
            $mailLangId = ($frId > 0) ? $frId : (($enId > 0) ? $enId : $idLang);
        }

        $subject = 'Votre carte cadeau de ' . $amountFormatted . ' — ' . $shopName;
        $sent = (bool) Mail::send(
            $mailLangId,
            'gift_card',
            $subject,
            $templateVars,
            $toEmail,
            (string) $card['recipient_name'],
            null,
            $shopName,
            null,
            null,
            _PS_MODULE_DIR_ . 'hdgiftcard/mails/',
            false,
            $idShop
        );

        if ($sent) {
            Db::getInstance()->update(
                'hdgiftcard_card',
                array('sent_at' => date('Y-m-d H:i:s'), 'date_upd' => date('Y-m-d H:i:s')),
                '`id_card` = ' . (int) $card['id_card']
            );
        }

        return $sent;
    }

    /**
     * Render printable A4 / folded gift card PDF binary using PrestaShop's native TCPDF.
     *
     * @param array $card
     * @return string
     */
    public static function generateCardPdfBinary(array $card)
    {
        $context = Context::getContext();
        $idShop = (int) ($card['id_shop'] ?: $context->shop->id);
        $shopName = (string) Configuration::get('PS_SHOP_NAME', null, null, $idShop);
        $shopUrl = $context->link->getPageLink('index', true, null, null, false, $idShop);
        $cfg = self::getConfig();
        $design = self::getDesign((int) $card['id_design']);

        $accent = $design && !empty($design['accent_color']) ? (string) $design['accent_color'] : $cfg['accent_color'];
        $textColor = $design && !empty($design['text_color']) ? (string) $design['text_color'] : '#FFFFFF';
        $isDark = (strtoupper($textColor) === '#FFFFFF');
        $bgHex = $isDark ? $accent : '#F9F5EE';
        $subText = $isDark ? '#E8DFD0' : '#4E5852';

        $amountFormatted = number_format((float) $card['initial_amount'], 2, ',', ' ') . ' €';
        $remainingFormatted = number_format((float) $card['remaining_amount'], 2, ',', ' ') . ' €';
        $expiresFr = self::formatDateFr((string) $card['expires_at']);
        $recipient = htmlspecialchars((string) ($card['recipient_name'] ?: 'Pour vous'), ENT_QUOTES, 'UTF-8');
        $sender = htmlspecialchars((string) ($card['sender_name'] ?: $shopName), ENT_QUOTES, 'UTF-8');
        $message = nl2br(htmlspecialchars((string) $card['message'], ENT_QUOTES, 'UTF-8'));
        $code = htmlspecialchars((string) $card['code'], ENT_QUOTES, 'UTF-8');
        $rawDesignName = (string) ($design ? $design['name'] : 'Carte cadeau');
        $upperDesignName = function_exists('mb_strtoupper') ? mb_strtoupper($rawDesignName, 'UTF-8') : strtoupper($rawDesignName);
        $designName = htmlspecialchars($upperDesignName, ENT_QUOTES, 'UTF-8');

        $logoHtml = '';
        $logoFile = (string) (Configuration::get('PS_LOGO_INVOICE', null, null, $idShop) ?: Configuration::get('PS_LOGO', null, null, $idShop));
        $logoPath = _PS_IMG_DIR_ . $logoFile;
        if ($logoFile !== '' && is_file($logoPath)) {
            $logoHtml = '<img src="' . $logoPath . '" height="36" /><br />';
        }

        $customImgHtml = '';
        if ($design && !empty($design['is_custom'])) {
            $localImg = self::getDesignLocalPath($design);
            if (is_file($localImg)) {
                $customImgHtml = '<div style="text-align:center;margin-bottom:10px;"><img src="' . $localImg . '" width="420" /></div>';
            }
        }

        $html = '
        <table cellpadding="22" cellspacing="0" border="0" width="100%" style="background-color:' . $bgHex . ';border:2px solid ' . $cfg['secondary_color'] . ';color:' . $textColor . ';font-family:helvetica,dejavusans,sans-serif;">
          <tr>
            <td width="65%" valign="top">
              ' . $logoHtml . '
              <div style="font-size:10pt;letter-spacing:2px;color:' . $cfg['secondary_color'] . ';">CARTE CADEAU · ' . $designName . '</div>
              <div style="font-size:20pt;font-weight:bold;margin-top:4px;color:' . $textColor . ';">' . htmlspecialchars($shopName, ENT_QUOTES, 'UTF-8') . '</div>
            </td>
            <td width="35%" align="right" valign="top">
              <div style="font-size:9pt;color:' . $subText . ';">VALEUR</div>
              <div style="font-size:26pt;font-weight:bold;color:' . $cfg['secondary_color'] . ';">' . $amountFormatted . '</div>
            </td>
          </tr>
          <tr>
            <td colspan="2" style="padding-top:10px;padding-bottom:10px;">
              ' . $customImgHtml . '
              <table cellpadding="12" cellspacing="0" border="0" width="100%" style="background-color:#FFFFFF;color:#242926;border:1px solid #E3DDD3;">
                <tr>
                  <td>
                    <div style="font-size:11pt;"><strong>Pour :</strong> ' . $recipient . ' &nbsp;&nbsp;|&nbsp;&nbsp; <strong>De la part de :</strong> ' . $sender . '</div>
                    ' . ($message !== '' ? '<div style="margin-top:8px;font-size:10.5pt;color:#444444;font-style:italic;">« ' . $message . ' »</div>' : '') . '
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td colspan="2" align="center" style="padding-top:8px;">
              <div style="font-size:9pt;letter-spacing:1.5px;color:' . $subText . ';">VOTRE CODE DE PAIEMENT PERSONNEL</div>
              <div style="font-size:20pt;font-weight:bold;font-family:courier,monospace;letter-spacing:3px;color:' . $textColor . ';margin-top:4px;">' . $code . '</div>
              <div style="font-size:9pt;color:' . $subText . ';margin-top:6px;">
                Valable jusqu\'au ' . $expiresFr . ' · Solde actuel : ' . $remainingFormatted . ' · Utilisable en une ou plusieurs fois sur ' . htmlspecialchars($shopUrl, ENT_QUOTES, 'UTF-8') . '
              </div>
            </td>
          </tr>
        </table>
        <br />
        <table cellpadding="12" cellspacing="0" border="0" width="100%" style="border:1px dashed #CCCCCC;font-family:helvetica,dejavusans,sans-serif;font-size:9.5pt;color:#444444;">
          <tr>
            <td>
              <strong>Comment utiliser votre carte cadeau ?</strong><br />
              1. Rendez-vous sur <strong>' . htmlspecialchars($shopUrl, ENT_QUOTES, 'UTF-8') . '</strong> et composez votre panier librement.<br />
              2. À l\'étape <strong>Paiement</strong>, sélectionnez <strong>Payer par Carte Cadeau</strong> et saisissez votre code <strong>' . $code . '</strong>.<br />
              3. Si votre panier dépasse le solde de la carte, vous pourrez régler simplement le complément de votre panier par Carte Bancaire, PayPal ou tout autre moyen de paiement proposé. Si votre panier est inférieur, le solde restant demeure disponible jusqu\'au ' . $expiresFr . '.
            </td>
          </tr>
        </table>';

        $pdf = new PDFGenerator(false, 'P');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->setFontForLang((string) Language::getIsoById((int) $context->language->id));
        $pdf->startPageGroup();
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');

        return (string) $pdf->Output('carte-cadeau-' . $card['code'] . '.pdf', 'S');
    }

    /**
     * Format date string (YYYY-MM-DD or YYYY-MM-DD HH:MM:SS) as DD/MM/YYYY.
     *
     * @param string $dateStr
     * @return string
     */
    public static function formatDateFr($dateStr)
    {
        $ts = strtotime((string) $dateStr);
        return $ts ? date('d/m/Y', $ts) : (string) $dateStr;
    }
}
