<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Services\ReferralService;
use Illuminate\Support\Facades\App;
use Filament\Notifications\Notification;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate_referral_code')
                ->label('Generate Referral Code (Manual)')
                ->action(function () {
                    $referralService = App::make(ReferralService::class);
                    $referralService->generateReferralCodeForUser($this->record);
                    Notification::make()
                        ->title('Referral code generated successfully!')
                        ->success()
                        ->send();
                    $this->record->refresh();
                })
                ->visible(fn () => empty($this->record->referral_code))
                ->requiresConfirmation()
                ->color('secondary'),
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}