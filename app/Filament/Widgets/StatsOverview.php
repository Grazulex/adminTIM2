<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Klanten', Customer::count())
                ->icon('heroicon-o-users')
                ->color('primary'),

            Stat::make('Open facturen', Invoice::where('status', Invoice::STATUS_OPEN)->count())
                ->icon('heroicon-o-document-text')
                ->color('warning'),

            Stat::make('Achterstallige facturen', Invoice::where('status', Invoice::STATUS_OPEN)
                ->where('term', '<', now())
                ->count())
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger'),

            Stat::make('Openstaand bedrag', number_format(
                Invoice::where('status', Invoice::STATUS_OPEN)->sum('total_with_discount'),
                2, ',', '.'
            ) . ' €')
                ->icon('heroicon-o-currency-euro')
                ->color('success'),
        ];
    }
}
