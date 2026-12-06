<?php
/**
 * HDGiftCard — Scheduled gift card email delivery CRON endpoint (/module/hdgiftcard/cron?token=...).
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class HdgiftcardCronModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $ajax = true;

    public function initContent()
    {
        parent::initContent();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $expected = (string) Configuration::get('HDGIFTCARD_CRON_TOKEN');
        $provided = trim((string) Tools::getValue('token', ''));

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            http_response_code(403);
            echo json_encode(array('ok' => false, 'error' => 'invalid_token'));
            exit;
        }

        /** @var HDGiftCard $module */
        $module = $this->module;
        echo json_encode($module->runScheduledEmailsCron());
        exit;
    }
}
