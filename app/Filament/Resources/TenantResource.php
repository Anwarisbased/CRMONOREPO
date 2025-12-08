<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TenantResource\Pages;
use App\Models\Tenant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    
    protected static ?string $navigationLabel = 'Tenants';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('id')
                    ->label('Tenant ID')
                    ->disabled() // IDs usually handled by Tenancy package or system
                    ->required(),
                
                Forms\Components\TextInput::make('brand_name')
                    ->label('Brand Name')
                    ->required(),
                
                Forms\Components\Section::make('Brand Configuration')
                    ->statePath('brand_config')
                    ->schema([
                        Forms\Components\ColorPicker::make('primary_color')
                            ->label('Primary Color')
                            ->required(),
                            
                        Forms\Components\ColorPicker::make('secondary_color')
                            ->label('Secondary Color')
                            ->required(),
                            
                        Forms\Components\FileUpload::make('logo_url')
                            ->label('Logo')
                            ->disk('public')
                            ->directory('logos')
                            ->visibility('public')
                            ->image()
                            ->imageEditor(),
                            
                        Forms\Components\Select::make('font_family')
                            ->label('Font Family')
                            ->options([
                                'Inter' => 'Inter',
                                'Roboto' => 'Roboto',
                                'Montserrat' => 'Montserrat',
                                'Open Sans' => 'Open Sans',
                                'Lato' => 'Lato',
                            ])
                            ->default('Inter')
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('Tenant ID')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('brand_name')->label('Brand Name')->sortable()->searchable(),
                Tables\Columns\ColorColumn::make('brand_config.primary_color')->label('Primary'),
                Tables\Columns\ColorColumn::make('brand_config.secondary_color')->label('Secondary'),
                Tables\Columns\ImageColumn::make('brand_config.logo_url')->label('Logo')->disk('public'),
            ])
            ->filters([
                //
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

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
