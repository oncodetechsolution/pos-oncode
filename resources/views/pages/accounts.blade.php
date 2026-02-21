@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
@endpush

@section('content')
<?php
    // Sample accounting data
    $totalAssets = 15000.00;
    $totalLiabilities = 0.00;
    $totalRevenue = 1500.00;
    $totalExpenses = 500.00;

    // Chart data (Income vs Expenses by month)
    $chartData = [
        'Jan' => ['income' => 4000, 'expense' => 2500],
        'Feb' => ['income' => 3000, 'expense' => 1500],
        'Mar' => ['income' => 2200, 'expense' => 10000],
        'Apr' => ['income' => 2800, 'expense' => 4000],
        'May' => ['income' => 2200, 'expense' => 5000],
        'Jun' => ['income' => 2500, 'expense' => 4000]
    ];

    // Recent transactions
    $recentTransactions = [
        ['name' => 'Monthly Service Fee', 'date' => '2024-01-05', 'amount' => 1500.00, 'type' => 'positive'],
        ['name' => 'Office Supplies', 'date' => '2024-01-02', 'amount' => -500.00, 'type' => 'negative']
    ];

    // Chart of accounts
    $accounts = [
        ['name' => 'Cash', 'type' => 'Asset', 'balance' => 10000.00, 'description' => 'Primary cash account'],
        ['name' => 'Accounts Receivable', 'type' => 'Asset', 'balance' => 5000.00, 'description' => 'Outstanding customer payments'],
        ['name' => 'Revenue', 'type' => 'Revenue', 'balance' => 15000.00, 'description' => 'Main revenue account']
    ];
    ?>

<!-- Dashboard Content -->
            <div class="dashboard-content">
                <div class="page-header">
                    <h1 class="page-title">Accounting Overview</h1>
                    {{--<button class="btn btn-primary">
                        +  New Transaction
                    </button>--}}
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card assets">
                        <div class="stat-header">
                            <div class="stat-icon assets">💰</div>
                        </div>
                        <div class="stat-label">Total Assets</div>
                        <div class="stat-value">{{ $currencySymbol }} <?php echo number_format($totalAssets * $currencyRate, 2); ?></div>
                    </div>
                    <div class="stat-card liabilities">
                        <div class="stat-header">
                            <div class="stat-icon liabilities">📋</div>
                        </div>
                        <div class="stat-label">Total Liabilities</div>
                        <div class="stat-value">{{ $currencySymbol }} <?php echo number_format($totalLiabilities * $currencyRate, 2); ?></div>
                    </div>
                    <div class="stat-card revenue">
                        <div class="stat-header">
                            <div class="stat-icon revenue">📈</div>
                        </div>
                        <div class="stat-label">Total Revenue</div>
                        <div class="stat-value">{{ $currencySymbol }} <?php echo number_format($totalRevenue * $currencyRate, 2); ?></div>
                    </div>
                    <div class="stat-card expenses">
                        <div class="stat-header">
                            <div class="stat-icon expenses">📊</div>
                        </div>
                        <div class="stat-label">Total Expenses</div>
                        <div class="stat-value">{{ $currencySymbol }} <?php echo number_format($totalExpenses * $currencyRate, 2); ?></div>
                    </div>
                </div>

                <!-- Chart and Recent Transactions -->
                <div class="content-grid">
                    <div class="chart-section">
                        <h2 class="section-title">Income vs Expenses</h2>
                        <div class="chart-container">
                            <?php foreach($chartData as $month => $data): ?>
                                <div class="chart-bar-group">
                                    <div class="chart-bars">
                                        <div class="chart-bar income" style="height: <?php echo ($data['income'] / 100); ?>px;"></div>
                                        <div class="chart-bar expense" style="height: <?php echo ($data['expense'] / 100); ?>px;"></div>
                                    </div>
                                    <div class="chart-month"><?php echo $month; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="chart-legend">
                            <div class="legend-item">
                                <div class="legend-color income"></div>
                                <span>Income</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-color expense"></div>
                                <span>Expenses</span>
                            </div>
                        </div>
                    </div>

                    <div class="transactions-section">
                        <h2 class="section-title">Recent Transactions</h2>
                        <?php foreach($recentTransactions as $transaction): ?>
                            <div class="transaction-item">
                                <div class="transaction-info">
                                    <div class="transaction-name"><?php echo $transaction['name']; ?></div>
                                    <div class="transaction-date"><?php echo date('Y-m-d', strtotime($transaction['date'])); ?></div>
                                </div>
                                <div class="transaction-amount <?php echo $transaction['type']; ?>">
                                    {{ $currencySymbol }} <?php echo number_format(abs($transaction['amount']) * $currencyRate, 2); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <a href='/expenses'>
                        <button class="view-all-btn">View All</button>
                        </a>
                    </div>
                </div>

                <!-- Chart of Accounts -->
                <div class="accounts-section">
                    <div class="accounts-header">
                        <h2 class="section-title">Chart of Accounts</h2>
                        <div class="accounts-controls">
                            <div class="search-accounts">
                                <span class="search-accounts-icon">🔍</span>
                                <input type="text" placeholder="Search accounts...">
                            </div>
                            <select class="filter-select">
                                <option>All Types</option>
                                <option>Assets</option>
                                <option>Liabilities</option>
                                <option>Revenue</option>
                                <option>Expenses</option>
                            </select>
                        </div>
                    </div>
                    <table class="accounts-table">
                        <thead>
                            <tr>
                                <th>ACCOUNT NAME</th>
                                <th>TYPE</th>
                                <th>BALANCE</th>
                                <th>DESCRIPTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($accounts as $account): ?>
                                <tr>
                                    <td class="account-name"><?php echo $account['name']; ?></td>
                                    <td>
                                        <span class="account-type <?php echo strtolower($account['type']); ?>">
                                            <?php echo $account['type']; ?>
                                        </span>
                                    </td>
                                    <td class="account-balance">{{ $currencySymbol }} <?php echo number_format($account['balance']* $currencyRate, 2); ?></td>
                                    <td class="account-description"><?php echo $account['description']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

@endsection

@push('scripts')
<script>
  // Search functionality
        document.querySelector('.search-input').addEventListener('input', function(e) {
            // Implement global search functionality
            console.log('Searching for:', e.target.value);
        });

        // Account search functionality
        document.querySelector('.search-accounts input').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.accounts-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Filter functionality
        document.querySelector('.filter-select').addEventListener('change', function(e) {
            const filterValue = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.accounts-table tbody tr');
            
            rows.forEach(row => {
                if (filterValue === 'all types') {
                    row.style.display = '';
                } else {
                    const typeCell = row.querySelector('.account-type');
                    const typeText = typeCell.textContent.toLowerCase();
                    row.style.display = typeText.includes(filterValue) ? '' : 'none';
                }
            });
        });

        // View all transactions button
        document.querySelector('.view-all-btn').addEventListener('click', function() {
            window.location.href = 'transactions.php';
        });

        // New transaction button
        document.querySelector('.btn-primary').addEventListener('click', function() {
            window.location.href = 'create-invoice.php';
        });
        
        

    
</script>
@endpush
