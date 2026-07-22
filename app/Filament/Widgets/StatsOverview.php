<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $today        = Carbon::today();
        $thisMonth    = Carbon::now()->startOfMonth();
        $lastMonth    = Carbon::now()->subMonth()->startOfMonth();
        $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

        // Total pendapatan bulan ini
        $revenueThisMonth = Transaction::whereBetween('created_at', [$thisMonth, now()])
            ->sum('total_amount');

        // Total pendapatan bulan lalu
        $revenueLastMonth = Transaction::whereBetween('created_at', [$lastMonth, $lastMonthEnd])
            ->sum('total_amount');

        // Transaksi hari ini
        $todayTransactions = Transaction::whereDate('created_at', $today)->count();

        // Transaksi kemarin
        $yesterdayTransactions = Transaction::whereDate('created_at', Carbon::yesterday())->count();

        // Total produk aktif
        $totalProducts = Product::where('stok', '>', 0)->count();

        // Produk stok hampir habis (stok < 10)
        $lowStock = Product::where('stok', '>', 0)->where('stok', '<', 10)->count();

        // Total semua transaksi
        $totalTransactions = Transaction::count();

        // Revenue trend (7 hari terakhir)
        $revenueTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $revenueTrend[] = Transaction::whereDate('created_at', Carbon::today()->subDays($i))
                ->sum('total_amount');
        }

        return [
            Stat::make('Pendapatan Bulan Ini', 'Rp ' . number_format($revenueThisMonth, 0, ',', '.'))
                ->description($revenueThisMonth >= $revenueLastMonth
                    ? '↑ Naik dari bulan lalu'
                    : '↓ Turun dari bulan lalu')
                ->descriptionIcon($revenueThisMonth >= $revenueLastMonth
                    ? 'heroicon-m-arrow-trending-up'
                    : 'heroicon-m-arrow-trending-down')
                ->color($revenueThisMonth >= $revenueLastMonth ? 'success' : 'danger')
                ->chart($revenueTrend),

            Stat::make('Transaksi Hari Ini', $todayTransactions . ' transaksi')
                ->description($todayTransactions >= $yesterdayTransactions
                    ? '↑ ' . $todayTransactions . ' vs ' . $yesterdayTransactions . ' kemarin'
                    : '↓ ' . $todayTransactions . ' vs ' . $yesterdayTransactions . ' kemarin')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color($todayTransactions >= $yesterdayTransactions ? 'success' : 'warning')
                ->chart(array_map(fn($d) =>
                    Transaction::whereDate('created_at', Carbon::today()->subDays($d))->count(),
                    range(6, 0)
                )),

            Stat::make('Total Transaksi', number_format($totalTransactions, 0, ',', '.'))
                ->description('Semua waktu')
                ->descriptionIcon('heroicon-m-rectangle-stack')
                ->color('info'),

            Stat::make('Produk Tersedia', $totalProducts . ' produk')
                ->description($lowStock > 0 ? $lowStock . ' produk hampir habis' : 'Semua stok aman')
                ->descriptionIcon($lowStock > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($lowStock > 0 ? 'warning' : 'success'),
        ];
    }
}
