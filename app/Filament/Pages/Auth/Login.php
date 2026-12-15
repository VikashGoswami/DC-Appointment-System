<?php

namespace App\Filament\Pages\Auth;

use App\Services\CaptchaService;
use Closure;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public int $captchaSeed = 1;

    public function mount(): void
    {
        parent::mount();

        $this->captchaSeed = random_int(1, 999999);
    }

    public function refreshCaptcha(): void
    {
        $this->captchaSeed = random_int(1, 999999);
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $response = parent::authenticate();
        } catch (ValidationException $e) {
            app(CaptchaService::class)->clear('admin_login');
            $this->data['captcha'] = '';
            $this->captchaSeed = random_int(1, 999999);

            throw $e;
        }

        if ($response !== null) {
            app(CaptchaService::class)->clear('admin_login');
        }

        return $response;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                View::make('filament.auth.captcha-image')
                    ->viewData(fn (): array => ['seed' => $this->captchaSeed]),
                $this->getCaptchaFormComponent(),
                $this->getRememberFormComponent(),
            ]);
    }

    protected function getCaptchaFormComponent(): Component
    {
        return TextInput::make('captcha')
            ->label('Enter Security Code')
            ->placeholder('5-digit code shown above')
            ->required()
            ->maxLength(5)
            ->extraInputAttributes([
                'inputmode' => 'numeric',
                'pattern' => '[0-9]{5}',
                'autocomplete' => 'off',
            ])
            ->rules([
                fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (! app(CaptchaService::class)->verify(is_string($value) ? $value : null, 'admin_login')) {
                        $fail('Incorrect or expired security code. Please enter the digits shown in the image.');
                    }
                },
            ]);
    }
}
