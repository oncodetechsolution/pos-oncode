@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-report.css') }}?v=1.0" media="print">
@endpush

@section('content')
<div class="screen-only">
    <div class="report-container">
        <div class="report-header">
            <h1 class="report-title">Expense Report</h1>
            <div class="filter-bar">
                {{-- Date Range Form --}}
                <form method="GET" action="{{ route('reports.expenses') }}" class="filter-group">
                    <input type="hidden" name="period" value="{{ $filters['period'] ?? 'individual' }}">
                    <label for="from_date">From:</label>
                    <input type="date" id="from_date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                    <label for="to_date" style="margin-left: 10px;">To:</label>
                    <input type="date" id="to_date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                    <button type="submit" class="btn" style="background-color: #34495e; color: white; padding: 9px 15px; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">Filter Dates</button>
                    <a href="{{ route('reports.expenses', ['period' => $filters['period'] ?? 'individual']) }}" class="btn" style="background-color: #6c757d; color: white; padding: 9px 15px; border: none; border-radius: 5px; text-decoration: none; margin-left: 5px;">Clear Dates</a>
                </form>

                {{-- Period Grouping Form --}}
                <form method="GET" action="{{ route('reports.expenses') }}" class="filter-group" style="margin-left: auto;">
                    <input type="hidden" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
                    <input type="hidden" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
                    <label for="period">Group By:</label>
                    <select name="period" id="period" onchange="this.form.submit()">
                        <option value="individual" {{ ($filters['period'] ?? 'individual') == 'individual' ? 'selected' : '' }}>Individual</option>
                        <option value="daily" {{ ($filters['period'] ?? '') == 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="weekly" {{ ($filters['period'] ?? '') == 'weekly' ? 'selected' : '' }}>Weekly</option>
                        <option value="monthly" {{ ($filters['period'] ?? '') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                    </select>
                </form>
            </div>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th>{{ $period === 'individual' ? 'Date' : 'Date Period' }}</th>
                    <th>Description</th>
                    <th>Total Amount</th>
                    <th>Cash </th>
                    <th>Credit </th>
                </tr>
            </thead>
            <tbody>
                {{-- Summary Row with totals from the controller --}}
                <tr class="summary-row">
                    <td colspan="2"><strong>Total</strong></td>
                    <td><strong>{{ number_format($totals['amount'], 2) }}</strong></td>
                    <td><strong>{{ number_format($totals['cash'], 2) }}</strong></td>
                    <td><strong>{{ number_format($totals['credit'], 2) }}</strong></td>
                </tr>
                
                @forelse ($expenseRecords as $record)
                    @if ($period === 'individual')
                        {{-- INDIVIDUAL ROW DISPLAY --}}
                        <tr>
                            <td class="date-period-col">{{ \Carbon\Carbon::parse($record->expense_date)->format('Y-m-d') }}</td>
                            <td class="description-col">{{ $record->description }}</td>
                            <td>{{ number_format($record->amount, 2) }}</td>
                            <td>{{ $record->status == 'paid' ? number_format($record->amount, 2) : '0.00' }}</td>
                            <td>{{ $record->status == 'pending' ? number_format($record->amount, 2) : '0.00' }}</td>
                        </tr>
                    @else
                        {{-- GROUPED ROW DISPLAY --}}
                        <tr>
                            <td class="date-period-col">{{ $record->period_label }}</td>
                            <td class="description-col">{{ $record->description }}</td>
                            <td>{{ number_format($record->total_amount, 2) }}</td>
                            <td>{{ number_format($record->total_cash, 2) }}</td>
                            <td>{{ number_format($record->total_credit, 2) }}</td>
                        </tr>
                    @endif
                @empty
                <tr>
                    <td colspan="5" style="text-align: center;">No expense records found for the selected period.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="report-actions">
        {{--<a href="{{ route('reports.expenses.export', request()->query()) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print" onclick="window.print(); return false;"><i class="fas fa-print"></i></a>
   
        --}}
        <a href="{{ route('reports.expenses.export', request()->query()) }}" class="action-btn csv" title="Download as CSV"><i class="fas fa-file-excel"></i></a>
        <a href="#" class="action-btn print" title="Print"><i class="fas fa-print"></i></a>

    </div>
</div>
{{-- =============================================================== --}}
    {{-- 2. PRINT-ONLY VIEW --}}
    {{-- =============================================================== --}}
    <div class="print-only">
        @include('partials._print-header', ['title' => 'Expense Report', 'filters' => $filters])
        
        <table class="report-table">
            <thead>
                <tr>
                    <th>{{ $period === 'individual' ? 'Date' : 'Date Period' }}</th>
                    <th>Description</th>
                    <th>Total Amount</th>
                    <th>Cash</th>
                    <th>Credit</th>
                </tr>
            </thead>
            <tbody>
                <tr class="summary-row">
                    <td colspan="2"><strong>Total</strong></td>
                    <td><strong>{{ number_format($totals['amount'], 2) }}</strong></td>
                    <td><strong>{{ number_format($totals['cash'], 2) }}</strong></td>
                    <td><strong>{{ number_format($totals['credit'], 2) }}</strong></td>
                </tr>
                
                @forelse ($expenseRecords as $record)
                    @if ($period === 'individual')
                        <tr>
                            <td class="date-period-col">{{ \Carbon\Carbon::parse($record->expense_date)->format('Y-m-d') }}</td>
                            <td class="description-col">{{ $record->description }}</td>
                            <td>{{ number_format($record->amount, 2) }}</td>
                            <td>{{ $record->status == 'paid' ? number_format($record->amount, 2) : '0.00' }}</td>
                            <td>{{ $record->status == 'pending' ? number_format($record->amount, 2) : '0.00' }}</td>
                        </tr>
                    @else
                        <tr>
                            <td class="date-period-col">{{ $record->period_label }}</td>
                            <td class="description-col">{{ $record->description }}</td>
                            <td>{{ number_format($record->total_amount, 2) }}</td>
                            <td>{{ number_format($record->total_cash, 2) }}</td>
                            <td>{{ number_format($record->total_credit, 2) }}</td>
                        </tr>
                    @endif
                @empty
                <tr>
                    <td colspan="5" style="text-align: center;">No expense records found for the selected period.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection