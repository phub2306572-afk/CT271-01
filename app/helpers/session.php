<?php

if (!function_exists('session_get_once')) {
    function session_get_once($key, $default = null)
    {
        if (!isset($_SESSION[$key])) {
            return $default;
        }

        $value = $_SESSION[$key];
        unset($_SESSION[$key]);

        return $value;
    }
}

if (!function_exists('getCartCount')) {
    function getCartCount()
    {
        if (!isset($_SESSION['cart'])) {
            return 0;
        }
        return count($_SESSION['cart']);
    }
}

if (!function_exists('getCartTotal')) {
    function getCartTotal()
    {
        if (!isset($_SESSION['cart'])) {
            return 0;
        }
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['product_price'] * $item['quantity'];
        }
        return $total;
    }
}