<?php
/**
 * HDGiftCard — Printable PDF Gift Card download endpoint (/module/hdgiftcard/pdf?code=...&token=...).
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'hdgiftcard/classes/HdGiftCardService.php';

class HdgiftcardPdfModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        $code = trim((string) Tools::getValue('code'));
        $token = trim((string) Tools::getValue('token'));

        $card = HdGiftCardService::getCardByCode($code);
        if (!$card || $token === '' || !hash_equals((string) $card['pdf_token'], $token)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Accès refusé ou carte cadeau introuvable.';
            exit;
        }

        $pdfBytes = HdGiftCardService::generateCardPdfBinary($card);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="carte-cadeau-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $card['code']) . '.pdf"');
        header('Content-Length: ' . strlen($pdfBytes));
        echo $pdfBytes;
        exit;
    }
}
