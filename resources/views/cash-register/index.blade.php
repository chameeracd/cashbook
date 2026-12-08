@extends('platform::dashboard')

@section('title', __('Cash Register'))
@section('description', __('manage cash register'))

@section('navbar')
<div class="d-flex">
    <div>
        @if (!$activeSession)
        <button class="btn btn-success text-uppercase" data-bs-toggle="modal" data-bs-target="#openModel">{{ __('open')}}</button>
        @else
        <button class="btn btn-danger text-uppercase" data-bs-toggle="modal" data-bs-target="#closeModel">{{ __('close') }}</button>
        @endif
    </div>&nbsp;
    <div>
        <span class="badge {{ $activeSession ? 'bg-primary' : 'bg-secondary' }} fs-6">
            {{ $activeSession ? __('Register Open') : __('Register Closed') }}
        </span>
    </div>
</div>
@stop

@section('content')
<div class="text-center mt-5 mb-5">
    @if (!$activeSession)
    <!-- Open Modal -->
    <div class="modal fade" id="openModel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="bg-white rounded shadow-sm p-4 mb-3">
                    <form action="{{ route('cash.open') }}" method="POST">
                        @csrf

                        <div class="form-group mb-3">
                            <label for="opening_balance" class="form-label">{{ __('Opening Balance') }}</label>
                            <input
                                type="number"
                                step="0.01" min="0" placeholder="0.00"
                                value=""
                                name="opening_balance"
                                id="opening_balance"
                                class="form-control @error('opening_balance') is-invalid @enderror"
                                required>
                            @error('opening_balance')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary text-uppercase">
                            {{ __('ok') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @else
    <!-- Record Manual Cash In/Out Form -->
    <div class="bg-white p-5 rounded-lg shadow mb-8">
        <h3 class="text-lg font-semibold text-gray-800 mb-3">Record Txn</h3>
        <form action="{{ route('cash.transaction.store', $activeSession->id) }}" method="POST" class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-medium mb-1">Type</label>
                <select name="type" required class="p-2 border">
                    <option value="in">Cash In (+)</option>
                    <option value="out">Cash Out (-)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Amount</label>
                <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="w-full border-gray-300 rounded-md p-2 border text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Reason / Description</label>
                <input type="text" name="category" required placeholder="e.g., Office supplies, Change added" class="w-full border-gray-300 rounded-md p-2 border text-sm">
            </div>
            <div class="flex items-end">
                <label class="block text-xs font-medium text-gray-700 mb-1">&nbsp;</label>
                <button type="submit" class="btn btn-success text-uppercase">{{ __('Add') }}</button>
            </div>
        </form>
    </div>

    <!-- Transactions Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h3 class="text-lg font-semibold text-gray-800">Transaction Log</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    @forelse ($activeSession->transactions as $txn)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-500">{{ $txn->created_at->format('h:i A') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-800">{{ $txn->reference ?? 'MANUAL' }}</td>
                        <td class="px-6 py-4 text-gray-600">{{ $txn->description }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($txn->type === 'in')
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Cash In</span>
                            @else
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Cash Out</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right font-semibold {{ $txn->type === 'in' ? 'text-green-600' : 'text-red-600' }}">
                            {{ $txn->type === 'in' ? '+' : '-' }}${{ number_format($txn->amount, 2) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">No transactions recorded yet today.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <!-- Close Modal -->
    <div class="modal fade" id="closeModel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="bg-white rounded shadow-sm p-4 mb-3">
                    <!-- System Summary Breakdown -->
                    <div class="container">
                        <h3 class="text-sm font-semibold text-gray-700 uppercase mb-3">System Cash Summary</h3>
                        <div class="d-flex border-bottom py-2">
                            <div class="flex-fill px-2 text-start">Opening:</div>
                            <div class="flex-fill px-2 text-end">{{ number_format($activeSession->opening_balance, 2) }}</div>
                        </div>
                        <div class="d-flex border-bottom py-2">
                            <div class="flex-fill px-2 text-start">Total Cash In:</div>
                            <div class="flex-fill px-2 text-end text-success">+{{ number_format($activeSession->totalIn(), 2) }}</div>
                        </div>
                        <div class="d-flex border-bottom py-2">
                            <div class="flex-fill px-2 text-start">Total Cash Out:</div>
                            <div class="flex-fill px-2 text-end text-danger">-{{ number_format($activeSession->totalOut(), 2) }}</div>
                        </div>
                        <div class="d-flex border-bottom py-2">
                            <div class="flex-fill px-2 text-start">Expected Closing:</div>
                            <div class="flex-fill px-2 text-end">{{ number_format($activeSession->calculateExpectedBalance(), 2) }}</div>
                        </div>
                    </div>
                    <form action="{{ route('cash.close', $activeSession->id) }}" method="POST">
                        @csrf

                        <div class="row mb-3">
                            <label for="actual_closing_balance" class="col-sm-4 col-form-label">{{ __('Closing Balance') }}</label>
                            <div class="col-sm-8">
                                <input
                                    type="number"
                                    step="0.01" min="0" placeholder="0.00"
                                    value=""
                                    name="actual_closing_balance"
                                    id="actual_closing_balance"
                                    class="form-control @error('actual_closing_balance') is-invalid @enderror"
                                    required>
                                @error('actual_closing_balance')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <label for="closing_note" class="col-sm-4 col-form-label">{{ __('Closing Note') }}</label>
                            <div class="col-sm-8">
                                <textarea name="closing_note" class="form-control"></textarea>
                                @error('closing_note')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary text-uppercase">
                            {{ __('ok') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@stop