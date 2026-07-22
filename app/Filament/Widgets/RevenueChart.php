<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class RevenueChart extends ChartWidget
{
    protected static ?string $heading = 'Pendapatan 7 Hari Terakhir';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    protected function getData(): array
    {
        $labels   = [];
        $revenues = [];
        $counts   = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[]   = $date->format('d M');
            $revenues[] = (float) Transaction::whereDate('created_at', $date)->sum('total_amount');
            $counts[]   = Transaction::whereDate('created_at', $date)->count();
        }

        return [
            'datasets' => [
                [
                    'label'                => 'Pendapatan (Rp)',
                    'data'                 => $revenues,
                    'borderColor'          => '#0284c7',
                    'backgroundColor'      => 'rgba(2,132,199,0.12)',
                    'fill'                 => true,
                    'tension'              => 0.4,
                    'pointBackgroundColor' => '#0284c7',
                    'pointRadius'          => 5,
                    'yAxisID'              => 'y',
                ],
                [
                    'label'                => 'Jumlah Transaksi',
                    'data'                 => $counts,
                    'borderColor'          => '#0ea5e9',
                    'backgroundColor'      => 'rgba(14,165,233,0.08)',
                    'fill'                 => false,
                    'tension'              => 0.4,
                    'pointBackgroundColor' => '#0ea5e9',
                    'pointRadius'          => 5,
                    'borderDash'           => [5, 5],
                    'yAxisID'              => 'y1',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => true, 'position' => 'top'],
            ],
            'scales' => [
                'y'  => [
                    'position' => 'left',
                    'ticks'    => [
                        'callback' => "function(v){ return 'Rp'+v.toLocaleString('id-ID'); }",
                    ],
                ],
                'y1' => [
                    'position' => 'right',
                    'grid'     => ['drawOnChartArea' => false],
                ],
            ],
        ];
    }
}
