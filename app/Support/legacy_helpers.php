<?php

/*
 * Legacy global helper functions, ported VERBATIM from lib/routeros_api.class.php.
 * Kept in the global namespace and autoloaded via composer "files" so behaviour is
 * byte-identical to Mikhmon. Used for: decrypting imported router passwords
 * (mikhmon_decrypt) and voucher code generation (randN/UC/LC/ULC/NLC/NUC/NULC).
 *
 * Guarded with function_exists so it never collides if loaded twice.
 *
 * NOTE: named mikhmon_decrypt (NOT decrypt) because Laravel already defines a global
 * decrypt() helper that uses the app encrypter. This is the original Mikhmon XOR
 * cipher, used only to read legacy router/admin passwords during one-time import.
 *
 * Voucher code generators use random_int() (CSPRNG) — voucher codes are bearer
 * credentials, so they must not be predictable.
 */

if (!function_exists('mikhmon_decrypt')) {
    function mikhmon_decrypt($string, $key = 128)
    {
        $result = '';
        $string = base64_decode($string);
        for ($i = 0, $k = strlen($string); $i < $k; $i++) {
            $char = substr($string, $i, 1);
            $keychar = substr($key, ($i % strlen($key)) - 1, 1);
            $char = chr(ord($char) - ord($keychar));
            $result .= $char;
        }
        return $result;
    }
}

if (!function_exists('randN')) {
    function randN($length)
    {
        $chars = "23456789";
        $charArray = str_split($chars);
        $charCount = strlen($chars);
        $result = "";
        for ($i = 1; $i <= $length; $i++) {
            $randChar = random_int(0, $charCount - 1);
            $result .= $charArray[$randChar];
        }
        return $result;
    }
}

if (!function_exists('randUC')) {
    function randUC($length)
    {
        $chars = "ABCDEFGHJKLMNPRSTUVWXYZ";
        $charArray = str_split($chars);
        $charCount = strlen($chars);
        $result = "";
        for ($i = 1; $i <= $length; $i++) {
            $randChar = random_int(0, $charCount - 1);
            $result .= $charArray[$randChar];
        }
        return $result;
    }
}

if (!function_exists('randLC')) {
    function randLC($length)
    {
        $chars = "abcdefghijkmnprstuvwxyz";
        $charArray = str_split($chars);
        $charCount = strlen($chars);
        $result = "";
        for ($i = 1; $i <= $length; $i++) {
            $randChar = random_int(0, $charCount - 1);
            $result .= $charArray[$randChar];
        }
        return $result;
    }
}

if (!function_exists('randULC')) {
    function randULC($length)
    {
        $chars = "ABCDEFGHJKLMNPRSTUVWXYZabcdefghijkmnprstuvwxyz";
        $charArray = str_split($chars);
        $charCount = strlen($chars);
        $result = "";
        for ($i = 1; $i <= $length; $i++) {
            $randChar = random_int(0, $charCount - 1);
            $result .= $charArray[$randChar];
        }
        return $result;
    }
}

if (!function_exists('randNLC')) {
    function randNLC($length)
    {
        $chars = "23456789abcdefghijkmnprstuvwxyz";
        $charArray = str_split($chars);
        $charCount = strlen($chars);
        $result = "";
        for ($i = 1; $i <= $length; $i++) {
            $randChar = random_int(0, $charCount - 1);
            $result .= $charArray[$randChar];
        }
        return $result;
    }
}

if (!function_exists('randNUC')) {
    function randNUC($length)
    {
        $chars = "23456789ABCDEFGHJKLMNPRSTUVWXYZ";
        $charArray = str_split($chars);
        $charCount = strlen($chars);
        $result = "";
        for ($i = 1; $i <= $length; $i++) {
            $randChar = random_int(0, $charCount - 1);
            $result .= $charArray[$randChar];
        }
        return $result;
    }
}

if (!function_exists('randNULC')) {
    function randNULC($length)
    {
        $chars = "23456789ABCDEFGHJKLMNPRSTUVWXYZabcdefghijkmnprstuvwxyz";
        $charArray = str_split($chars);
        $charCount = strlen($chars);
        $result = "";
        for ($i = 1; $i <= $length; $i++) {
            $randChar = random_int(0, $charCount - 1);
            $result .= $charArray[$randChar];
        }
        return $result;
    }
}
