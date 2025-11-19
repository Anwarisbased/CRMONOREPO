<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use App\Services\ReferralService;
use Illuminate\Support\Str;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('User Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')->required(),
                        Forms\Components\TextInput::make('first_name')->required(),
                        Forms\Components\TextInput::make('last_name')->required(),
                        Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create'),
                        Forms\Components\Toggle::make('is_admin')->label('Is Administrator'),
                    ])->columns(2),
                
                Forms\Components\Section::make('Rewards Data')
                    ->schema([
                        Forms\Components\TextInput::make('points_balance')
                            ->label('Points Balance')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('lifetime_points')
                            ->label('Lifetime Points')
                            ->numeric()
                            ->default(0),
                        Forms\Components\Select::make('current_rank_key')
                            ->label('Current Rank')
                            ->options(\App\Models\Rank::all()->pluck('name', 'key')->toArray())
                            ->searchable(),
                        Forms\Components\TextInput::make('referral_code')
                            ->label('Referral Code')
                            ->helperText('Auto-generated for the user'),
                    ])->columns(2),
                
                // We will add Custom Fields here in the next step
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('meta._canna_points_balance')->label('Points')->sortable(),
                Tables\Columns\TextColumn::make('meta._canna_current_rank_key')->label('Rank')->sortable(),
                Tables\Columns\IconColumn::make('is_admin')->boolean(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_admin'),
                Tables\Filters\SelectFilter::make('meta._canna_current_rank_key')
                    ->label('Rank')
                    ->options(\App\Models\Rank::all()->pluck('key', 'key')->toArray()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function mutateFormDataBeforeCreate(array $data): array
    {
        // Transform form fields to meta structure for creation
        $meta = [
            '_canna_points_balance' => $data['points_balance'] ?? 0,
            '_canna_lifetime_points' => $data['lifetime_points'] ?? 0,
            '_canna_current_rank_key' => $data['current_rank_key'] ?? null,
            '_canna_referral_code' => $data['referral_code'] ?? null,
        ];
        
        $data['meta'] = $meta;
        
        // Remove the form fields as they're now in meta
        unset($data['points_balance'], $data['lifetime_points'], $data['current_rank_key'], $data['referral_code']);
        
        return $data;
    }
    
    public static function mutateFormDataBeforeSave(array $data): array
    {
        // Transform form fields to meta structure for saving
        $meta = [
            '_canna_points_balance' => $data['points_balance'] ?? 0,
            '_canna_lifetime_points' => $data['lifetime_points'] ?? 0,
            '_canna_current_rank_key' => $data['current_rank_key'] ?? null,
            '_canna_referral_code' => $data['referral_code'] ?? null,
        ];
        
        $data['meta'] = $meta;
        
        // Remove the form fields as they're now in meta
        unset($data['points_balance'], $data['lifetime_points'], $data['current_rank_key'], $data['referral_code']);
        
        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}