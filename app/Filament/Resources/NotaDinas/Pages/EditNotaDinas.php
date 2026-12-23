<?php

namespace App\Filament\Resources\NotaDinas\Pages;

use App\Enums\NotaDinasStatus;
use App\Filament\Resources\NotaDinas\NotaDinasResource;
use App\Models\NotaDinas;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class EditNotaDinas extends EditRecord
{
    protected static string $resource = NotaDinasResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->number;
    }

    public function getSubheading(): ?string
    {
        /** @var NotaDinas $nota */
        $nota = $this->getRecord();
        $parts = [
            'Status: '.$nota->status->label(),
            'Total '.Money::rupiah($nota->total()),
            'Pengaju: '.($nota->requester?->name ?? '—'),
        ];

        if ($nota->decider) {
            $parts[] = ($nota->status === NotaDinasStatus::Rejected ? 'Ditolak' : 'Disetujui').' oleh '.$nota->decider->name.' · '.$nota->decided_at?->timezone('Asia/Jakarta')->format('d M Y H:i');
        }

        if ($nota->rejection_reason) {
            $parts[] = 'Alasan: '.$nota->rejection_reason;
        }

        return implode(' · ', $parts);
    }

    protected function getFormActions(): array
    {
        return $this->getRecord()->isDraft() ? parent::getFormActions() : [];
    }

    protected function getActions(): array
    {
        return [
            Action::make('ajukan')
                ->label('Ajukan')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->visible(fn (NotaDinas $record): bool => $record->isDraft())
                ->requiresConfirmation()
                ->modalDescription('Setelah diajukan, isi Nota Dinas tidak bisa diubah lagi. Simpan perubahan dulu sebelum mengajukan.')
                ->action(fn (NotaDinas $record) => $this->run(fn () => $record->submit(), 'Nota Dinas diajukan.')),
            Action::make('setujui')
                ->label('Setujui')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (NotaDinas $record): bool => $record->canBeDecidedBy(auth()->user()))
                ->requiresConfirmation()
                ->action(fn (NotaDinas $record) => $this->run(fn () => $record->approve(auth()->user()), 'Nota Dinas disetujui.')),
            Action::make('tolak')
                ->label('Tolak')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (NotaDinas $record): bool => $record->canBeDecidedBy(auth()->user()))
                ->schema([Textarea::make('reason')->label('Alasan penolakan')->required()->maxLength(1000)])
                ->action(fn (NotaDinas $record, array $data) => $this->run(fn () => $record->reject(auth()->user(), $data['reason']), 'Nota Dinas ditolak.')),
            DeleteAction::make()->visible(fn (NotaDinas $record): bool => $record->isDraft()),
        ];
    }

    private function run(callable $step, string $success): void
    {
        try {
            $step();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            return;
        }

        Notification::make()->success()->title($success)->send();
        $this->redirect($this->getResource()::getUrl('edit', ['record' => $this->getRecord()]));
    }
}
