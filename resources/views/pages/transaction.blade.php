@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/transaction.css') }}">
@endpush

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Transactions</h2>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Income</h6>
                            <!-- <h4 class="fw-bold">Rs 134000.00</h4> -->
                            <h4 class="fw-bold">{{ $currencySymbol }}  {{ number_format($dailyIncome * $currencyRate, 2) }}</h4>
                        </div>
                        <div style="padding:5px; background:#94F188; border-radius:10px">
                            <!-- <h5>+7.2%</h5> -->
                            @if ($incomeGrowth !== null)
                                <h5>{{ ($incomeGrowth > 0 ? '+' : '') . number_format($incomeGrowth, 1) }}%</h5>
                            @else
                                <h5>-</h5>
                            @endif
                        </div>
                    </div>
                    <p>Per day income</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Expenses</h6>
                            <!-- <h4 class="fw-bold">Rs 47800.00</h4> -->
                            <h4 class="fw-bold">{{ $currencySymbol }}  {{ number_format($dailyExpenses * $currencyRate, 2) }}</h4>
                        </div>
                        <div style="padding:5px; background:#FF0000; border-radius:10px">
                            <!-- <h5>+10.3%</h5> -->
                            @if ($expenseGrowth !== null)
                                <h5>{{ ($expenseGrowth > 0 ? '+' : '') . number_format($expenseGrowth, 1) }}%</h5>
                            @else
                                <h5>-</h5>
                            @endif
                        </div>
                    </div>
                    <p>Per day expense</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Net Balance</h6>
                            <!-- <h4 class="fw-bold">Rs 86200.00</h4> -->
                            <h4 class="fw-bold">{{ $currencySymbol }}  {{ number_format($dailyNet * $currencyRate, 2) }}</h4>
                        </div>
                        <div style="padding:5px; background:#CFE2FF; border-radius:10px">
                            <!-- <h5>+10.5%</h5> -->
                             @if ($netGrowth !== null)
                                <h5>{{ ($netGrowth > 0 ? '+' : '') . number_format($netGrowth, 1) }}%</h5>
                            @else
                                <h5>-</h5>
                            @endif
                        </div>
                    </div>
                    <p>Per day Net Balance</p>
                </div>
            </div>
        </div>
        
    </div>

    <!-- filters -->
    <form id="filterForm" class="border rounded px-3 py-3 mb-3 d-flex justify-content-between align-items-center flex-wrap">
        <div class="col-md-3 mb-2">
            <input type="text" id="searchInput" id="searchInput" class="form-control" placeholder="Search here...">
        </div>

        {{--<div class="col-md-2 mb-2">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0">
                    <i class="bi bi-funnel text-muted"></i>
                </span>
                <select id="statusFilter" class="form-select border-start-0">
                    <option value="">All</option>
                    <option value="Completed">Completed</option>
                    <option value="Pending">Pending</option>
                    <option value="Purchased">Purchased</option>
                    <option value="Failed">Failed</option>
                </select>
            </div>
        </div>--}}

        <div class="col-md-2"></div>

       {{-- <div class="col-md-4 mb-2">
            <div class="border rounded px-1 py-1 d-flex align-items-center">
                <label for="fromDate" class="form-label mb-0 fw-bold me-2">Date:</label>

                <div class="input-group me-2" w-100">
                    <input type="date" id="fromDate" class="form-control form-control-sm border-start-0">
                </div>

                <span class="mx-2">from</span>

                <div class="input-group" w-100">
                    <input type="date" id="toDate" class="form-control form-control-sm border-start-0">
                </div>
            </div>
        </div>--}}
                <div class="col-md-4 mb-2">
                    <div class="input-group">
                        <span class="input-group-text">Date:</span>
                        <input type="date" id="fromDate" class="form-control form-control-sm" placeholder="From">
                        <span class="input-group-text">to</span>
                        <input type="date" id="toDate" class="form-control form-control-sm" placeholder="To">
                    </div>
                </div>

</form>


    {{-- Transactions Table --}}
    <div class="table-responsive border rounded shadow-sm" style="min-height: 500px; overflow-y: auto;">
        <table class="table table-hover align-middle mb-0" id="transactionTable">
            <thead class="text-dark table-active fw-semibold border-bottom">
                <tr>
                    <th class="py-3">Reference ID</th>
                    <th class="py-3">Party</th>
                    <th class="py-3">Date</th>
                    <th class="py-3">Amount</th>
                    {{--<th class="py-3">Status</th>--}}
                    <th class="py-3">Action</th>
                </tr>
            </thead>

            <tbody id="transactionBody">
            @forelse($transactions as $transaction)
                <tr>
                    <td class="py-3 text-primary fw-medium">{{ $transaction['number'] }}</td>
                    <td>{{ $transaction['party'] }}</td>
                    <td>{{ \Carbon\Carbon::parse($transaction['date'])->format('Y-m-d') }}</td>
                    <td class="{{ $transaction['amount_type'] === 'income' ? 'text-success' : 'text-danger' }} fw-semibold">
                        {{ $transaction['amount_type'] === 'income' ? '+' : '-' }} {{ $currencySymbol }}  {{ number_format($transaction['amount'] * $currencyRate, 2) }}
                    </td>
                    {{--<td>
                        @php
                            $status = strtolower($transaction['status']);
                            $badgeClass = match ($status) {
                                'completed' => 'bg-success-subtle text-success',
                                'pending' => 'bg-warning-subtle text-warning',
                                'failed' => 'bg-danger-subtle text-danger',
                                'purchased' => 'bg-info-subtle text-info', // ✅ ADDED: Style for "Purchased"
                                default => 'bg-secondary-subtle text-secondary',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill text-capitalize">
                            {{ $transaction['status'] }}
                        </span>
                    </td>--}}
                    <td>
                        {{--<a href="{{ route('invoices.show', $transaction['id']) }}" class="text-decoration-none fw-semibold text-primary">View</a>--}}
                         {{-- ✅ MODIFIED: Dynamic link based on transaction type --}}
                        @if($transaction['type'] === 'Invoice')
                            <a href="{{ route('invoices.show', $transaction['id']) }}" class="text-decoration-none fw-semibold text-primary">View</a>
                        @elseif($transaction['type'] === 'Purchase')
                            <a href="{{ route('purchase.preview', $transaction['id']) }}" class="text-decoration-none fw-semibold text-primary">View</a>
                        @else
                            {{-- Fallback or link for Expenses if needed --}}
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-3">No transactions found.</td>
                </tr>
            @endforelse
        </tbody>

        </table>
    </div>

<?php /*
    <div class="d-flex justify-content-end mt-4"> 
        <div id="customPagination"></div>
    </div> */?>
    
</div>


@push('scripts')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
    //     $(document).ready(function () {
    //     const table = $('#transactionTable').DataTable({
    //         pageLength: 8,
    //         lengthChange: false,
    //         ordering: true,
    //         dom: 'rtp',
    //         language: {
    //             search: "",
    //             searchPlaceholder: "Search...",
    //             paginate: {
    //                 previous: "Prev",
    //                 next: "Next"
    //             }
    //         }
    //     });

    //     function movePagination() {
    //         const paginate = $('#transactionTable_paginate');
    //         $('#customPagination').empty().append(paginate);
    //     }

    //     movePagination();

    //     table.on('draw', function () {
    //         movePagination();
    //     });

    //     $('#searchInput').on('keyup', function () {
    //         table.search(this.value).draw();
    //     });

    //     $('#statusFilter').on('change', function () {
    //         const selectedStatus = $(this).val().toLowerCase();
            
    //         $('#transactionTable tbody tr').each(function () {
    //             const statusText = $(this).find('td').eq(4).find('span').text().trim().toLowerCase(); // 5th column
    //             if (!selectedStatus || statusText === selectedStatus) {
    //                 $(this).show();
    //             } else {
    //                 $(this).hide();
    //             }
    //         });
    //     });
    // });

    $(document).ready(function () {
            // ✅ FIX: The entire fix is in the 'dom' option here.
            const table = $('#transactionTable').DataTable({
                pageLength: 8,
                lengthChange: false,
                ordering: true,
                // 't' is the table.
                // The part in '<...>' creates a wrapper div around the pagination 'p'.
                // We add the Bootstrap utility classes directly here.
                dom: "t" + "<'row'<'col-sm-12 d-flex justify-content-end mt-4'p>>",
                language: {
                    search: "",
                    searchPlaceholder: "Search...",
                    paginate: {
                        previous: "Prev",
                        next: "Next"
                    }
                }
            });

            // ✅ REMOVED: The movePagination() function and its calls are no longer needed.

            // This filtering logic is correct and remains unchanged.
            $('#searchInput').on('keyup', function () {
                table.search(this.value).draw();
            });

            $('#statusFilter').on('change', function () {
                const selectedStatus = $(this).val();
                // Use DataTables' own column filtering for better performance
                table.column(4).search(selectedStatus).draw();
            });
        });

    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        const from = $('#fromDate').val();
        const to = $('#toDate').val();
        const dateStr = data[2]; // Date is in 3rd column (index 2)
        const date = new Date(dateStr);

        // If no date filtering, show all
        if (!from && !to) return true;

        const fromDate = from ? new Date(from) : null;
        const toDate = to ? new Date(to) : null;

        if ((fromDate === null || date >= fromDate) && (toDate === null || date <= toDate)) {
            return true;
        }
        return false;
    });

    // Trigger filtering when date inputs change
    $('#fromDate, #toDate').on('change', function () {
        $('#transactionTable').DataTable().draw();
    });


        
    </script>
@endpush
@endsection
