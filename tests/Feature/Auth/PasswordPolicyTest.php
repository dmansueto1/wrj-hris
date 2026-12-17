<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function passwords(): array
    {
        return [
            'too short (3 characters)' => ['123', false],
            'exactly 4 digits' => ['1234', true],
            'letters only' => ['abcd', true],
            'lower case with a number' => ['password123', true],
            'with symbols' => ['Str0ng!Passw0rd', true],
        ];
    }

    #[DataProvider('passwords')]
    public function testThePasswordPolicy(string $password, bool $passes): void
    {
        $validator = Validator::make(['password' => $password], ['password' => Password::defaults()]);

        $this->assertSame($passes, $validator->passes());
    }
}
