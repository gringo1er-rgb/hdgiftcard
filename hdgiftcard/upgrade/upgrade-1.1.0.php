<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade HDGiftCard to 1.1.0:
 *  - Register displayShoppingCartFooter hook to surface saved original carts during async bankwire/check top-up
 *
 * @param HDGiftCard $module
 * @return bool
 */
function upgrade_module_1_1_0($module)
{
    return (bool) $module->registerHook('displayShoppingCartFooter');
}
