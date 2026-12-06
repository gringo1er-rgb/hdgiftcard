<?php
/**
 * HDGiftCard — Dedicated Gift Card Configurator page (/module/hdgiftcard/buy).
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class HdgiftcardBuyModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();

        /** @var HDGiftCard $module */
        $module = $this->module;

        $this->context->smarty->assign(array(
            'hdgc_widget_html' => $module->renderConfiguratorWidget(),
        ));

        $this->setTemplate('module:hdgiftcard/views/templates/front/buy.tpl');
    }
}
