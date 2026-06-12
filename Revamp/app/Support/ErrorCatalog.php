<?php

namespace App\Support;

use App\Models\General\Language;
use Illuminate\Support\Facades\Lang;

class ErrorCatalog
{
    /**
     * Resolve display message for an API error code.
     */
    public function message(int $code, ?string $override = null, ?int $languageId = null): string
    {
        if ($override !== null && $override !== '') {
            return $override;
        }

        $locale = $this->localeForLanguageId($languageId);
        $messages = Lang::get('error_codes', [], $locale);

        if (is_array($messages) && isset($messages[$code])) {
            return (string) $messages[$code];
        }

        $fallbackCode = (int) config('error_codes.fallback_code', 999);

        if (is_array($messages) && isset($messages[$fallbackCode])) {
            return (string) $messages[$fallbackCode];
        }

        return (string) config('error_codes.fallback_message', 'System Error');
    }

    /**
     * Custom keyed messages (auth strings, etc.).
     */
    public function custom(string $key, ?string $override = null): string
    {
        if ($override !== null && $override !== '') {
            return $override;
        }

        return (string) config("error_codes.custom_messages.{$key}", 'System Error');
    }

    public function httpStatus(int $code, ?int $override = null): int
    {
        if ($override !== null) {
            return $override;
        }

        $mapped = config("error_codes.http_status.{$code}");

        if ($mapped !== null) {
            return (int) $mapped;
        }

        return (int) config('error_codes.default_http_status', 200);
    }

    public function successCode(): int
    {
        return (int) config('error_codes.success_code', 200);
    }

    public function successMessage(): string
    {
        return (string) config('error_codes.success_message', 'Success');
    }

    private function localeForLanguageId(?int $languageId): string
    {
        if ($languageId === null || $languageId < 1) {
            return 'en';
        }

        $code = Language::codesById()[$languageId] ?? 'en';

        return match ($code) {
            'zh-hk' => 'zh-hk',
            'zh-cn' => 'zh-cn',
            'zh-tw' => 'zh-tw',
            default => 'en',
        };
    }
}
