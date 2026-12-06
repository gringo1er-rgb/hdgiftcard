<?php
/**
 * HDGiftCard — Front AJAX controller (add gift card to cart + live balance check at checkout).
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'hdgiftcard/classes/HdGiftCardService.php';

class HdgiftcardAjaxModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $ajax = true;

    public function initContent()
    {
        parent::initContent();
        header('Content-Type: application/json; charset=utf-8');

        $action = (string) Tools::getValue('action');

        try {
            if ($action === 'add_to_cart') {
                $this->handleAddToCart();
            } elseif ($action === 'check') {
                $this->handleCheckBalance();
            } else {
                $this->sendJson(array('ok' => false, 'error' => 'Action inconnue.'), 400);
            }
        } catch (Exception $e) {
            $this->sendJson(array('ok' => false, 'error' => $e->getMessage()), 500);
        }
    }

    private function handleAddToCart()
    {
        $payload = $this->readPayload();
        $cfg = HdGiftCardService::getConfig();

        $amount = round((float) str_replace(',', '.', (string) (isset($payload['amount']) ? $payload['amount'] : 0)), 2);
        if ($amount < $cfg['min_amount'] || $amount > $cfg['max_amount']) {
            $this->sendJson(array(
                'ok' => false,
                'error' => sprintf('Le montant doit être compris entre %s € et %s €.', number_format($cfg['min_amount'], 0, ',', ' '), number_format($cfg['max_amount'], 0, ',', ' ')),
            ), 422);
            return;
        }

        $designId = max(1, (int) (isset($payload['id_design']) ? $payload['id_design'] : 1));
        $recipientName = trim((string) (isset($payload['recipient_name']) ? $payload['recipient_name'] : ''));
        $recipientEmail = trim((string) (isset($payload['recipient_email']) ? $payload['recipient_email'] : ''));
        $senderName = trim((string) (isset($payload['sender_name']) ? $payload['sender_name'] : ''));
        $message = trim((string) (isset($payload['message']) ? $payload['message'] : ''));
        $sendDate = trim((string) (isset($payload['send_date']) ? $payload['send_date'] : ''));

        if ($recipientEmail !== '' && !Validate::isEmail($recipientEmail)) {
            $this->sendJson(array('ok' => false, 'error' => 'L’adresse e-mail du bénéficiaire est invalide.'), 422);
            return;
        }
        if ($sendDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sendDate)) {
            $sendDate = date('Y-m-d');
        }

        /** @var HDGiftCard $module */
        $module = $this->module;
        $module->ensureVirtualProducts();
        $productId = (int) Configuration::get('HDGIFTCARD_PRODUCT_BUY_ID');
        if ($productId <= 0) {
            $this->sendJson(array('ok' => false, 'error' => 'Produit virtuel carte cadeau introuvable.'), 500);
            return;
        }

        $cart = $this->ensureCart();

        HdGiftCardService::savePending(array(
            'id_cart' => (int) $cart->id,
            'id_shop' => (int) $this->context->shop->id,
            'kind' => 'purchase',
            'id_design' => $designId,
            'amount' => $amount,
            'recipient_name' => $recipientName,
            'recipient_email' => $recipientEmail,
            'sender_name' => $senderName,
            'message' => $message,
            'send_date' => $sendDate ?: date('Y-m-d'),
        ));

        if (HdGiftCardService::usesLegacySpecificPrice()) {
            HdGiftCardService::syncCartSpecificPrice((int) $cart->id, $productId, $amount);
        }

        // Put strictly 1 gift card virtual product in cart (keep separate from physical items so VAT 0% & no shipping stay clean)
        foreach ($cart->getProducts() as $existing) {
            $cart->deleteProduct((int) $existing['id_product'], (int) $existing['id_product_attribute']);
        }

        $added = $cart->updateQty(1, $productId, 0, false, 'up', 0, null, true, true);
        if (!$added) {
            $this->sendJson(array('ok' => false, 'error' => "Impossible d'ajouter la carte cadeau au panier."), 500);
            return;
        }
        $cart->update();

        $this->sendJson(array(
            'ok' => true,
            'checkout_url' => $this->context->link->getPageLink('order', true),
            'amount' => $amount,
        ));
    }

    private function handleCheckBalance()
    {
        $payload = $this->readPayload();
        $code = trim((string) (isset($payload['code']) ? $payload['code'] : ''));

        $check = HdGiftCardService::validateCardForPayment($code);
        if (empty($check['ok'])) {
            $this->sendJson($check, 200);
            return;
        }

        $cart = $this->context->cart;
        $cartTotal = ($cart instanceof Cart && (int) $cart->id > 0)
            ? round((float) $cart->getOrderTotal(true, Cart::BOTH), 2)
            : 0.0;
        $balance = round((float) $check['balance'], 2);
        $missing = max(0.0, round($cartTotal - $balance, 2));
        $remainingAfter = max(0.0, round($balance - $cartTotal, 2));

        $this->sendJson(array(
            'ok' => true,
            'code' => $check['card']['code'],
            'balance' => $balance,
            'balance_formatted' => number_format($balance, 2, ',', ' ') . ' €',
            'cart_total' => $cartTotal,
            'cart_total_formatted' => number_format($cartTotal, 2, ',', ' ') . ' €',
            'covers_full' => ($balance + 0.001 >= $cartTotal),
            'missing' => $missing,
            'missing_formatted' => number_format($missing, 2, ',', ' ') . ' €',
            'remaining_after' => $remainingAfter,
            'remaining_after_formatted' => number_format($remainingAfter, 2, ',', ' ') . ' €',
            'expires_fr' => HdGiftCardService::formatDateFr((string) $check['card']['expires_at']),
        ));
    }

    private function ensureCart()
    {
        $cart = $this->context->cart;
        if (!$cart instanceof Cart || (int) $cart->id <= 0 || $cart->orderExists()) {
            $cart = new Cart();
            $cart->id_lang = (int) $this->context->language->id;
            $cart->id_currency = (int) $this->context->currency->id;
            $cart->id_shop = (int) $this->context->shop->id;
            $cart->id_shop_group = (int) $this->context->shop->id_shop_group;
            if (isset($this->context->customer) && (int) $this->context->customer->id > 0) {
                $cart->id_customer = (int) $this->context->customer->id;
                $cart->secure_key = (string) $this->context->customer->secure_key;
            }
            $cart->add();
            $this->context->cart = $cart;
            $this->context->cookie->id_cart = (int) $cart->id;
            $this->context->cookie->write();
        }
        return $cart;
    }

    private function readPayload()
    {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_REQUEST;
    }

    private function sendJson(array $data, $status = 200)
    {
        http_response_code((int) $status);
        echo json_encode($data);
        exit;
    }
}
