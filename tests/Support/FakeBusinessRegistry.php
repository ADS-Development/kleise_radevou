<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Registry\BusinessRegistry;
use App\Application\Registry\RegisteredBusiness;
use App\Application\Registry\RegistryAnswer;

/** A business registry scripted to answer, holding every number it was asked about. */
final class FakeBusinessRegistry implements BusinessRegistry
{
    /** @var list<string> */
    public array $asked = [];

    public function __construct(public ?RegistryAnswer $answer, public bool $on = true) {}

    public function on(): bool
    {
        return $this->on;
    }

    public function ask(string $number): ?RegistryAnswer
    {
        $this->asked[] = $number;

        return $this->answer;
    }

    /**
     * An answer naming a salon, its activity codes as given.
     *
     * @param  list<string>  $codes
     */
    public static function salon(array $codes = ['96211000'], bool $active = true): RegistryAnswer
    {
        return new RegistryAnswer(new RegisteredBusiness($active, 'LUNA IKE', 'CHALANDRIOU', 'HAIRDRESSING', 'AGIAS PARASKEVIS 12', '15234', 'CHALANDRI', $codes));
    }
}
