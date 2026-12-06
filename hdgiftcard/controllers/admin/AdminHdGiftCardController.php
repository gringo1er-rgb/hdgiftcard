<?php
/**
 * HDGiftCard — Back-Office Sidebar Tab Controller (Orders -> Cartes cadeaux).
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminHdGiftCardController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->meta_title = 'HDGiftCard — Gestion des Cartes Cadeaux';
    }

    public function initContent()
    {
        parent::initContent();

        /** @var HDGiftCard $module */
        $module = $this->module;
        $baseUrl = $this->context->link->getAdminLink('AdminHdGiftCard', true);
        $this->content = $module->renderAdminPanel($baseUrl);

        $this->context->smarty->assign(array(
            'content' => $this->content,
        ));
    }
}
