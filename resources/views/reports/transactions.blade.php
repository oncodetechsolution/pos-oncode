@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/transaction-statement.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-report.css') }}?v=1.0" media="print">
@endpush

@section('content')
<div class="screen-only">
    <div class="statement-container">
        <div class="statement-header">
            <h1 class="statement-title">Transaction Statement</h1>
            <div class="filter-bar">
                <form method="GET" action="{{ route('reports.transactions') }}" class="filter-group">
                    <input type="hidden" name="period" value="{{ $filters['period'] ?? 'daily' }}">
                    <label for="from_date">From:</label>
                    <input type="date" id="from_date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                    <label for="to_date" style="margin-left: 10px;">To:</label>
                    <input type="date" id="to_date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                    <button type="submit" class="btn" style="background-color: #34495e; color: white; padding: 7px 15px; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">Filter</button>
                    <a href="{{ route('reports.transactions', ['period' => $filters['period'] ?? 'daily']) }}" class="btn" style="background-color: #6c757d; color: white; padding: 7px 15px; border: none; border-radius: 5px; text-decoration: none;">Clear</a>
                </form>

                <form method="GET" action="{{ route('reports.transactions') }}" class="filter-group" style="margin-left: auto;">
                    <input type="hidden" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                    <input type="hidden" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                    <label for="period">View:</label>
                    <select name="period" id="period" onchange="this.form.submit()">
                        <option value="daily" {{ ($filters['period'] ?? 'daily') == 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="weekly" {{ ($filters['period'] ?? '') == 'weekly' ? 'selected' : '' }}>Weekly</option>
                        <option value="monthly" {{ ($filters['period'] ?? '') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                    </select>
                </form>
            </div>
        </div>

        <table class="statement-table">
            <thead>
                <tr>
                    <th style="width: 15%;">Reference</th>
                    <th>Description</th>
                    <th class="amount-col" style="width: 15%;">Dues</th>
                    <th class="amount-col" style="width: 15%;">Debit</th>
                    <th class="amount-col" style="width: 15%;">Credit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reportData as $periodLabel => $periodData)
                    <tr class="period-header">
                        <td colspan="5">
                            @if ($period === 'daily')
                                {{ \Carbon\Carbon::parse($periodLabel)->format('l, F j, Y') }}
                            @else
                                {{ $periodLabel }}
                            @endif
                        </td>
                    </tr>
                    
                    <tr class="balance-row">
                        <td colspan="4">Opening Balance</td>
                        <td class="amount-col">{{ number_format($periodData['opening_balance'], 2) }}</td>
                    </tr>

                    {{-- Fixed Transaction Type Rows --}}
                    <tr>
                        <td></td><td>Cash Sale</td>
                        <td class="amount-col">-</td><td class="amount-col">-</td>
                        <td class="amount-col">{{ $periodData['cash_sale']['credit'] > 0 ? number_format($periodData['cash_sale']['credit'], 2) : '-' }}</td>
                    </tr>
                    <tr>
                        <td></td><td>Credit Sale</td>
                        <td class="amount-col">{{ $periodData['credit_sale']['dues'] > 0 ? number_format($periodData['credit_sale']['dues'], 2) : '-' }}</td>
                        <td class="amount-col">-</td><td class="amount-col">-</td>
                    </tr>
                    <tr>
                        <td></td><td>Cash Purchase</td>
                        <td class="amount-col">-</td>
                        <td class="amount-col">{{ $periodData['cash_purchase']['debit'] > 0 ? number_format($periodData['cash_purchase']['debit'], 2) : '-' }}</td>
                        <td class="amount-col">-</td>
                    </tr>
                    <tr>
                        <td></td><td>Credit Purchase</td>
                        <td class="amount-col">{{ $periodData['credit_purchase']['dues'] != 0 ? number_format($periodData['credit_purchase']['dues'], 2) : '-' }}</td>
                        <td class="amount-col">-</td><td class="amount-col">-</td>
                    </tr>
                    <tr>
                        <td></td><td>Expenses</td>
                        <td class="amount-col">{{ $periodData['expense']['dues'] != 0 ? number_format($periodData['expense']['dues'], 2) : '-' }}</td>
                        <td class="amount-col">{{ $periodData['expense']['debit'] > 0 ? number_format($periodData['expense']['debit'], 2) : '-' }}</td>
                        <td class="amount-col">-</td>
                    </tr>

                    @php
                        // Calculate totals from the pre-calculated data
                        $totalDues = $periodData['credit_sale']['dues'] + $periodData['credit_purchase']['dues'] + $periodData['expense']['dues'];
                        $totalDebit = $periodData['cash_purchase']['debit'] + $periodData['expense']['debit'];
                        $totalCredit = $periodData['cash_sale']['credit'];
                        $netTotal = $totalCredit - $totalDebit;
                    @endphp

                    {{-- Summary Rows --}}
                    <tr class="summary-row">
                        <td colspan="2"><strong>Period Total</strong></td>
                        <td class="amount-col"><strong>{{ number_format($totalDues, 2) }}</strong></td>
                        <td class="amount-col"><strong>{{ number_format($totalDebit, 2) }}</strong></td>
                        <td class="amount-col"><strong>{{ number_format($totalCredit, 2) }}</strong></td>
                    </tr>
                    <tr class="summary-row"><td colspan="4">Net Total (Credit - Debit)</td><td class="amount-col">{{ number_format($netTotal, 2) }}</td></tr>
                    <tr class="balance-row"><td colspan="4"><strong>Closing Balance</strong></td><td class="amount-col"><strong>{{ number_format($periodData['closing_balance'], 2) }}</strong></td></tr>

                @empty
                    <tr><td colspan="5" style="text-align: center; padding: 30px;">No transactions found for the selected period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="report-actions">
       {{-- <a href="#" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print" onclick="window.print(); return false;"><i class="fas fa-print"></i></a>--}}

        {{-- START: CORRECTED CSV BUTTON LINK --}}
        <a href="{{ route('reports.transactions.export', request()->query()) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        {{-- END: CORRECTED CSV BUTTON LINK --}}
        <a href="#" class="action-btn print" title="Print"><i class="fas fa-print"></i></a>

    </div>
</div>
{{-- =============================================================== --}}
    {{-- 2. PRINT-ONLY VIEW --}}
    {{-- =============================================================== --}}
    <div class="print-only">
        {{-- This uses the self-sufficient print header --}}
        @include('partials._print-header', ['title' => 'Transaction Statement', 'filters' => $filters])
        
        {{-- ✅ NEW: The entire table structure is duplicated here for the print view --}}
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 15%;">Reference</th>
                    <th>Description</th>
                    <th class="amount-col" style="width: 15%;">Dues</th>
                    <th class="amount-col" style="width: 15%;">Debit</th>
                    <th class="amount-col" style="width: 15%;">Credit</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reportData as $periodLabel => $periodData)
                    <tr class="period-header">
                        <td colspan="5">
                            @if ($period === 'daily')
                                {{ \Carbon\Carbon::parse($periodLabel)->format('l, F j, Y') }}
                            @else
                                {{ $periodLabel }}
                            @endif
                        </td>
                    </tr>
                    
                    <tr class="balance-row">
                        <td colspan="4">Opening Balance</td>
                        <td class="amount-col">{{ number_format($periodData['opening_balance'], 2) }}</td>
                    </tr>

                    <tr>
                        <td></td><td>Cash Sale</td>
                        <td class="amount-col">-</td><td class="amount-col">-</td>
                        <td class="amount-col">{{ $periodData['cash_sale']['credit'] > 0 ? number_format($periodData['cash_sale']['credit'], 2) : '-' }}</td>
                    </tr>
                    <tr>
                        <td></td><td>Credit Sale</td>
                        <td class="amount-col">{{ $periodData['credit_sale']['dues'] > 0 ? number_format($periodData['credit_sale']['dues'], 2) : '-' }}</td>
                        <td class="amount-col">-</td><td class="amount-col">-</td>
                    </tr>
                    <tr>
                        <td></td><td>Cash Purchase</td>
                        <td class="amount-col">-</td>
                        <td class="amount-col">{{ $periodData['cash_purchase']['debit'] > 0 ? number_format($periodData['cash_purchase']['debit'], 2) : '-' }}</td>
                        <td class="amount-col">-</td>
                    </tr>
                    <tr>
                        <td></td><td>Credit Purchase</td>
                        <td class="amount-col">{{ $periodData['credit_purchase']['dues'] != 0 ? number_format($periodData['credit_purchase']['dues'], 2) : '-' }}</td>
                        <td class="amount-col">-</td><td class="amount-col">-</td>
                    </tr>
                    <tr>
                        <td></td><td>Expenses</td>
                        <td class="amount-col">{{ $periodData['expense']['dues'] != 0 ? number_format($periodData['expense']['dues'], 2) : '-' }}</td>
                        <td class="amount-col">{{ $periodData['expense']['debit'] > 0 ? number_format($periodData['expense']['debit'], 2) : '-' }}</td>
                        <td class="amount-col">-</td>
                    </tr>

                    @php
                        $totalDues = $periodData['credit_sale']['dues'] + $periodData['credit_purchase']['dues'] + $periodData['expense']['dues'];
                        $totalDebit = $periodData['cash_purchase']['debit'] + $periodData['expense']['debit'];
                        $totalCredit = $periodData['cash_sale']['credit'];
                        $netTotal = $totalCredit - $totalDebit;
                    @endphp

                    <tr class="summary-row">
                        <td colspan="2"><strong>Period Total</strong></td>
                        <td class="amount-col"><strong>{{ number_format($totalDues, 2) }}</strong></td>
                        <td class="amount-col"><strong>{{ number_format($totalDebit, 2) }}</strong></td>
                        <td class="amount-col"><strong>{{ number_format($totalCredit, 2) }}</strong></td>
                    </tr>
                    <tr class="summary-row"><td colspan="4">Net Total (Credit - Debit)</td><td class="amount-col">{{ number_format($netTotal, 2) }}</td></tr>
                    <tr class="balance-row"><td colspan="4"><strong>Closing Balance</strong></td><td class="amount-col"><strong>{{ number_format($periodData['closing_balance'], 2) }}</strong></td></tr>

                @empty
                    <tr><td colspan="5" style="text-align: center; padding: 30px;">No transactions found for the selected period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection