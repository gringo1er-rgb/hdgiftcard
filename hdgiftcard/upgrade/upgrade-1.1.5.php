<?php
/**
 * HDGiftCard — Upgrade to 1.1.5:
 *  - Register clean multilingual SEO URLs in ps_meta (module-hdgiftcard-buy -> /carte-cadeau, module-hdgiftcard-balance -> /solde-carte-cadeau)
 *    so merchants can link /carte-cadeau directly in any MegaMenu and customize URLs in Shop Parameters -> Traffic & SEO.
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_1_5($module)
{
    if (method_exists($module, 'installSeoRoutes')) {
        $module->installSeoRoutes();
    }
    return true;
}
