<?php
/* 
Generate Surat dari Tabel Surat dalam bentuk PDF menggunakan DOMPDF di Laravel dengan Filament.
1. Install the DOMPDF package via Composer:
   composer require barryvdh/laravel-dompdf
2. Create a controller to handle PDF generation:
   php artisan make:controller SuratPdfController
3. In the SuratPdfController, implement the logic to fetch the surat data and generate the PDF.
4. Create a Blade view for the PDF layout.
5. Add a route to access the PDF generation functionality. 
*/

namespace App\Filament\Resources;

use App\Filament\Resources\SuratResource\Pages;
use App\Filament\Resources\SuratResource\RelationManagers;
use App\Models\Surat;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\URL;

class SuratResource extends Resource
{
    protected static ?string $model = Surat::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make([
                        Forms\Components\TextInput::make('nomor_1')
                        ->label('Nomor Surat')
                        ->required(),
                        Forms\Components\TextInput::make('nomor_2')
                        ->label('')
                        ->required(),
                        Forms\Components\TextInput::make('nomor_3')
                        ->label('')
                        ->required(),
                        Forms\Components\TextInput::make('nomor_4')
                        ->label('')
                        ->required(),
                        Forms\Components\TextInput::make('nomor_5')
                        ->label('')
                        ->required(),
                ])
                ->columns(5)
                ->extraAttributes(['class' => 'flex items-center gap-2 w-full']),

                Forms\Components\TextInput::make('nama_pihak2')
                    ->maxLength(255)
                    ->hidden(fn () => ! auth()->check() || auth()->user()->role !== 0) // hidden kecuali admin (role=0)
                    ->disabled(fn () => ! auth()->check() || auth()->user()->role !== 0) // disabled kecuali admin (role=0)
                    ->required(fn () => auth()->check() && auth()->user()->role === 0)
                    ,

                Forms\Components\TextInput::make('banjar')
                    ->maxLength(255)
                    ->hidden(fn () => ! auth()->check() || auth()->user()->role !== 0) // hidden kecuali admin (role=0)
                    ->disabled(fn () => ! auth()->check() || auth()->user()->role !== 0) // disabled kecuali admin (role=0)
                    ->required(fn () => auth()->check() && auth()->user()->role === 0)
                    ,

                Forms\Components\TextInput::make('keterangan')  
                    ->maxLength(255)
                    ->hidden(fn () => ! auth()->check() || auth()->user()->role !== 0) // hidden kecuali admin (role=0)
                    ->disabled(fn () => ! auth()->check() || auth()->user()->role !== 0) // disabled kecuali admin (role=0)
                    ->required(fn () => auth()->check() && auth()->user()->role === 0)
                    ,

                Forms\Components\DatePicker::make('tgl')
                    ->hidden(fn () => ! auth()->check() || auth()->user()->role !== 1) // hidden kecuali admin (role=0)
                    ->disabled(fn () => ! auth()->check() || auth()->user()->role !== 1) // disabled kecuali admin (role=0)
                    ->required(fn () => auth()->check() && auth()->user()->role === 1)
                    , // wajib hanya kalau admin,
                Forms\Components\TimePicker::make('waktu')
                    ->hidden(fn () => ! auth()->check() || auth()->user()->role !== 1) // hidden kecuali admin (role=0)
                    ->disabled(fn () => ! auth()->check() || auth()->user()->role !== 1) // disabled kecuali admin (role=0)
                    ->required(fn () => auth()->check() && auth()->user()->role === 1) // wajib hanya kalau admin
                    ->seconds(false)
        ,
                Forms\Components\TextInput::make('petugas')
                    ->required()
                    ->maxLength(255)
                    ->hidden(fn () => ! auth()->check() || auth()->user()->role !== 1) // hidden kecuali admin (role=0)
                    ->disabled(fn () => ! auth()->check() || auth()->user()->role !== 1) // disabled kecuali admin (role=0)
                    ->required(fn () => auth()->check() && auth()->user()->role === 1), // wajib hanya kalau admin
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nomor_1')
                    ->label('Nomor')
                    ->getStateUsing(fn ($record) => implode('/', [
                        $record->nomor_1,
                        $record->nomor_2,
                        $record->nomor_3,
                        $record->nomor_4,
                        $record->nomor_5,
                    ]))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_pihak2')
                    ->searchable(),
                Tables\Columns\TextColumn::make('banjar')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl')
                    ->searchable(),
                Tables\Columns\TextColumn::make('waktu')
                    ->searchable(),
                Tables\Columns\TextColumn::make('petugas')
                    ->searchable(),
                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Action::make('generate_pdf')
                    ->label('Generate PDF')
                    ->icon('heroicon-o-document')
                    ->url(fn ($record) => route('surat.pdf', $record->id))
                    ->openUrlInNewTab(),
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
            'index' => Pages\ListSurats::route('/'),
            'create' => Pages\CreateSurat::route('/create'),
            'edit' => Pages\EditSurat::route('/{record}/edit'),
        ];
    }
}
