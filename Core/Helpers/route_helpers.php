<?php

/**
 * Global Route Helper Functions
 * Bu dosya composer.json'da autoload files listesine eklenmelidir
 */

if (!function_exists('admin_prefix')) {
    /**
     * Admin prefix'i al
     */
    function admin_prefix()
    {
        return \Core\Helpers\RouteHelper::getAdminPrefix();
    }
}

if (!function_exists('admin_route')) {
    /**
     * Admin route URL'i oluştur
     */
    function admin_route($path = '')
    {
        return \Core\Helpers\RouteHelper::adminRoute($path);
    }
}

if (!function_exists('module_admin_route')) {
    /**
     * Modül admin route URL'i oluştur
     */
    function module_admin_route($moduleName, $path = '')
    {
        return \Core\Helpers\RouteHelper::moduleAdminRoute($moduleName, $path);
    }
}

if (!function_exists('module_route')) {
    /**
     * Public modül route URL'i oluştur
     */
    function module_route($moduleName, $path = '')
    {
        return \Core\Helpers\RouteHelper::moduleRoute($moduleName, $path);
    }
}
