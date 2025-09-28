<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Hasil;


class ChartOverview extends ChartWidget
{
        // Middleware untuk terlihat hanya oleh role 1 dan 3
    // public static function canView(): bool
    // {
    //     return auth()->check() && in_array(auth()->user()->role, [1, 2]);
    // }
    // protected static ?string $heading = 'Chart';


protected function getData(): array
{
    $query = Hasil::query();

    // Kalau bukan role 0 → filter berdasarkan banjar user
    if (auth()->check() && auth()->user()->role !== 0) {
        $query->where('banjar', auth()->user()->banjar);
    }

    // Contoh: hitung jumlah remaja berdasarkan kategori IMT
    $data = $query->select('imt')
        ->get()
        ->groupBy(function ($item) {
            if ($item->imt < 18.5) {
                return 'Kurus';
            } elseif ($item->imt < 25) {
                return 'Normal';
            } elseif ($item->imt < 30) {
                return 'Gemuk';
            }
            return 'Obesitas';
        })
        ->map(fn ($group) => $group->count());

    // Pastikan semua kategori ada meskipun kosong
    $labels = ['Kurus', 'Normal', 'Gemuk', 'Obesitas'];
    $dataset = [];
    foreach ($labels as $label) {
        $dataset[] = $data->get($label, 0);
    }

    return [
        'labels' => $labels,
        'datasets' => [
            [
                'label' => 'Jumlah Remaja' . (auth()->check() && auth()->user()->role !== 0 ? ' di Banjar ' . auth()->user()->banjar : ''),
                'data' => $dataset,
                'backgroundColor' => ['#f87171', '#34d399', '#fbbf24', '#60a5fa'],
            ],
        ],
    ];
}


    protected function getType(): string
    {
        return 'bar';
    }
}
