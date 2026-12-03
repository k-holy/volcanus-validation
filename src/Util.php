<?php
/**
 * Volcanus libraries for PHP 8.3~
 *
 * @copyright k-holy <k.holy74@gmail.com>
 * @license The MIT License (MIT)
 */

namespace Volcanus\Validation;

use Volcanus\Validation\Exception\CheckerException\MaxLengthException;
use Volcanus\Validation\Exception\CheckerException\MinLengthException;
use Volcanus\Validation\Exception\CheckerException\InvalidEncodingException;
use Volcanus\Validation\Exception\CheckerException\IntException;
use Volcanus\Validation\Exception\CheckerException\FloatException;
use Volcanus\Validation\Exception\CheckerException\InvalidValueException;

/**
 * Util
 *
 * @author k.holy74@gmail.com
 */
class Util
{

    /**
     * 配列に対して再帰的に検証処理を実行した結果を返します。
     * エラーを検出した時点で処理を終了します。
     *
     * @param callable $checker チェッカー
     * @param array $value 配列データ
     * @param array $options オプション設定
     * @return bool 検証結果
     */
    public static function recursiveCheck(callable $checker, array $value, array $options = []): bool
    {
        return self::_walk($checker, $value, $options);
    }

    /**
     * @param callable $checker
     * @param mixed $value
     * @param array $options
     * @return bool
     */
    private static function _walk(callable $checker, mixed $value, array $options): bool
    {
        if (isset($value)) {
            if (is_array($value) || $value instanceof \Traversable) {
                foreach ($value as $_value) {
                    if (false === self::_walk($checker, $_value, $options)) {
                        return false;
                    }
                }
            } else {
                return (bool)call_user_func($checker, $value, $options);
            }
        }
        return true;
    }

    /**
     * オプション設定をマージして返します。
     * デフォルト設定に存在しないキーを追加設定で検出した場合はInvalidArgumentExceptionをスローします。
     *
     * @param array $defaults デフォルト設定
     * @param array $appends 追加設定
     * @return array オプション設定
     */
    public static function mergeOptions(array $defaults, array $appends): array
    {
        $merged = $defaults;
        if (count($appends) >= 1) {
            foreach (array_keys($appends) as $name) {
                if (!array_key_exists($name, $defaults)) {
                    throw new \InvalidArgumentException(
                        sprintf('The option "%s" is not support.', $name));
                }
            }
            $merged = array_replace_recursive($defaults, $appends);
        }
        return $merged;
    }

    /**
     * 値の文字長が指定値以上であるか検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param int $length 文字長
     * @param string $mbLength 文字長測定モード
     *                 Checker::LENGTH_BYTES //バイト長
     *                 Checker::LENGTH_CHARS //文字長
     *                 Checker::LENGTH_WIDTH //文字幅
     * @param string|null $encoding 文字エンコーディング
     * @return bool 検証結果
     */
    public static function checkMinLength(mixed $value, int $length, string $mbLength, ?string $encoding = null): bool
    {
        $stringValue = self::toString($value);
        switch ($mbLength) {
            case Checker::LENGTH_CHARS:
                $characterLength = (isset($encoding))
                    ? mb_strlen($stringValue, $encoding)
                    : mb_strlen($stringValue);
                $mbLengthType = 'characters';
                break;
            case Checker::LENGTH_WIDTH:
                $characterLength = (isset($encoding))
                    ? mb_strwidth($stringValue, $encoding)
                    : mb_strwidth($stringValue);
                $mbLengthType = 'width';
                break;
            case Checker::LENGTH_BYTES:
            default:
                $characterLength = strlen($stringValue);
                $mbLengthType = 'bytes';
                break;
        }
        if (!isset($characterLength) || !isset($mbLengthType)) {
            throw new \InvalidArgumentException(
                sprintf('The mbLength parameter "%s" is not valid.', $mbLength));
        }
        if ($characterLength < $length) {
            throw new MinLengthException(
                sprintf('The %s of the characters "%d" is less than specified value "%d".',
                    $mbLengthType, $characterLength, $length));
        }
        return true;
    }

    /**
     * 値の文字長が指定値以下であるか検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param int $length 文字長
     * @param string $mbLength 文字長測定モード
     *                 Volcanus\Validation\Checker::LENGTH_BYTES //バイト長
     *                 Volcanus\Validation\Checker::LENGTH_CHARS //文字長
     *                 Volcanus\Validation\Checker::LENGTH_WIDTH //文字幅
     * @param string|null $encoding 文字エンコーディング
     * @return bool 検証結果
     */
    public static function checkMaxLength(mixed $value, int $length, string $mbLength, ?string $encoding = null): bool
    {
        $stringValue = self::toString($value);
        switch ($mbLength) {
            case Checker::LENGTH_WIDTH:
                $characterLength = (isset($encoding))
                    ? mb_strwidth($stringValue, $encoding)
                    : mb_strwidth($stringValue);
                $mbLengthType = 'width';
                break;
            case Checker::LENGTH_CHARS:
                $characterLength = (isset($encoding))
                    ? mb_strlen($stringValue, $encoding)
                    : mb_strlen($stringValue);
                $mbLengthType = 'characters';
                break;
            case Checker::LENGTH_BYTES:
            default:
                $characterLength = strlen($stringValue);
                $mbLengthType = 'bytes';
                break;
        }
        if (!isset($characterLength) || !isset($mbLengthType)) {
            throw new \InvalidArgumentException(
                sprintf('The mbLength parameter "%s" is not valid.', $mbLength));
        }
        if ($characterLength > $length) {
            throw new MaxLengthException(
                sprintf('The %s of the characters "%d" is greater than specified value "%d".',
                    $mbLengthType, $characterLength, $length));
        }
        return true;
    }

    /**
     * 値が+-符号および10進数の数字だけで構成されているか検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param bool $unsigned +-を無効とするかどうか
     * @return bool 検証結果
     */
    public static function checkInt(mixed $value, bool $unsigned = false): bool
    {
        if (is_string($value)) {
            $stringValue = $value;
        } elseif (is_int($value)) {
            $stringValue = sprintf('%d', $value);
        } elseif (is_float($value)) {
            // 小数部を持つ値や NAN/INF は整数として扱わない
            if (!is_finite($value) || floor($value) !== $value) {
                throw new IntException(
                    'The value is not an integer.');
            }
            $stringValue = sprintf('%.0f', $value);
        } else {
            $stringValue = self::toString($value);
        }
        if ($unsigned) {
            if (!preg_match('/\A(?:0|[1-9][0-9]*)\z/', $stringValue)) {
                throw new IntException(
                    'The value contains characters other than digits.');
            }
        } else {
            if (!preg_match('/\A[+-]?0*(?:0|[1-9][0-9]*)\z/', $stringValue)) {
                throw new IntException(
                    'The value contains characters other than sign and digits.');
            }
        }
        return true;
    }

    /**
     * 値が+-符号および10進数の数字と.だけで構成されているか検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param bool $unsigned +-を無効とするかどうか
     * @return bool 検証結果
     */
    public static function checkFloat(mixed $value, bool $unsigned = false): bool
    {
        $stringValue = self::toString($value);
        if ($unsigned) {
            if (!preg_match('/\A\d+(?:\.\d+)?\z/', $stringValue)) {
                throw new FloatException(
                    'The value contains characters other than digits and dot.');
            }
        } else {
            if (!preg_match('/\A[+-]?\d+(?:\.\d+)?\z/', $stringValue)) {
                throw new FloatException(
                    'The value contains characters other than sign and digits and dot.');
            }
        }
        return true;
    }

    /**
     * 値が指定された文字エンコーディングとして妥当かどうかを再帰的に検証します。
     *
     * @param mixed $value 検証したい文字列または配列
     * @param string $encoding 文字エンコーディング
     * @return bool 検証結果
     */
    public static function checkEncoding(mixed $value, string $encoding): bool
    {
        if (false === self::_checkEncoding($value, $encoding)) {
            throw new InvalidEncodingException(
                'The value is invalid encoding.');
        }
        return true;
    }

    /**
     * @param mixed $value
     * @param string $encoding
     * @return bool
     */
    private static function _checkEncoding(mixed $value, string $encoding): bool
    {
        if (isset($value)) {
            if (is_array($value) || $value instanceof \Traversable) {
                foreach ($value as $_value) {
                    if (false === self::_checkEncoding($_value, $encoding)) {
                        return false;
                    }
                }
            } else {
                return mb_check_encoding($value, $encoding);
            }
        }
        return true;
    }

    /**
     * 配列に対して再帰的に処理を実行した結果を返します。
     *
     * @param callable $func 処理
     * @param array $value 配列
     * @return array 処理後の配列
     */
    public static function map(callable $func, array $value): array
    {
        return self::_map($func, $value);
    }

    /**
     * @param callable $func
     * @param mixed $value
     * @return array
     */
    private static function _map(callable $func, mixed $value): array
    {
        $return = [];
        foreach ($value as $key => $val) {
            if (is_array($val)) {
                $return[$key] = self::_map($func, $val);
            } else {
                $return[$key] = call_user_func($func, $val);
            }
        }
        return $return;
    }


    /**
     * 検証対象の値を文字列に変換して返します。
     * NAN/INF は文字列に変換すると PHP 8.5 で警告が発生するため、明示的に変換します。
     *
     * @param mixed $value 値
     * @return string
     * @throws InvalidValueException 文字列に変換できない値（配列やオブジェクト）の場合
     */
    public static function toString(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        if ($value === null) {
            return '';
        }
        if (is_float($value)) {
            if (is_nan($value)) {
                return 'NAN';
            }
            if (is_infinite($value)) {
                return ($value > 0) ? 'INF' : '-INF';
            }
            return (string)$value;
        }
        if (is_scalar($value) || $value instanceof \Stringable) {
            return (string)$value;
        }
        throw new InvalidValueException(
            sprintf('The value could not be converted to string. type:%s', get_debug_type($value)));
    }

}
