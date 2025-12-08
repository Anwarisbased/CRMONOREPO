<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommercialGoodResource\Pages;
use App\Models\CommercialGood;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CommercialGoodResource extends Resource
{
    protected static ?string $model = CommercialGood::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';
    
    protected static ?string $navigationLabel = 'Commercial Goods';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->required(),
                Forms\Components\TextInput::make('sku')->required()->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('msrp_cents')
                    ->numeric()
                    ->required()
                    ->label('MSRP (Cents)')
                    ->helperText('e.g. 2500 for $25.00'),
                Forms\Components\TextInput::make('points_awarded')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->label('Points Awarded'),
                \Filament\Forms\Components\KeyValue::make('attributes')
                    ->label('Attributes')
                    ->keyLabel('Attribute Name')
                    ->valueLabel('Value')
                    ->helperText('e.g. Strain: Sativa, Effect: Uplifting'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('sku')->searchable(),
                Tables\Columns\TextColumn::make('msrp_cents')->money('USD', divideBy: 100)->label('MSRP'),
                Tables\Columns\TextColumn::make('points_awarded')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('generate_qr_batch')
                    ->label('Generate QR Batch')
                    ->icon('heroicon-o-qr-code')
                    ->form([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity')
                            ->numeric()
                            ->default(500)
                            ->required()
                            ->minValue(1)
                            ->maxValue(10000),
                    ])
                    ->action(function (array $data, CommercialGood $record) {
                        $quantity = (int) $data['quantity'];
                        $batchId = (string) \Illuminate\Support\Str::uuid();
                        $csvRows = [];
                        
                        // Header
                        $csvRows[] = ['QR_URL', 'CODE', 'SKU'];
                        
                        $now = now();
                        $tenantDomain = tenant('domains')->first()->domain ?? request()->getHost();
                        $baseUrl = "https://{$tenantDomain}/claim";
                        
                        $codesToInsert = [];
                        
                        for ($i = 0; $i < $quantity; $i++) {
                            // Generate unique code: CR-ABC-123
                            $random = strtoupper(\Illuminate\Support\Str::random(8)); 
                            // Add hyphens for readability if desired, or keep simple. 
                            // Let's do CR-{8chars} for now as per spec
                            $code = 'CR-' . $random;
                            
                            $codesToInsert[] = [
                                'code' => $code,
                                'commercial_good_id' => $record->id,
                                'sku' => $record->sku,
                                'batch_id' => $batchId,
                                'is_used' => false,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                            
                            $csvRows[] = [
                                "{$baseUrl}?code={$code}",
                                $code,
                                $record->sku
                            ];
                            
                            // Batch insert every 100 to avoid memory issues if quantity is huge
                            if (count($codesToInsert) >= 100) {
                                \Illuminate\Support\Facades\DB::table('reward_codes')->insert($codesToInsert);
                                $codesToInsert = [];
                            }
                        }
                        
                        // Insert remaining
                        if (!empty($codesToInsert)) {
                            \Illuminate\Support\Facades\DB::table('reward_codes')->insert($codesToInsert);
                        }
                        
                        // Stream download
                        return response()->streamDownload(function () use ($csvRows) {
                            $handle = fopen('php://output', 'w');
                            foreach ($csvRows as $row) {
                                fputcsv($handle, $row);
                            }
                            fclose($handle);
                        }, "qr_batch_{$record->sku}_{$batchId}.csv");
                    }),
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
            'index' => Pages\ListCommercialGoods::route('/'),
            'create' => Pages\CreateCommercialGood::route('/create'),
            'edit' => Pages\EditCommercialGood::route('/{record}/edit'),
        ];
    }
}
