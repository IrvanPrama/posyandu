<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HasilResource\Pages;
use App\Filament\Resources\HasilResource\RelationManagers;
use App\Models\Hasil;
use App\Models\Remaja;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions\Action;
use Barryvdh\DomPDF\Facade\Pdf;

class HasilResource extends Resource
{

    protected static ?string $model = Hasil::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';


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
                Forms\Components\Select::make('nik')
                    ->label('NIK')
                        ->options(function () {
                            if (auth()->check() && auth()->user()->role === 0) {
                                // Role 0 → tampilkan semua remaja
                                return \App\Models\Remaja::pluck('nik', 'nik');
                            }

                            if (auth()->check()) {
                                // Selain role 0 → filter sesuai banjar user
                                return \App\Models\Remaja::where('banjar', auth()->user()->banjar)
                                    ->pluck('nik', 'nik');
                            }

                            return [];
                        })
                    ->searchable()
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set) {
                        $remaja = Remaja::where('nik', $state)->first();
                        if ($remaja) {
                            $set('id_remaja', $remaja->id);
                            $set('nama_remaja', $remaja->nama_remaja);
                            $set('banjar', $remaja->banjar);
                        }
                    })
                    ->required(),

                Forms\Components\TextInput::make('id_remaja')
                    ->required()
                    ->disabled()
                    ->dehydrated(true),

                Forms\Components\TextInput::make('nama_remaja')
                    ->label('Nama Remaja')
                    ->required()
                    ->disabled()
                    ->dehydrated(true),
                
                Forms\Components\TextInput::make('banjar')
                    ->label('Banjar')
                    ->required()
                    ->disabled()
                    ->dehydrated(true),

                Forms\Components\DatePicker::make('tgl_posyandu')
                ->label('Tanggal Posyandu')
                    ->required(),
                Forms\Components\TextInput::make('bb')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('tb')
                    ->label('Tinggi Badan (cm)')
                    ->required()
                    ->numeric()
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set, $get) {
                        $m = ($state ?? 0) / 100; // konversi cm ke meter
                        $imt = ($get('bb') ?? 0) / ($m * $m);
                        $set('imt', $imt);

                        // hitung ulang total semua item
                        $items = $get('../../items'); // ambil semua item repeater
                        $grandIMT = collect($items)->sum('imt');
                        $set('../../imt', $grandIMT);
                    }),
                Forms\Components\TextInput::make('ttd')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('lila')
                    ->required(),
                Forms\Components\TextInput::make('lp')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('imt')
                    ->required()
                    ->maxLength(255),
               
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id_remaja')
                    ->numeric()
                    ->searchable(),
                Tables\Columns\TextColumn::make('banjar')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tgl_posyandu')
                ->label('Tanggal Posyandu')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nik')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_remaja')
                    ->searchable(),
                Tables\Columns\TextColumn::make('bb')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tb')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('ttd')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('lila')
                    ->searchable(),
                Tables\Columns\TextColumn::make('lp')
                    ->searchable(),
                Tables\Columns\TextColumn::make('imt')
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
                Tables\Filters\Filter::make('tgl_posyandu')
                    ->form([
                        Forms\Components\DatePicker::make('tgl_posyandu'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['tgl_posyandu']) {
                            $query->whereDate('tgl_posyandu', $data['tgl_posyandu']);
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
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->headerActions([
                 Action::make('exportPdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function ($livewire) {
                        // Ambil data dari query tabel (ikut filter & search aktif)
                        $records = $livewire->getFilteredTableQuery()->get();

                        // Render PDF dari view
                        $pdf = Pdf::loadView('exports.hasil-posyandu', ['records' => $records]);

                        // Download file
                        return response()->streamDownload(function () use ($pdf) {
                            echo $pdf->output();
                        }, 'hasil-posyandu-.pdf');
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
            'index' => Pages\ListHasils::route('/'),
            'create' => Pages\CreateHasil::route('/create'),
            'edit' => Pages\EditHasil::route('/{record}/edit'),
        ];
    }
}