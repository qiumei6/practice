<?php

namespace App\Filament\Pages;

use App\Models\ProductTransaction;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ExcelReports extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Transaction Excel Report';
    protected static string $view = 'filament.pages.excel-reports';

    public ?string $from = null;
    public ?string $until = null;
    public ?bool $is_paid = null;

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('from')
                ->label('From Date')
                ->required(),

            Forms\Components\DatePicker::make('until')
                ->label('Until Date')
                ->required(),

            Forms\Components\Select::make('is_paid')
                ->label('Payment Status')
                ->options([
                    1 => 'PAID',
                    0 => 'PENDING',
                ])
                ->nullable(),
        ])->columns(3);
    }

    // Action untuk download Excel
protected function getActions(): array
{
    return [
        ExportAction::make('exportExcel')
            ->label('Export Excel')
            ->exports([
                ExcelExport::make()
                    ->fromModel(ProductTransaction::class)
                    ->modifyQueryUsing(fn($query) => $query
                        ->when($this->from, fn($q) => $q->whereDate('created_at', '>=', $this->from))
                        ->when($this->until, fn($q) => $q->whereDate('created_at', '<=', $this->until))
                        ->when(!is_null($this->is_paid), fn($q) => $q->where('is_paid', $this->is_paid))
                    )
                    ->withColumns([
                        Column::make('booking_trx_id')->heading('TRX ID'),
                        Column::make('name')->heading('Customer'),
                        Column::make('email'),
                        Column::make('quantity'),
                        Column::make('grand_total_amount')->heading('Total'),
                        Column::make('is_paid')->heading('Status')
                            ->formatStateUsing(fn($state) => $state ? 'PAID' : 'PENDING'),
                        Column::make('created_at')->heading('Created At'),
                    ])
                    ->withFilename('transaction-report-' . now()->format('Y-m-d') . '.xlsx')
            ]),
    ];
}



}
