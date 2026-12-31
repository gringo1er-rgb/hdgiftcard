<?php
/**
 * HDGiftCard — Upgrade to 1.2.0:
 *  - Zero-double-counting accounting architecture for mixed payments:
 *    * Creates dedicated non-logable OrderState "Complément panier — Transféré (hors CA)" (logable=0, paid=0, valid=0)
 *    * Splits ps_order_payment on the final product order (Gift Card part + Complement part = 100% of cart total)
 *    * Transitions already-transferred historical complement orders to the non-revenue status so accounting exports never double-count them.
 *
 * @author    Hervé D
 * @copyright Hervé D
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_0($module)
{
    if (method_exists($module, 'ensureTransferredOrderState')) {
        $module->ensureTransferredOrderState();
    }
    if (method_exists($module, 'reconcileTransferredTopupOrders')) {
        $module->reconcileTransferredTopupOrders();
    }
    return true;
}
