<?php
/**
 * Volcanus libraries for PHP 8.3~
 *
 * @copyright k-holy <k.holy74@gmail.com>
 * @license The MIT License (MIT)
 */

namespace Volcanus\Validation\Checker;

use Volcanus\Validation\Util;
use Volcanus\Validation\Exception\CheckerException\EmailException;
use Volcanus\Validation\Exception\CheckerException\MaxLengthException;

/**
 * EmailChecker
 *
 * @property array $options
 *
 * @author k.holy74@gmail.com
 */
class EmailChecker extends AbstractChecker
{

    public static bool $forVector = false;

    /**
     * __construct
     *
     * @param array $options 検証オプション
     */
    public function __construct(array $options = [])
    {
        $this->options['allowDotEndOfLocalPart'] = false; // ローカルパートの末尾に.を許可するかどうか
        $this->options['acceptArray'] = true;
        $this->options = Util::mergeOptions($this->options, $options);
    }

    /**
     * 値がメールアドレスとして妥当か検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param array $options 検証オプション
     * @return bool 検証結果
     * @throws \Exception
     */
    public function check(mixed $value, array $options = []): bool
    {
        $options = Util::mergeOptions($this->options, $options);

        $allowDotEndOfLocalPart = $options['allowDotEndOfLocalPart'];
        $stringValue = Util::toString($value);
        // 改行等の制御文字を含む値はメールヘッダインジェクションの原因となるため受け付けない
        if (preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $stringValue)) {
            throw new EmailException(
                'The value contains control characters.',
                EmailException::INVALID_FORMAT);
        }
        // name-addr 形式の場合は add-spec のみ切り出して検証する
        $valid = preg_match('/\A[^,<>]+<([^,<>]+)>\s*\z/', $stringValue, $matches)
            ? self::validateAddrSpec(trim($matches[1]), $allowDotEndOfLocalPart)
            : self::validateAddrSpec($value, $allowDotEndOfLocalPart);
        if (false === $valid) {
            throw new EmailException(
                'The value is invalid e-mail address.',
                EmailException::INVALID_FORMAT);
        }
        return true;
    }

    /**
     * メールアドレスを検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param bool $allowDotEndOfLocalPart ローカルパートの末尾に.を許可するかどうか
     * @return bool 検証結果
     * @throws \Exception
     */
    public static function validateAddrSpec(mixed $value, bool $allowDotEndOfLocalPart = false): bool
    {
        $stringValue = Util::toString($value);
        $separatorPosition = strrpos($stringValue, '@');
        $localPart = substr($stringValue, 0, $separatorPosition);
        $domain = substr($stringValue, $separatorPosition + 1);
        if (!self::validateLocalPart($localPart, $allowDotEndOfLocalPart)
            || !self::validateDomain($domain)) {
            throw new EmailException(
                'The value is invalid addr-spec.',
                EmailException::INVALID_ADDR_SPEC);
        }

        try {
            Util::checkMaxLength($value, 256, parent::LENGTH_BYTES);
        } catch (MaxLengthException) {
            throw new MaxLengthException(
                'A addr-spec of the e-mail address is limited within 256 bytes.');
        } catch (\Exception $e) {
            throw $e;
        }
        return true;
    }

    /**
     * メールアドレスのローカルパートを検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @param bool $allowDotEndOfLocalPart ローカルパートの末尾に.を許可するかどうか
     * @return bool 検証結果
     * @throws \Exception
     */
    public static function validateLocalPart(mixed $value, bool $allowDotEndOfLocalPart = false): bool
    {
        $stringValue = Util::toString($value);
        $pattern = (!$allowDotEndOfLocalPart)
            ? '(?:[-!#-\'*+\/-9=?A-Z^-~]+(?:\.[-!#-\'*+\/-9=?A-Z^-~]+)*|"(?:[!#-\[\]-~]|\\\\[\x09 -~])*")'
            : '(?:[-!#-\'*+\/-9=?A-Z^-~]+(?:\.[-!#-\'*+\/-9=?A-Z^-~]+|\.)*|"(?:[!#-\[\]-~]|\\\\[\x09 -~]|\.)*")';
        if ((str_contains($stringValue, '..')) ||
            !preg_match(sprintf('/\A%s\z/i', $pattern), $stringValue)) {
            throw new EmailException(
                'The value is invalid local-part.',
                EmailException::INVALID_LOCAL_PART);
        }

        try {
            Util::checkMaxLength($value, 64, parent::LENGTH_BYTES);
        } catch (MaxLengthException) {
            throw new MaxLengthException(
                'A local-part of the e-mail address is limited within 64 bytes.');
        } catch (\Exception $e) {
            throw $e;
        }
        return true;
    }

    /**
     * メールアドレスのドメインを検証します。
     *
     * @param mixed $value 検証値 (文字列または__toStringメソッド実装オブジェクト)
     * @return bool 検証結果
     * @throws \Exception
     */
    public static function validateDomain(mixed $value): bool
    {
        $stringValue = Util::toString($value);
        $pattern = '[-!#-\'*+\/-9=?A-Z^-~]+(?:\.[-!#-\'*+\/-9=?A-Z^-~]+)*';
        if (!preg_match(sprintf('/\A%s\z/i', $pattern), $stringValue)) {
            throw new EmailException(
                'The value is invalid domain.',
                EmailException::INVALID_DOMAIN);
        }

        try {
            Util::checkMaxLength($value, 255, parent::LENGTH_BYTES);
        } catch (MaxLengthException) {
            throw new MaxLengthException(
                'A domain of the e-mail address is limited within 255 bytes.');
        } catch (\Exception $e) {
            throw $e;
        }
        return true;
    }

}
