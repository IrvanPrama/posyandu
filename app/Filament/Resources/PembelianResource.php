<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PembelianResource\Pages;
use App\Filament\Resources\PembelianResource\RelationManagers;
use App\Models\Pembelian;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Pxlrbt\FilamentExcel\Actions\ExportAction;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Tables\Actions\Action;

class PembelianResource extends Resource
{
    protected static ?string $model = Pembelian::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Pembelian PMT';
    protected static ?string $pluralLabel = 'Pembelian PMT';
    protected static ?string $label = 'Pembelian'; 

    // Query untuk list data sesuai banjar user login
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // Jika user login role = 0 (admin), tampilkan semua
        if (auth()->check() && auth()->user()->role === 0) {
            return $query;
        }

        // Selain role 0 → filter berdasarkan banjar user
        if (auth()->check()) {
            return $query->where('banjar', auth()->user()->banjar);
        }

        // Default kalau tidak login (harusnya nggak terjadi di Filament)
        return $query->whereRaw('1=0');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('banjar')
                ->default(function () {
                    if (auth()->check()) {
                        return auth()->user()->banjar;
                    }
                    return '';
                })
                ->readonly()
                    ->required(),
                Forms\Components\DatePicker::make('waktu_posyandu')
                    ->label('Tanggal Posyandu')
                    ->required(),
                Forms\Components\TextInput::make('nama_barang')
                ->label('Nama barang')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('qty')
                    ->label('Qty')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('satuan')
                ->label('Satuan')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('harga')
                    ->label('Harga')
                    ->required()
                    ->numeric()
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set, $get) {
                        $subtotal = ($get('qty') ?? 0) * ($state ?? 0);
                        $set('total', $subtotal);

                        // hitung ulang total semua item
                        $items = $get('../../items'); // ambil semua item repeater
                        $grandTotal = collect($items)->sum('total');
                        $set('../../total', $grandTotal);
                    }),
                Forms\Components\TextInput::make('total')
                    ->label('Total')
                    ->required()
                    ->numeric(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('banjar')
                    ->searchable(),
                Tables\Columns\TextColumn::make('waktu_posyandu')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_barang')
                ->label('Nama Barang')
                    ->searchable(),
                Tables\Columns\TextColumn::make('qty')
                ->label('Qty')
                    ->searchable(),
                Tables\Columns\TextColumn::make('satuan')
                ->label('Satuan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('harga')
                ->label('Harga')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total')
                ->label('Total')
                    ->numeric()
                    ->sortable(),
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
               Tables\Filters\Filter::make('waktu_posyandu')
                    ->form([
                        Forms\Components\DatePicker::make('waktu_posyandu'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['waktu_posyandu']) {
                            $query->whereDate('waktu_posyandu', $data['waktu_posyandu']);
                        }
                    }),

                Tables\Filters\SelectFilter::make('banjar')
                    ->label('Banjar')
                    ->options(
                        \App\Models\Banjar::query()
                            ->pluck('nama_banjar', 'nama_banjar')
                            ->toArray()
                    )
                    ->query(function (Builder $query, array $data) {
                        if ($data['value']) {
                            $query->where('banjar', $data['value']);
                        }
                    }),
            ])

            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->headerActions([
                 Action::make('exportPdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function ($livewire) {
                        // Ambil data dari query tabel (ikut filter & search aktif)
                        $records = $livewire->getFilteredTableQuery()->get();

                        // Render PDF dari view
                        $pdf = Pdf::loadView('exports.pembelians', ['records' => $records]);

                        // Download file
                        return response()->streamDownload(function () use ($pdf) {
                            echo $pdf->output();
                        }, 'pembelian-pmt.pdf');
                    }),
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
            'index' => Pages\ListPembelians::route('/'),
            'create' => Pages\CreatePembelian::route('/create'),
            'edit' => Pages\EditPembelian::route('/{record}/edit'),
        ];
    }
}
