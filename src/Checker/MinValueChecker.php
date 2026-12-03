<?php
/**
 * Volcanus libraries for PHP 8.3~
 *
 * @copyright k-holy <k.holy74@gmail.com>
 * @license The MIT License (MIT)
 */

namespace Volcanus\Validation\Checker;

use Volcanus\Validation\Util;
use Volcanus\Validation\Exception\CheckerException\InvalidValueException;
use Volcanus\Validation\Exception\CheckerException\MinValueException;

/**
 * MinValueChecker
 *
 * @property array $options
 *
 * @author k.holy74@gmail.com
 */
class MinValueChecker extends AbstractChecker
{

    public static bool $forVector = false;

    /**
     * __construct
     *
     * @param array $options 検証オプション
     */
    public function __construct(array $options = [])
    {
        $this->options['min'] = null; // 最小値
        $this->options['acceptArray'] = true;
        $this->options = Util::mergeOptions($this->options, $options);
    }

    /**
     * 値が指定値以上であるか検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param array $options 検証オプション
     * @return bool 検証結果
     */
    public function check(mixed $value, array $options = []): bool
    {
        $options = Util::mergeOptions($this->options, $options);

        if (!isset($options['min'])) {
            throw new \InvalidArgumentException(
                'The parameter "length" is not specified.');
        }

        try {
            Util::checkInt($options['min'], false);
        } catch (\Exception) {
            try {
                Util::checkFloat($options['min'], false);
            } catch (\Exception) {
                throw new \InvalidArgumentException(
                    'The min parameter contains characters other than the sign and digits and comma.');
            }
        }

        try {
            Util::checkInt($value, false);
        } catch (\Exception) {
            try {
                Util::checkFloat($value, false);
            } catch (\Exception) {
                throw new InvalidValueException(
                    'The value contains characters other than the sign and digits and comma.');
            }
        }

        $stringValue = Util::toString($value);
        $boundValue = $options['min'];
        // 値と下限値がともに整数の場合のみ整数として比較し、それ以外は小数として比較する
        // (整数に切り捨ててから比較すると "1.5" が 下限値 1 を下回っていても検出できないため)
        $isIntValue = preg_match('/\A[+-]?\d+\z/', $stringValue) === 1;
        $isIntBound = is_int($boundValue)
            || (is_string($boundValue) && preg_match('/\A[+-]?\d+\z/', $boundValue) === 1);
        $exceeded = ($isIntValue && $isIntBound)
            ? intval($stringValue) < intval($boundValue)
            : floatval($stringValue) < floatval($boundValue);
        if ($exceeded) {
            throw new MinValueException(
                sprintf('The value "%s" is less than minimum value "%s".', $stringValue, Util::toString($boundValue)));
        }
        return true;
    }

}
