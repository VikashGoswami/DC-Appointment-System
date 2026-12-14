<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property Schema $form
 */
class SiteSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.site-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user !== null && $user->is_active && $user->isSuperAdmin();
    }

    public function mount(): void
    {
        $this->form->fill(SiteSetting::allCached());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('dc_photo')
                    ->label('DC Portrait Photo')
                    ->disk('public')
                    ->directory('site')
                    ->image()
                    ->maxSize(2048)
                    ->imagePreviewHeight('150'),
                TextInput::make('dc_name_hi')
                    ->label('DC Name / Title (Hindi)')
                    ->required(),
                TextInput::make('dc_name')
                    ->label('DC Name / Title (English)')
                    ->required(),
                TextInput::make('dc_designation_hi')
                    ->label('Designation (Hindi)')
                    ->required(),
                TextInput::make('dc_designation')
                    ->label('Designation (English)')
                    ->required(),
                Textarea::make('intro_hi')
                    ->label('Landing Introduction (Hindi)')
                    ->rows(3)
                    ->required(),
                Textarea::make('intro_en')
                    ->label('Landing Introduction (English)')
                    ->rows(3)
                    ->required(),
                TextInput::make('office_address_hi')
                    ->label('Office Address (Hindi)')
                    ->required(),
                TextInput::make('office_address')
                    ->label('Office Address (English)')
                    ->required(),
                TextInput::make('office_email')
                    ->label('Office Email')
                    ->email()
                    ->required(),
                TextInput::make('office_phone')
                    ->label('Office Phone')
                    ->required(),
                TextInput::make('official_website')
                    ->label('Official District Website')
                    ->url(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            SiteSetting::setValue((string) $key, is_string($value) ? $value : null);
        }

        Notification::make()
            ->success()
            ->title('Site settings updated')
            ->send();
    }
}
