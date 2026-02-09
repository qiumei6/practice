<?php

namespace App\Filament\Pages;

use App\Models\ProductTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ProductTransactionReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.pages.product-transaction-report';
    protected static ?string $navigationLabel = 'Generate Reports';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label('Generate PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->form([
                    DatePicker::make('from')
                        ->label('From Date')
                        ->required(),
                    DatePicker::make('until')
                        ->label('Until Date')
                        ->required()
                        ->afterOrEqual('from'),
                ])
                ->modalHeading('Generate Report')
                ->modalSubmitActionLabel('Download PDF')
                ->action(function (array $data) {
                    $from = Carbon::parse($data['from'])->startOfDay();
                    $until = Carbon::parse($data['until'])->endOfDay();

                    $records = ProductTransaction::whereBetween('created_at', [
                        $from,
                        $until,
                    ])->get();

                    if ($records->isEmpty()) {
                        Notification::make()
                            ->title('No Data Found')
                            ->warning()
                            ->send();

                        return;
                    }

                    $pdf = Pdf::loadView('pdf.product-transactions-report', [
                        'transactions' => $records,
                        'from' => $from,
                        'until' => $until,
                    ]);
                    return response()->streamDownload(
                        fn() => print ($pdf->output()),
                        "product-transactions-{$from->format('Y-m-d')}-{$until->format('Y-m-d')}.pdf"
                    );
                }),
        ];
    }
}
