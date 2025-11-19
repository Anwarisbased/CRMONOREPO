<?php

namespace App\Filament\Resources\CampaignResource\RelationManagers;

use App\Models\CampaignStep;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class CampaignStepRelationManager extends RelationManager
{
    protected static string $relationship = 'steps';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->maxLength(500),
                Forms\Components\TextInput::make('trigger_count_threshold')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->label('Trigger Count Threshold'),
                Forms\Components\TextInput::make('points_reward')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->label('Points Reward'),
                Forms\Components\Toggle::make('is_milestone')
                    ->label('Is Milestone'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title'),
                Tables\Columns\TextColumn::make('trigger_count_threshold')
                    ->label('Threshold'),
                Tables\Columns\TextColumn::make('points_reward')
                    ->label('Reward'),
                Tables\Columns\IconColumn::make('is_milestone')
                    ->boolean()
                    ->label('Milestone'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}