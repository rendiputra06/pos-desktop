<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Filament\Tables\Actions\Action;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Product Information')
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, Forms\Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        Forms\Components\TextInput::make('slug')
                            ->disabled()
                            ->dehydrated()
                            ->required()
                            ->unique(Product::class, 'slug', ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->maxLength(65535)
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('image')
                            ->image()
                            ->directory('products'),
                    ])->columns(2),

                Forms\Components\Section::make('Variants')
                    ->description('Manage product variants (e.g., Size, Color)')
                    ->schema([
                        Forms\Components\Repeater::make('variants')
                            ->relationship()
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->placeholder('e.g. Red / XL')
                                    ->required(),
                                Forms\Components\TextInput::make('sku')
                                    ->required()
                                    ->unique('product_variants', 'sku', ignoreRecord: true),
                                Forms\Components\TextInput::make('price')
                                    ->numeric()
                                    ->prefix('IDR')
                                    ->required(),
                                Forms\Components\TextInput::make('cost_price')
                                    ->numeric()
                                    ->prefix('IDR'),
                                Forms\Components\TextInput::make('stock')
                                    ->numeric()
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(false),
                            ])
                            ->columns(2)
                            ->defaultItems(1),
                    ]),

                Forms\Components\Section::make('Units')
                    ->description('Manage product units (e.g., Pcs, Box, Pack)')
                    ->schema([
                        Forms\Components\Repeater::make('units')
                            ->relationship()
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->placeholder('e.g. Box')
                                    ->required(),
                                Forms\Components\TextInput::make('conversion_factor')
                                    ->numeric()
                                    ->default(1)
                                    ->helperText('How many base units are in this unit?')
                                    ->required(),
                                Forms\Components\Toggle::make('is_base')
                                    ->label('Base Unit?')
                                    ->default(false),
                            ])
                            ->columns(3)
                            ->defaultItems(1),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image'),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('variants_count')
                    ->counts('variants')
                    ->label('Variants'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Action::make('printBarcode')
                    ->label('Barcode')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->form([
                        Forms\Components\Select::make('variant_id')
                            ->label('Select Variant')
                            ->options(fn (Product $record) => $record->variants->pluck('name', 'id'))
                            ->required(),
                        Forms\Components\Select::make('size')
                            ->label('Barcode Size')
                            ->options([
                                'small_portrait' => 'Small Portrait (38x25mm)',
                                'medium_portrait' => 'Medium Portrait (50x35mm)',
                                'large_portrait' => 'Large Portrait (100x50mm)',
                                'square' => 'Square (40x40mm)',
                                'circle' => 'Circle (Round 40mm)',
                            ])
                            ->required(),
                    ])
                    ->action(function (Product $record, array $data) {
                        \Filament\Notifications\Notification::make()
                            ->title('Barcode Generation Requested')
                            ->body("Generating barcode for {$record->name} Variant ID {$data['variant_id']} in {$data['size']} format.")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
