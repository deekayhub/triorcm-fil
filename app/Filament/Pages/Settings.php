<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Settings';

    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'general' => Setting::get('general', []),
            'attestation' => Setting::get('attestation', ['cycle' => 120, 'reminders' => [30, 14, 7]]),
            'documents' => Setting::get('documents', ['expiry_window' => 60]),
            'notifications' => Setting::get('notifications', ['sender' => 'noreply@triorcm.test']),
            'security' => Setting::get('security', ['session_timeout' => 30, 'enforce_2fa' => false]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('General')
                    ->description('Company identity and regional preferences.')
                    ->icon('heroicon-o-building-office')
                    ->schema([
                        Forms\Components\TextInput::make('general.company_name')
                            ->label('Company name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('general.support_email')
                            ->label('Support email')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('general.timezone')
                            ->label('Timezone')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('Attestation')
                    ->description('Credentialing cycle and reminder configuration.')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Forms\Components\TextInput::make('attestation.cycle')
                            ->label('Cycle (days)')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(365),

                        Forms\Components\TextInput::make('attestation.reminders')
                            ->label('Reminder days')
                            ->helperText('Comma-separated days before expiry (e.g. 30, 14, 7)')
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('Documents')
                    ->description('Document expiry warning window.')
                    ->icon('heroicon-o-folder')
                    ->schema([
                        Forms\Components\TextInput::make('documents.expiry_window')
                            ->label('Expiry warning window (days)')
                            ->numeric()
                            ->required()
                            ->minValue(7)
                            ->maxValue(365),
                    ])
                    ->columns(1),

                Section::make('Notifications')
                    ->description('Outgoing email sender address.')
                    ->icon('heroicon-o-bell')
                    ->schema([
                        Forms\Components\TextInput::make('notifications.sender')
                            ->label('Email sender')
                            ->email()
                            ->required()
                            ->maxLength(255),
                    ])
                    ->columns(1),

                Section::make('Security')
                    ->description('Session and authentication policies.')
                    ->icon('heroicon-o-shield-check')
                    ->schema([
                        Forms\Components\TextInput::make('security.session_timeout')
                            ->label('Session timeout (minutes)')
                            ->numeric()
                            ->required()
                            ->minValue(5)
                            ->maxValue(10080),

                        Forms\Components\Toggle::make('security.enforce_2fa')
                            ->label('Enforce two-factor authentication')
                            ->helperText('When enabled, all users must configure 2FA to sign in.'),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        foreach ($state as $key => $value) {
            Setting::set($key, $value);
        }

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }
}
