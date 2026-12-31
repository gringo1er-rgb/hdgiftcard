<?php
/**
 * HDGiftCard — Upgrade to 1.1.3:
 *  - Customer-friendly wording: present mixed-payment remainder as "Complément de paiement de votre panier"
 *  - Register displayCheckoutSummaryTop to display a clear breakdown (original cart - gift card = remaining to pay)
 *  - Rename default virtual top-up product on existing installations
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_1_3($module)
{
    $module->registerHook('displayCheckoutSummaryTop');
    if (method_exists($module, 'syncTopupProductWording')) {
        $module->syncTopupProductWording();
    }
    return true;
}
