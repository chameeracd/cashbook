<?php

namespace App\Orchid\Screens\CashRegister;

use App\Models\CashRegister;
use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\Currency;
use Orchid\Screen\Screen;
use Orchid\Support\Color;
use Orchid\Support\Facades\Layout;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Components\Cells\DateTimeSplit;
use Orchid\Screen\TD;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Fields\Group;

class CashRegisterScreen extends Screen
{
    /**
     * @var CashRegister
     */
    public $existingOpen;

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        $cashRegister = CashRegister::where('user_id', Auth::id())->where('status', 'open')->first();

        return [
            'existingOpen'  => $cashRegister,
            'transactions' => $cashRegister->transactions()->paginate(),
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        $status = ($this->existingOpen?->exists) ? ' (OPENED)' : ' (CLOSED)';
        return __('Cash Register') . $status;
    }

    /**
     * The description is displayed on the user's screen under the heading
     */
    public function description(): ?string
    {
        if ($this->existingOpen?->exists) {
            return 'by: ' . $this->existingOpen->user->name . ' at: ' . $this->existingOpen->opened_at_formatted;
        } else {
            return __('Daily Txn');
        }
    }


    /**
     * The screen's action buttons.
     *
     * @return \Orchid\Screen\Action[]
     */
    public function commandBar(): iterable
    {
        return [
            ModalToggle::make(__('close'))
                ->class('btn text-uppercase')
                ->modal('closeRegisterModal')
                ->method('close')
                ->type(Color::ERROR)
                ->canSee($this->existingOpen instanceof CashRegister),

            ModalToggle::make(__('open'))
                ->class('btn text-uppercase')
                ->modal('openRegisterModal')
                ->method('open')
                ->type(Color::SUCCESS)
                ->canSee(is_null($this->existingOpen)),
        ];
    }

    // 1. OPEN CASH REGISTER
    public function open(Request $request)
    {
        $request->validate([
            'opening_balance' => 'required|numeric|min:0',
        ]);

        // Prevent opening multiple registers for the same user
        $existingOpen = CashRegister::where('user_id', Auth::id())
            ->where('status', 'open')
            ->first();

        if ($existingOpen) {
            return back()->withErrors(['error' => 'You already have an open cash register.']);
        }

        $register = CashRegister::create([
            'user_id'         => Auth::id(),
            'opening_balance' => $request->opening_balance,
            'opened_at'       => now(),
            'status'          => 'open',
        ]);

        return back()->with('success', 'Cash register opened successfully.');
    }

    // 2. RECORD DAILY TRANSACTION (Sale, Expense, Safe Drop, etc.)
    public function storeTransaction(Request $request)
    {
        $request->validate([
            'type'        => 'required|in:in,out',
            'category'    => 'required|string|max:50',
            'amount'      => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        CashTransaction::create([
            'cash_register_id' => $this->existingOpen?->id,
            'user_id'          => Auth::id(),
            'type'             => $request->type,
            'category'         => $request->category,
            'amount'           => $request->amount,
            'reference_id'     => $request->reference_id,
            'description'      => $request->description,
        ]);

        return back()->with('success', 'Transaction recorded.');
    }

    // 3. CLOSE CASH REGISTER (Z-Report)
    public function close(Request $request)
    {
        $request->validate([
            'actual_closing_balance' => 'required|numeric|min:0',
            'closing_notes'          => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            $register = CashRegister::where('user_id', Auth::id())
                ->where('status', 'open')
                ->lockForUpdate()
                ->firstOrFail();

            $expected = $register->calculateExpectedBalance();
            $actual   = (float) $request->actual_closing_balance;

            // Positive = Cash Over | Negative = Cash Short
            $difference = $actual - $expected;

            $register->update([
                'expected_closing_balance' => $expected,
                'actual_closing_balance'   => $actual,
                'difference'               => $difference,
                'closed_at'                => now(),
                'status'                   => 'closed',
                'closing_notes'            => $request->closing_notes,
            ]);

            return redirect()->route('cash.report', $register->id)
                ->with('success', 'Register closed successfully.');
        });
    }

    public function asyncGetTransaction(int $txn): array
    {
        return [
            'txn' => CashTransaction::findOrFail($txn),
        ];
    }

    public function updateTransaction(Request $request, $txn): void
    {
        $data = $request->validate([
            'txn.category' => ['required', 'string', 'max:255'],
            'txn.description' => ['string', 'max:255'],
        ]);

        $record = CashTransaction::findOrFail($txn);
        $record->update($data['txn']);
    }

    /**
     * The screen's layout elements.
     *
     * @return \Orchid\Screen\Layout[]|string[]
     */
    public function layout(): iterable
    {
        return [
            Layout::rows([
                Group::make([
                    ModalToggle::make('Expense')
                        ->class('btn btn-danger')
                        ->modal('expenseModal')
                        ->method('storeTransaction')
                        ->icon('bs.dash'),

                    ModalToggle::make('Income')
                        ->class('btn btn-success ms-auto')
                        ->modal('incomeModal')
                        ->method('storeTransaction')
                        ->icon('bs.plus'),
                ]),
            ]),

            Layout::table('transactions', [
                TD::make('category')
                    ->width('200'),
                TD::make('type')
                    ->sort()
                    ->render(function ($model) {
                        $class = match ($model->type) {
                            'in'  => 'bg-success',
                            'out' => 'bg-danger',
                            default   => 'bg-secondary',
                        };

                        return "<span class=\"text-uppercase badge {$class}\">" . e($model->type) . '</span>';
                    }),
                TD::make('description'),
                TD::make('amount', 'IN')
                    ->render(function ($model) {
                        if ($model->type === 'in') {
                            return $model->amount;
                        }
                    }),
                TD::make('amount', 'OUT')
                    ->render(function ($model) {
                        if ($model->type === 'out') {
                            return $model->amount;
                        }
                    }),
                TD::make('created_at', 'Created')
                    ->usingComponent(DateTimeSplit::class)
                    ->sort(),
                TD::make('Actions')
                    ->alignRight()
                    ->render(
                        fn($txn) => ModalToggle::make()
                            ->icon('pencil')
                            ->modal('editTransactionModal')
                            ->modalTitle("Edit {$txn->category}")
                            ->method('updateTransaction')
                            ->asyncParameters([
                                'txn' => $txn->id,
                            ])
                    ),
            ]),

            Layout::modal('editTransactionModal', [
                Layout::rows([
                    Input::make('txn.category')
                        ->title('Category')
                        ->required(),
                    Input::make('txn.description')
                        ->title('Description')
                        ->required(),
                ]),
            ])->async('asyncGetTransaction')
                ->applyButton('Save'),

            Layout::modal('openRegisterModal', Layout::rows([
                Input::make('opening_balance')
                    ->title('Opening Balance')
                    ->type('number')
                    ->step('0.01')
                    ->min('0')
                    ->placeholder('0.00')
                    ->help('opening balance for this cash register')
                    ->required(),
            ]))->title('Set opening amount'),

            Layout::modal('closeRegisterModal', Layout::rows([
                Input::make('actual_closing_balance')
                    ->title('Closing Balance')
                    ->type('number')
                    ->step('0.01')
                    ->min('0')
                    ->placeholder('0.00')
                    ->help('closing balance for this cash register')
                    ->required(),

                TextArea::make('closing_notes')->title('Closing Notes')
            ]))->title('Set closing amount'),

            Layout::modal('expenseModal', [
                Layout::rows([
                    Input::make('type')
                        ->type('hidden')
                        ->value('out'),
                    Input::make('category')
                        ->title('Category')
                        ->required(),
                    Input::make('description')
                        ->title('Description'),
                    Input::make('amount')
                        ->title('Amount')
                        ->type('number')
                        ->step('0.01')
                        ->min('0')
                        ->placeholder('0.00')
                        ->required(),
                ]),
            ])
                ->title('Add Expense')
                ->applyButton('Save'),


            Layout::modal('incomeModal', [
                Layout::rows([
                    Input::make('type')
                        ->type('hidden')
                        ->value('in'),
                    Input::make('category')
                        ->title('Category')
                        ->required(),
                    Input::make('description')
                        ->title('Description'),
                    Input::make('amount')
                        ->title('Amount')
                        ->type('number')
                        ->step('0.01')
                        ->min('0')
                        ->placeholder('0.00')
                        ->required(),
                ]),
            ])
                ->title('Add Income')
                ->applyButton('Save'),
        ];
    }
}
