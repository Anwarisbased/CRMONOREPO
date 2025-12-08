<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RewardItemResource\Pages;
use App\Filament\Resources\RewardItemResource\RelationManagers;
use App\Models\RewardItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RewardItemResource extends Resource
{
    protected static ?string $model = \App\Models\RewardItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';
    
    protected static ?string $navigationLabel = 'Reward Items';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->required(),
                Forms\Components\TextInput::make('sku')->nullable(),
                Forms\Components\TextInput::make('pod_sku')->nullable()->label('POD SKU (Printful/Printify)'),
                Forms\Components\Textarea::make('description')->nullable()->columnSpanFull(),
                Forms\Components\TextInput::make('points_cost')->numeric()->required()->default(0)->label('Points Cost'),
                Forms\Components\TextInput::make('cost_basis_cents')->numeric()->nullable()->label('Cost Basis (Cents)'),
                Forms\Components\TextInput::make('required_rank')->nullable()->label('Required Rank (key/slug)'),
                Forms\Components\FileUpload::make('image_urls')
                    ->label('Reward Images')
                    ->disk(config('filesystems.default', 'public'))
                    ->directory('rewards')
                    ->visibility('public')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('sku')->searchable(),
                Tables\Columns\TextColumn::make('pod_sku')->searchable()->label('POD SKU'),
                Tables\Columns\TextColumn::make('points_cost')->sortable(),
                Tables\Columns\TextColumn::make('cost_basis_cents')->money('USD', divideBy: 100)->label('Cost Basis'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            // RelationManagers\ProductVariantRelationManager::class, // Commented out until refactored
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRewardItems::route('/'),
            'create' => Pages\CreateRewardItem::route('/create'),
            'edit' => Pages\EditRewardItem::route('/{record}/edit'),
        ];
    }
}
