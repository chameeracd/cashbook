<?php

namespace App\Orchid\Layouts;

use App\Models\CashTransaction;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\DateTimeSplit;
use Orchid\Screen\Layouts\Table;
use Orchid\Screen\TD;

class TransactionListLayout extends Table
{
    /**
     * Data source.
     *
     * The name of the key to fetch it from the query.
     * The results of which will be elements of the table.
     *
     * @var string
     */
    protected $target = 'transactions';

    /**
     * Get the table cells to be displayed.
     *
     * @return TD[]
     */
    protected function columns(): iterable
    {
        return [
            TD::make('category.name',  'Category')
                ->width('200')
                ->cantHide(),
            TD::make('type')
                ->sort()
                ->render(function ($model) {
                    $class = match ($model->type) {
                        'in'  => 'bg-success',
                        'out' => 'bg-danger',
                        default   => 'bg-secondary',
                    };

                    return "<span class=\"text-uppercase badge {$class}\">" . e($model->type) . '</span>';
                })
                ->cantHide(),
            TD::make('description')->cantHide(),
            TD::make('amount', 'IN')
                ->render(function ($model) {
                    if ($model->type === 'in') {
                        return $model->amount;
                    }
                })
                ->cantHide(),
            TD::make('amount', 'OUT')
                ->render(function ($model) {
                    if ($model->type === 'out') {
                        return $model->amount;
                    }
                })
                ->cantHide(),
            TD::make('created_at', 'Created')
                ->usingComponent(DateTimeSplit::class)
                ->sort()
                ->cantHide(),
            TD::make(__('Actions'))
                ->align(TD::ALIGN_CENTER)
                ->width('100px')
                ->render(fn(CashTransaction $txn) => DropDown::make()
                    ->icon('bs.three-dots-vertical')
                    ->list([
                        ModalToggle::make(__('Edit'))
                            ->icon('pencil')
                            ->modal('editTransactionModal')
                            ->modalTitle("Edit {$txn->category}")
                            ->method('updateTransaction')
                            ->asyncParameters([
                                'txn' => $txn->id,
                            ]),
                        Button::make(__('Delete'))
                            ->icon('bs.trash3')
                            ->confirm(__('Are you sure you want to delete this record?'))
                            ->method('deleteTransaction', [
                                'id' => $txn->id,
                            ]),
                    ]))
                ->cantHide(),
        ];
    }

    public function total(): array
    {
        return [
            TD::make('total')
                ->align(TD::ALIGN_RIGHT)
                ->colspan(3)
                ->render(fn() => 'Total:'),

            TD::make('total_in')
                ->align(TD::ALIGN_LEFT),

            TD::make('total_out')
                ->align(TD::ALIGN_LEFT),
        ];
    }
}
