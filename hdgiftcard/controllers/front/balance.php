<?php
/**
 * HDGiftCard — Customer Balance Checker & My Account Gift Cards page (/module/hdgiftcard/balance).
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'hdgiftcard/classes/HdGiftCardService.php';

class HdgiftcardBalanceModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();

        $checkedCard = null;
        $checkError = '';
        $codeInput = trim((string) Tools::getValue('code'));

        if ($codeInput !== '') {
            $card = HdGiftCardService::getCardByCode($codeInput);
            if ($card) {
                $card['expires_fr'] = HdGiftCardService::formatDateFr((string) $card['expires_at']);
                $card['pdf_url'] = $this->context->link->getModuleLink(
                    'hdgiftcard',
                    'pdf',
                    array('code' => $card['code'], 'token' => $card['pdf_token']),
                    true
                );
                $checkedCard = $card;
            } else {
                $checkError = 'Aucune carte cadeau trouvée pour ce code.';
            }
        }

        $myCards = array();
        $pendingTopups = array();
        if ($this->context->customer && $this->context->customer->isLogged()) {
            $myCards = HdGiftCardService::getCustomerCards(
                (int) $this->context->customer->id,
                (string) $this->context->customer->email
            );
            foreach ($myCards as &$mc) {
                $mc['expires_fr'] = HdGiftCardService::formatDateFr((string) $mc['expires_at']);
                $mc['pdf_url'] = $this->context->link->getModuleLink(
                    'hdgiftcard',
                    'pdf',
                    array('code' => $mc['code'], 'token' => $mc['pdf_token']),
                    true
                );
            }
            unset($mc);

            $pendingTopups = HdGiftCardService::getCustomerPendingTopups((int) $this->context->customer->id);
            foreach ($pendingTopups as &$pt) {
                $pt['restore_url'] = $this->context->link->getModuleLink(
                    'hdgiftcard',
                    'pay',
                    array('action' => 'restore_cart', 'id_pending' => (int) $pt['id_pending']),
                    true
                );
                $pt['resume_url'] = $this->context->link->getModuleLink(
                    'hdgiftcard',
                    'pay',
                    array('action' => 'resume', 'id_pending' => (int) $pt['id_pending']),
                    true
                );
            }
            unset($pt);
        }

        $this->context->smarty->assign(array(
            'hdgc_cfg' => HdGiftCardService::getConfig(),
            'hdgc_code_input' => $codeInput,
            'hdgc_checked_card' => $checkedCard,
            'hdgc_check_error' => $checkError,
            'hdgc_my_cards' => $myCards,
            'hdgc_pending_topups' => $pendingTopups,
            'hdgc_buy_url' => $this->context->link->getModuleLink('hdgiftcard', 'buy', array(), true),
            'hdgc_balance_url' => $this->context->link->getModuleLink('hdgiftcard', 'balance', array(), true),
        ));

        $this->setTemplate('module:hdgiftcard/views/templates/front/balance.tpl');
    }
}
