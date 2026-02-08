<?php

namespace App\Filament\Pages;

use App\Models\ProductTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Carbon;

class TransactionReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Transaction Report';
    protected static string $view = 'filament.pages.transaction-report';
    public ?string $start_date = null;
    public ?string $end_date = null;

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('start_date')->required(),
                DatePicker::make('end_date')->required(),
            ]);
    }

    public function generate()
    {
        $data = ProductTransaction::whereBetween('created_at', [
            Carbon::parse($this->start_date)->startOfDay(),
            Carbon::parse($this->end_date)->endOfDay(),
        ])->get();

        $pdf = Pdf::loadView('reports.transaction', compact('data'));

        return response()->streamDownload(
            fn() => print ($pdf->output()),
            'transaction-report.pdf'
        );
    }
}
