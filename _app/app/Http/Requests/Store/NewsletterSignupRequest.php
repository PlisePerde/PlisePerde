<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Services\Localization\Locales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;

/**
 * The footer newsletter form sent without JavaScript (IYS-08): the address, the trap field, the
 * language of the page and the page to go back to.
 */
final class NewsletterSignupRequest extends FormRequest
{
    private const int MAX_RETURN_LENGTH = 2000;

    private const string FRAGMENT = '#newsletter';

    /** The errors stay apart from any other form of the page. */
    protected $errorBag = 'newsletter';

    /** Messages and the answer are written in the language of the page the form stood on. */
    protected function prepareForValidation(): void
    {
        $locale = $this->input('locale');

        if (is_string($locale) && app(Locales::class)->active()->contains('code', $locale)) {
            App::setLocale($locale);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:254'],
            'website' => ['nullable', 'string', 'max:255'],
            'locale' => ['required', 'string', Rule::in(app(Locales::class)->active()->pluck('code')->all())],
        ];
    }

    /** A filled trap field: answered like a success, so a bot learns nothing. */
    public function botTrapped(): bool
    {
        return trim((string) $this->input('website')) !== '';
    }

    /**
     * The page the form stood on, at the form. Only an address inside this site is taken, so the form cannot send a visitor elsewhere.
     */
    public function returnAddress(): string
    {
        $path = $this->input('return');
        $path = is_string($path) && strlen($path) <= self::MAX_RETURN_LENGTH && preg_match('#^/(?![/\\\\])[^\\\\\x00-\x20\x7F\#]*$#', $path) === 1 ? $path : '/';

        return $this->getSchemeAndHttpHost().$path.self::FRAGMENT;
    }

    protected function getRedirectUrl(): string
    {
        return $this->returnAddress();
    }
}
