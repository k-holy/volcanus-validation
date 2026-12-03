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
use Volcanus\Validation\Exception\CheckerException\MaxValueException;

/**
 * MaxValueChecker
 *
 * @property array $options
 *
 * @author k.holy74@gmail.com
 */
class MaxValueChecker extends AbstractChecker
{

    public static bool $forVector = false;

    /**
     * __construct
     *
     * @param  array $options 検証オプション
     */
    public function __construct(array $options = [])
    {
        $this->options['max'] = null; // 最大値
        $this->options['acceptArray'] = true;
        $this->options = Util::mergeOptions($this->options, $options);
    }

    /**
     * 値が指定値以下であるか検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param  array $options 検証オプション
     * @return bool 検証結果
     */
    public function check(mixed $value, array $options = []):bool
    {
        $options = Util::mergeOptions($this->options, $options);

        if (!isset($options['max'])) {
            throw new \InvalidArgumentException(
                'The parameter "length" is not specified.');
        }

        try {
            Util::checkInt($options['max'], false);
        } catch (\Exception) {
            try {
                Util::checkFloat($options['max'], false);
            } catch (\Exception) {
                throw new \InvalidArgumentException(
                    'The max parameter contains characters other than the sign and digits and comma.');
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
        $boundValue = $options['max'];
        // 値と上限値がともに整数の場合のみ整数として比較し、それ以外は小数として比較する
        // (整数に切り捨ててから比較すると "1.5" が 上限値 1 を超えていても検出できないため)
        $isIntValue = preg_match('/\A[+-]?\d+\z/', $stringValue) === 1;
        $isIntBound = is_int($boundValue)
            || (is_string($boundValue) && preg_match('/\A[+-]?\d+\z/', $boundValue) === 1);
        $exceeded = ($isIntValue && $isIntBound)
            ? intval($stringValue) > intval($boundValue)
            : floatval($stringValue) > floatval($boundValue);
        if ($exceeded) {
            throw new MaxValueException(
                sprintf('The value "%s" is greater than maximum value "%s".', $stringValue, Util::toString($boundValue)));
        }
        return true;
    }

}
