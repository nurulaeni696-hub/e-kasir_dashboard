<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Carbon;

class LatestTransactions extends BaseWidget
{
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $heading = 'Transaksi Terbaru';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Transaction::latest()->limit(8)
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('No.')
                    ->formatStateUsing(fn($state) => '#' . str_pad($state, 5, '0', STR_PAD_LEFT))
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn($state) => $state === 'Self-checkout' ? 'warning' : 'success')
                    ->default('Kasir'),

                Tables\Columns\TextColumn::make('items_count')
                    ->label('Item')
                    ->counts('items')
                    ->suffix(' item')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->weight('bold')
                    ->color('success'),

                Tables\Columns\TextColumn::make('pembayaran')
                    ->label('Bayar')
                    ->badge()
                    ->color(fn($state) => match(strtolower($state ?? '')) {
                        'cash'  => 'success',
                        'qris'  => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn($state) => strtoupper($state ?? 'CASH')),
            ])
            ->paginated(false);
    }
}
