@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('content')
     
    
     <!-- Dashboard Content -->
            <div class="dashboard-content">
                <h1 class="page-title">Dashboard</h1>

                {{-- ✅ START: NEW QUICK ACCESS CARDS --}}
                <div class="quick-access-grid">
                    {{-- Sales Card --}}
                    <div class="access-card sales-card" onclick="window.location.href='{{ route('invoices.generate') }}'">
                        <div class="access-card-content">
                            <h3 class="access-card-title">
                                <i class="fas fa-file-invoice-dollar"></i>
                                <span>Create Sales Invoice</span>
                            </h3>
                            <p class="access-card-description">Generate a new invoice for a customer.</p>
                        </div>
                    </div>

                    {{-- Purchase Card --}}
                    <div class="access-card purchase-card" onclick="window.location.href='{{ route('purchase.generate') }}'">
                        <div class="access-card-content">
                            <h3 class="access-card-title">
                                <i class="fas fa-shopping-cart"></i>
                                <span>Create Purchase Invoice</span>
                            </h3>
                            <p class="access-card-description">Record a new purchase from a supplier.</p>
                        </div>
                    </div>
                </div>
                {{-- ✅ END: NEW QUICK ACCESS CARDS --}}

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value">{{ $currencySymbol }} {{ number_format($totalRevenue * $currencyRate, 2) }}</div>
                        <div class="stat-label">Total Revenue</div>
                        <div class="stat-change positive">
                            ↗ +14.3% from last period
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">{{ $totalProducts }}</div>
                        <div class="stat-label">Total Products</div>
                        <div class="stat-change positive">
                            ↗ +7 from last period
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">{{ $todaysOrders }}</div>
                        <div class="stat-label">Today's Purchase</div>
                        <div class="stat-change positive">
                            ↗ +5 from last period
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">{{ $lowStockItems }}</div>
                        <div class="stat-label">Low Stock Item</div>
                        <div class="stat-change negative">
                            ↘ -3 from last period
                        </div>
                    </div>
                    <?php /* <div class="stat-card billing-navigate-card" onclick="window.location.href='{{ route('invoices.generate') }}'">
                        <div class="stat-value" style="color: #007bff;">
                            <i class="bi bi-receipt-cutoff"></i> Go to Billing
                        </div>
                        <div class="stat-label">Quick Access</div>
                        <div class="stat-change neutral">
                            ➤ Start creating your next invoice
                        </div>
                    </div> */ ?>

                </div>


                <!-- Chart and Low Stock -->
                <div class="content-grid">
                    <!-- Sales Overview Chart -->
                    
                    <div class="chart-section">
                        <h2 class="chart-title">Sales Overview</h2>
                       <div class="chart-container">
                            @php
                                $maxValue = max($chartData);
                            @endphp
                            @foreach($chartData as $month => $value)
                                @php
                                    $height = $maxValue ? ($value / $maxValue) * 250 : 0;
                                @endphp
                                <div class="chart-bar" style="height: {{ $height }}px;" title="{{ $month }}: {{ $value }}"></div>
                            @endforeach
                        </div> 
                        
                        <div class="chart-labels">
                            @foreach(array_keys($chartData) as $month)
                                <span>{{ $month }}</span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Low Stock Items -->
                    
                    <div class="low-stock-section">
                        <h2 class="section-title">Low Stock Item</h2>
                        @foreach($lowStockProducts as $product)
                            <div class="stock-item">
                                <div class="stock-info">
                                    <h4>{{ $product['name'] }}</h4>
                                    <div class="stock-category">{{ $product['category'] }}</div>
                                </div>
                                <div class="stock-quantity">{{ $product['quantity'] }}</div>
                            </div>
                        @endforeach
                        <a href="/stock-tracking" class="view-all-link">View All Stock</a>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="transaction-section">
                    <h2 class="section-title">Recent Transaction</h2>
                    <table class="transaction-table">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                            @forelse($recentTransactions as $transaction)
                                <tr>
                                    <td>
                                        {{-- Create the correct link based on the transaction type --}}
                                        @if($transaction['type'] === 'Invoice')
                                            <a href="{{ route('invoices.show', $transaction['id']) }}" class="invoice-link">{{ $transaction['number'] }}</a>
                                        @elseif($transaction['type'] === 'Purchase')
                                            <a href="{{ route('purchase.preview', $transaction['id']) }}" class="invoice-link">{{ $transaction['number'] }}</a>
                                        @else
                                            {{ $transaction['number'] }}
                                        @endif
                                    </td>
                                    <td>{{ $transaction['party'] }}</td>
                                    <td>{{ $transaction['date']->format('Y-m-d') }}</td>
                                    {{-- Add a class for styling income vs expense --}}
                                    <td class="{{ $transaction['is_income'] ? 'text-success' : 'text-danger' }}">
                                        {{ $currencySymbol }} {{ number_format($transaction['amount'] * $currencyRate, 2) }}
                                    </td>
                                    <td>
                                        @php
                                            $statusClass = strtolower($transaction['status']);
                                        @endphp
                                        <span class="status-badge status-{{ $statusClass }}">
                                            {{ ucfirst($transaction['status']) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 20px;">No recent transactions found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <a href="/transaction" class="view-all-link">View All Transaction</a>
                </div>
            </div>
        </main>
    </div>
    <script>
      
        document.addEventListener('DOMContentLoaded', function() {
        
            const chartBars = document.querySelectorAll('.chart-bar');
            chartBars.forEach(bar => {
                bar.addEventListener('mouseenter', function() {
                    this.style.opacity = '0.8';
                });
                bar.addEventListener('mouseleave', function() {
                    this.style.opacity = '1';
                });
            });

            // Search functionality
            const searchInput = document.querySelector('.search-input');
            searchInput.addEventListener('focus', function() {
                this.style.borderColor = '#667eea';
            });
            searchInput.addEventListener('blur', function() {
                this.style.borderColor = '#ddd';
            });
        });

        
    </script>
    
@endsection
