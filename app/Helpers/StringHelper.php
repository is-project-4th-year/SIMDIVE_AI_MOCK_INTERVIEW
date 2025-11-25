<?php

namespace App\Helpers;

/**
 * String helper with mb_split polyfill for PHP versions that don't have it
 */
class StringHelper
{
    /**
     * Polyfill for mb_split if it doesn't exist
     */
    public static function mbSplit($pattern, $string, $limit = -1)
    {
        if (function_exists('mb_split')) {
            return mb_split($pattern, $string, $limit);
        }
        
        // Fallback to preg_split
        return preg_split($pattern, $string, $limit);
    }
    
    /**
     * Safe string split that works across PHP versions
     */
    public static function split($pattern, $string, $limit = -1)
    {
        return self::mbSplit($pattern, $string, $limit);
    }
}
