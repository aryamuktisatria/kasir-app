<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('nama_produk')
                    ->required()
                    ->maxLength(255),
                TextInput::make('kode_produk')
                    ->required()
                    ->unique(ignoreRecord: true) // Perbaikan ada di baris ini
                    ->maxLength(255),
                TextInput::make('harga_beli')
                    ->required()
                    ->numeric()
                    ->prefix('Rp'),
                TextInput::make('harga_jual')
                    ->required()
                    ->numeric()
                    ->prefix('Rp'),
                TextInput::make('stok')
                    ->required()
                    ->numeric(),
                Textarea::make('deskripsi')
                    ->maxLength(65535)
                    ->nullable()
                    ->columnSpanFull(),
                Select::make('kategori')
                    ->options([
                        'makanan' => 'Makanan',
                        'minuman' => 'Minuman',
                        'snack' => 'Snack',
                    ])
                    ->required(),
                FileUpload::make('foto_produk')
                    ->nullable()
                    ->disk('public'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_produk')
                    ->searchable(),
                TextColumn::make('kode_produk')
                    ->searchable(),
                TextColumn::make('harga_beli')
                    ->numeric()
                    ->sortable()
                    ->money('IDR'),
                TextColumn::make('harga_jual')
                    ->numeric()
                    ->sortable()
                    ->money('IDR'),
                TextColumn::make('stok')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('kategori')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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

    public static function getRelations(): array
    {
        return [
            //
        ];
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