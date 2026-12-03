<?php
/**
 * Volcanus libraries for PHP 8.3~
 *
 * @copyright k-holy <k.holy74@gmail.com>
 * @license The MIT License (MIT)
 */

namespace Volcanus\Validation\Checker;

use Volcanus\Validation\Util;
use Volcanus\Validation\Exception\CheckerException\DateException;

/**
 * DateChecker
 *
 * @property array $options
 *
 * @author k.holy74@gmail.com
 */
class DateChecker extends AbstractChecker
{

    public static bool $forVector = false;

    /* 日付解析用パターン */
    const string PATTERN_YMD = 'ymd';
    const string PATTERN_YMDH = 'ymdh';
    const string PATTERN_YMDHI = 'ymdhi';
    const string PATTERN_YMDHIS = 'ymdhis';

    /* 日付解析用順序 */
    const string ORDER_YMD = 'ymd';
    const string ORDER_YMDH = 'ymdh';
    const string ORDER_YMDHI = 'ymdhi';
    const string ORDER_YMDHIS = 'ymdhis';

    /* 日付解析用正規表現 */
    const string PREG_PATTERN_YMD = '#\A(\d+)[-/](\d{1,2})[-/](\d{1,2})\z#';
    const string PREG_PATTERN_YMDH = '#\A(\d+)[-/](\d{1,2})[-/](\d{1,2}) *(\d{1,2})\z#';
    const string PREG_PATTERN_YMDHI = '#\A(\d+)[-/](\d{1,2})[-/](\d{1,2}) *(\d{1,2}):(\d{1,2})\z#';
    const string PREG_PATTERN_YMDHIS = '#\A(\d+)[-/](\d{1,2})[-/](\d{1,2}) *(\d{1,2}):(\d{1,2}):(\d{1,2})\z#';

    /**
     * __construct
     *
     * @param array $options 検証オプション
     */
    public function __construct(array $options = [])
    {
        $this->options['pattern'] = self::PREG_PATTERN_YMD; // 日付解析用パターン
        $this->options['order'] = self::ORDER_YMD; // 日付解析用順序
        $this->options['acceptArray'] = true;
        $this->options = Util::mergeOptions($this->options, $options);
    }

    /**
     * 値が日付を表す文字列であるか検証します。
     * 年の範囲: 1-32767 (checkdate関数の制限による)
     * 書式    : 年月日(必須) YYYY-MM-DD または Y-M-D
     *           時分秒(任意) HH:II:SS   または H:I:S
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param array $options 検証オプション
     * @return bool 検証結果
     */
    public function check(mixed $value, array $options = []): bool
    {
        $options = Util::mergeOptions($this->options, $options);

        $pattern = $options['pattern'];
        $order = $options['order'];

        $stringValue = Util::toString($value);
        $parsed = $this->parseDate($stringValue, $pattern, $order);
        if (false === $parsed) {
            throw new DateException(
                'Invalid date format.',
                DateException::INVALID_FORMAT);
        }

        if (isset($parsed['y']) && isset($parsed['m']) && isset($parsed['d'])) {
            if (!checkdate($parsed['m'], $parsed['d'], $parsed['y'])) {
                throw new DateException(
                    sprintf('The date "%d-%d-%d" is out of range.', $parsed['y'], $parsed['m'], $parsed['d']),
                    DateException::DATE_OUT_OF_RANGE);
            }
        }

        if (isset($parsed['h'])) {
            if ($parsed['h'] < 0 || $parsed['h'] > 23) {
                throw new DateException(
                    sprintf('The hours part "%d" is out of range.', $parsed['h']),
                    DateException::HOURS_OUT_OF_RANGE);
            }
        }

        if (isset($parsed['i'])) {
            if ($parsed['i'] < 0 || $parsed['i'] > 59) {
                throw new DateException(
                    sprintf('The minutes part "%d" is out of range.', $parsed['i']),
                    DateException::MINUTES_OUT_OF_RANGE);
            }
        }

        if (isset($parsed['s'])) {
            if ($parsed['s'] < 0 || $parsed['s'] > 59) {
                throw new DateException(
                    sprintf('The seconds part "%d" is out of range.', $parsed['s']),
                    DateException::SECONDS_OUT_OF_RANGE);
            }
        }
        return true;
    }

    /**
     * 日付文字列を解析し、日付部分ごとに値を数値化した配列を返します。
     *
     * @param string $value 日付文字列
     * @param string $pattern 日付解析用パターン
     * @param string|null $order 日付解析用順序
     * @return array|false  日付部分の配列または FALSE
     */
    private function parseDate(string $value, string $pattern, ?string $order = null): bool|array
    {

        $parsed = [];
        switch ($pattern) {
            case self::PATTERN_YMDHIS:
                $pattern = self::PREG_PATTERN_YMDHIS;
                $order = self::ORDER_YMDHIS;
                break;
            case self::PATTERN_YMDHI:
                $pattern = self::PREG_PATTERN_YMDHI;
                $order = self::ORDER_YMDHI;
                break;
            case self::PATTERN_YMDH:
                $pattern = self::PREG_PATTERN_YMDH;
                $order = self::ORDER_YMDH;
                break;
            case self::PATTERN_YMD:
                $pattern = self::PREG_PATTERN_YMD;
                $order = self::ORDER_YMD;
                break;
        }
        if (!preg_match($pattern, $value, $matches)) {
            return false;
        }
        $parts = ['y', 'm', 'd', 'h', 'i', 's'];
        $partsCount = 0;
        foreach ($parts as $part) {
            $pos = strpos($order, $part);
            if ($pos !== false) {
                $partsCount++;
                $index = $pos + 1;
                if (isset($matches[$index])) {
                    $parsed[$part] = (int)$matches[$index];
                }
            }
        }
        if (count($parsed) !== $partsCount) {
            return false;
        }
        return $parsed;
    }

}
