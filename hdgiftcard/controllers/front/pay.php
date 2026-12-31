<?php
/**
 * HDGiftCard — Payment execution controller:
 *  - Full payment (balance >= cart total): validates order at 100% TTC (full VAT & free shipping preserved!)
 *  - Universal mixed-payment top-up (balance < cart total): creates 0% VAT top-up cart for exact missing amount
 *    payable via ANY installed gateway (Paybox, CAWL, Monetico, PayPal, Stripe, bankwire...) and auto-completes
 *    the original product order on confirmation.
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'hdgiftcard/classes/HdGiftCardService.php';

class HdgiftcardPayModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function postProcess()
    {
        /** @var HDGiftCard $module */
        $module = $this->module;
        if (!$module->active) {
            Tools::redirect($this->context->link->getPageLink('order', true));
            return;
        }

        // 1-click restore of the saved original product cart (e.g. if customer chose bankwire/check or wants to change payment method)
        if (Tools::getValue('action') === 'restore_cart') {
            $idPending = (int) Tools::getValue('id_pending');
            $row = HdGiftCardService::getPendingById($idPending);
            if ($row && $row['kind'] === 'topup' && (int) $row['source_cart_id'] > 0) {
                $sourceCart = new Cart((int) $row['source_cart_id']);
                $loggedId = ($this->context->customer && $this->context->customer->isLogged())
                    ? (int) $this->context->customer->id
                    : 0;

                if (
                    Validate::isLoadedObject($sourceCart)
                    && !$sourceCart->orderExists()
                    && ($loggedId === 0 || (int) $sourceCart->id_customer === $loggedId)
                ) {
                    $this->context->cart = $sourceCart;
                    $this->context->cookie->id_cart = (int) $sourceCart->id;
                    $this->context->cookie->write();
                    $this->success[] = 'Votre panier initial a bien été restauré ! Vous pouvez le modifier ou choisir un autre mode de règlement.';
                    $this->redirectWithNotifications($this->context->link->getPageLink('cart', true, null, array('action' => 'show')));
                    return;
                }
            }
            $this->errors[] = 'Ce panier initial a déjà été converti en commande ou n’est plus disponible.';
            $this->redirectWithNotifications($this->context->link->getPageLink('history', true));
            return;
        }

        // Manual resume endpoint if an async bank IPN or Back-Office bankwire validation completed
        if (Tools::getValue('action') === 'resume') {
            $idPending = (int) Tools::getValue('id_pending');
            $row = HdGiftCardService::getPendingById($idPending);
            if (is_array($row) && !empty($row) && $row['kind'] === 'topup') {
                $topupOrderId = (int) Db::getInstance()->getValue(
                    'SELECT `id_order` FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_cart` = ' . (int) $row['id_cart'],
                    false
                );
                if ($topupOrderId > 0) {
                    $module->processPaidOrder($topupOrderId);
                }
                $finalOrderId = (int) Db::getInstance()->getValue(
                    'SELECT `id_order` FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_cart` = ' . (int) $row['source_cart_id'],
                    false
                );
                if ($finalOrderId > 0) {
                    $finalOrder = new Order($finalOrderId);
                    $customer = new Customer((int) $finalOrder->id_customer);
                    Tools::redirect($this->context->link->getPageLink(
                        'order-confirmation',
                        true,
                        null,
                        array(
                            'id_cart' => (int) $finalOrder->id_cart,
                            'id_module' => (int) $module->id,
                            'id_order' => $finalOrderId,
                            'key' => (string) $customer->secure_key,
                        )
                    ));
                    return;
                }
                $this->errors[] = 'Le paiement du complément de votre panier n’est pas encore validé par la boutique / la banque. Dès sa validation, votre commande complète sera confirmée automatiquement.';
                $this->redirectWithNotifications($this->context->link->getModuleLink('hdgiftcard', 'balance', array(), true));
                return;
            }
            Tools::redirect($this->context->link->getPageLink('history', true));
            return;
        }

        $cart = $this->context->cart;
        if (!$cart instanceof Cart || (int) $cart->id <= 0 || (int) $cart->id_customer <= 0 || $cart->orderExists()) {
            Tools::redirect($this->context->link->getPageLink('order', true));
            return;
        }

        $code = trim((string) Tools::getValue('hdgc_code'));
        $check = HdGiftCardService::validateCardForPayment($code);
        if (empty($check['ok'])) {
            $this->errors[] = $check['error'];
            $this->redirectWithNotifications($this->context->link->getPageLink('order', true, null, array('step' => 3)));
            return;
        }

        $card = $check['card'];
        $balance = round((float) $check['balance'], 2);
        $cartTotal = round((float) $cart->getOrderTotal(true, Cart::BOTH), 2);

        if ($cartTotal <= 0) {
            Tools::redirect($this->context->link->getPageLink('order', true));
            return;
        }

        // CASE A: Gift card covers 100% of the cart total -> validate order natively!
        if ($balance + 0.001 >= $cartTotal) {
            $orderId = $module->completeSourceCartWithGiftCard((int) $cart->id, (int) $card['id_card']);
            if ($orderId <= 0) {
                $this->errors[] = 'Impossible de finaliser le paiement par carte cadeau. Veuillez réessayer.';
                $this->redirectWithNotifications($this->context->link->getPageLink('order', true));
                return;
            }

            $customer = new Customer((int) $cart->id_customer);
            Tools::redirect($this->context->link->getPageLink(
                'order-confirmation',
                true,
                null,
                array(
                    'id_cart' => (int) $cart->id,
                    'id_module' => (int) $module->id,
                    'id_order' => $orderId,
                    'key' => (string) $customer->secure_key,
                )
            ));
            return;
        }

        // CASE B: Mixed payment (balance < cart total) -> Universal 0% VAT top-up compatible with Paybox, CAWL, PayPal, Monetico, Stripe...
        $cfg = HdGiftCardService::getConfig();
        if (!$cfg['enable_mixed_topup']) {
            $this->errors[] = sprintf(
                'Solde insuffisant (%s € disponibles pour un panier de %s €).',
                number_format($balance, 2, ',', ' '),
                number_format($cartTotal, 2, ',', ' ')
            );
            $this->redirectWithNotifications($this->context->link->getPageLink('order', true));
            return;
        }

        $missingAmount = round($cartTotal - $balance, 2);
        $module->ensureVirtualProducts();
        $topupProductId = (int) Configuration::get('HDGIFTCARD_PRODUCT_TOPUP_ID');
        if ($topupProductId <= 0) {
            $this->errors[] = 'Le module de paiement complémentaire est temporairement indisponible.';
            $this->redirectWithNotifications($this->context->link->getPageLink('order', true));
            return;
        }

        // Keep original source cart untouched (with its products, carrier, delivery address & free shipping!)
        $sourceCartId = (int) $cart->id;

        // Create clean virtual top-up cart for the exact missing amount (0% VAT, 0 shipping)
        $topupCart = new Cart();
        $topupCart->id_shop = (int) $cart->id_shop;
        $topupCart->id_shop_group = (int) $cart->id_shop_group;
        $topupCart->id_lang = (int) $cart->id_lang;
        $topupCart->id_currency = (int) $cart->id_currency;
        $topupCart->id_customer = (int) $cart->id_customer;
        $topupCart->id_address_invoice = (int) $cart->id_address_invoice;
        $topupCart->id_address_delivery = (int) $cart->id_address_delivery;
        $topupCart->secure_key = (string) $cart->secure_key;
        $topupCart->add();

        HdGiftCardService::savePending(array(
            'id_cart' => (int) $topupCart->id,
            'id_shop' => (int) $cart->id_shop,
            'kind' => 'topup',
            'id_card' => (int) $card['id_card'],
            'source_cart_id' => $sourceCartId,
            'id_design' => (int) $card['id_design'],
            'amount' => $missingAmount,
            'recipient_name' => (string) $card['recipient_name'],
            'recipient_email' => (string) $card['recipient_email'],
            'sender_name' => (string) $card['sender_name'],
        ));

        if (HdGiftCardService::usesLegacySpecificPrice()) {
            HdGiftCardService::syncCartSpecificPrice((int) $topupCart->id, $topupProductId, $missingAmount);
        }

        $topupCart->updateQty(1, $topupProductId, 0, false, 'up', 0, null, true, true);
        $topupCart->update();

        // Point customer's active checkout session to the top-up cart so they pay the exact missing amount via Paybox/CAWL/PayPal/etc.
        $this->context->cart = $topupCart;
        $this->context->cookie->id_cart = (int) $topupCart->id;
        $this->context->cookie->write();

        $this->success[] = sprintf(
            'Votre carte cadeau couvre %s € sur votre panier de %s €. Il vous reste %s € à régler pour compléter votre panier (sans frais de port supplémentaires) : votre commande complète sera validée automatiquement dès confirmation du paiement.',
            number_format($balance, 2, ',', ' '),
            number_format($cartTotal, 2, ',', ' '),
            number_format($missingAmount, 2, ',', ' ')
        );
        $this->redirectWithNotifications($this->context->link->getPageLink('order', true));
    }
}
