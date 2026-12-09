<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\AppLicenseService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ActivateLicense extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Lisensi Aplikasi';

    protected static ?string $title = 'Lisensi Aplikasi';

    protected static ?string $slug = 'license';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 99;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $service = app(AppLicenseService::class);
        $this->form->fill([
            'code' => (string) ($service->current()?->code ?? ''),
        ]);
        $service->status(reverify: true, force: true);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User;
    }

    public function activate(): void
    {
        if ($this->isLicenseActive()) {
            Notification::make()
                ->title('Lisensi sudah aktif')
                ->body('Kode tidak perlu dimasukkan lagi selama masih aktif.')
                ->info()
                ->send();

            return;
        }

        $state = $this->form->getState();

        $result = app(AppLicenseService::class)->activate((string) $state['code'], request()->getHost());

        if (! $result['valid']) {
            Notification::make()
                ->title('Aktivasi gagal')
                ->body($result['message'])
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Aplikasi aktif')
            ->body('Berlaku sampai '.$result['license']?->ends_at?->format('d M Y').'.')
            ->success()
            ->send();

        $this->redirect(Dashboard::getUrl());
    }

    private function isLicenseActive(): bool
    {
        $status = app(AppLicenseService::class)->status(false);

        return ($status['valid'] ?? false) && ($status['status'] ?? null) !== 'disabled';
    }

    /**
     * @return array{valid: bool, status: string, message: string, license: mixed, days_remaining: ?int}
     */
    private function licenseStatus(): array
    {
        return app(AppLicenseService::class)->status(false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Item Purchase Code')
                    ->helperText('Masukkan kode lisensi.')
                    ->placeholder('ac15dc7f-6067-4f4a-b294-4344e44fcf59')
                    ->disabled(fn (): bool => $this->isLicenseActive())
                    ->required()
                    ->extraInputAttributes(['class' => 'font-mono'])
                    ->validationMessages([
                        'required' => 'Item Purchase Code wajib diisi.',
                    ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        $status = $this->licenseStatus();
        $license = $status['license'] ?? null;
        $valid = $status['valid'] ?? false;
        $days = $status['days_remaining'] ?? null;

        $daysText = match (true) {
            $days === null => '-',
            $days < 0 => 'Habis '.abs($days).' hari lalu',
            default => $days.' hari',
        };

        $details = $license
            ? '<dl style="display:grid;gap:.75rem;margin:0">'
                .$this->row('Perusahaan', e($license->company_name ?: '-'))
                .$this->row('Tanggal selesai', e($license->ends_at?->translatedFormat('d M Y') ?: '-'))
                .$this->row('Sisa waktu', e($daysText))
                .'</dl>'
            : '<p style="margin:0;opacity:.7">Belum ada lisensi yang aktif.</p>';

        $statusCallout = Callout::make($valid ? 'Aktif' : 'Tidak aktif')
            ->description($status['message'] ?? '');
        $statusCallout = match (true) {
            ($status['status'] ?? null) === 'disabled' => Callout::make('Nonaktif')
                ->description($status['message'] ?? '')
                ->info(),
            $valid => $statusCallout->success(),
            default => $statusCallout->danger(),
        };

        return $schema
            ->components([
                Form::make([
                    Grid::make(3)->schema([
                        Section::make('Item Purchase Code')
                            ->icon(Heroicon::OutlinedKey)
                            ->description('Kode lisensi yang dipakai untuk mengaktifkan ERP Dekorasi.')
                            ->schema([
                                EmbeddedSchema::make('form'),
                            ])
                            ->footer([
                                Actions::make([
                                    Action::make('activate')
                                        ->label('Aktivasi / Perpanjang')
                                        ->icon(Heroicon::OutlinedKey)
                                        ->disabled(fn (): bool => $this->isLicenseActive())
                                        ->submit('activate'),
                                ])->key('license-actions'),
                            ])
                            ->columnSpan(2),

                        Section::make('Masa berlaku')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->schema([
                                $statusCallout,
                                Placeholder::make('detail')
                                    ->label('')
                                    ->content(new HtmlString($details)),
                            ])
                            ->columnSpan(1),
                    ]),
                ])
                    ->id('license-form')
                    ->livewireSubmitHandler('activate')
                    ->columnSpanFull(),
            ]);
    }

    private function row(string $label, string $value): string
    {
        return '<div style="display:flex;justify-content:space-between;gap:.75rem">'
            .'<dt style="opacity:.7">'.e($label).'</dt>'
            .'<dd style="margin:0;font-weight:600;text-align:right">'.$value.'</dd>'
            .'</div>';
    }
}
