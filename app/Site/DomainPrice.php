<?php

declare(strict_types=1);

namespace App\Site;

use App\Domain\Money\Currency;
use App\Domain\Money\Money;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Translation\Translator;
use LogicException;
use NumberFormatter;

/**
 * The one price the site shows, a shop's own domain, from config/site.php: the amount spelled in
 * the page's language, without its decimals where it has none to say, and the words after it, a
 * month's price and, once the configuration says which, whether VAT is on top or inside. Every
 * page that names the price reads it here, so a change of it is one setting.
 */
final readonly class DomainPrice
{
    /**
     * @param  array{minor: int, currency: string, vat: string|null}  $price
     */
    public function __construct(
        #[Config('site.domain_price')]
        private array $price,
        private Translator $translator,
    ) {}

    /**
     * The price as a page's view takes it: nought, the amount and the words after it.
     *
     * @return array{nothing: string, amount: string, period: string}
     */
    public function in(SiteLanguage $language): array
    {
        return ['nothing' => $this->nothing($language), 'amount' => $this->amount($language), 'period' => $this->period($language)];
    }

    /** The amount, 25 with the currency's sign where the language puts it. */
    private function amount(SiteLanguage $language): string
    {
        return $this->spelled($this->price['minor'], $language);
    }

    /** Nought in the same currency, what everything else costs. */
    private function nothing(SiteLanguage $language): string
    {
        return $this->spelled(0, $language);
    }

    /** The words after the amount. */
    private function period(SiteLanguage $language): string
    {
        $vat = $this->price['vat'];

        if ($vat !== null && ! in_array($vat, ['excluded', 'included'], true)) {
            throw new LogicException('site.domain_price.vat is excluded, included or unset.');
        }

        $period = $this->translator->get('pricing.period.'.($vat ?? 'plain'), [], $language->value);

        return is_string($period) ? $period : '';
    }

    private function spelled(int $minor, SiteLanguage $language): string
    {
        $money = new Money($minor, Currency::of($this->price['currency']));
        $whole = (float) $money->decimal() === floor((float) $money->decimal());

        if (! $whole) {
            return SiteMoney::format($money, $language);
        }

        $formatter = new NumberFormatter($language->value, NumberFormatter::CURRENCY);
        $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);
        $spelled = $formatter->formatCurrency((float) $money->decimal(), $money->currency->code);

        return is_string($spelled) ? $spelled : SiteMoney::format($money, $language);
    }
}
