@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('admin/dashboard.css') }}">
@endpush

@section('content')
<div class="admin-dashboard-container">
    <h1 class="page-title">Welcome, Admin</h1>

    <!-- Dashboard Cards -->
    <div class="dashboard-cards">
        <div class="card card-top-border-blue">
            <div class="card-icon bg-blue"><i class="fas fa-users"></i></div>
            <div class="card-details">
                <h3>Total Requests</h3>
                <p>{{ $totalRequests }}</p>
            </div>
        </div>

        <div class="card card-top-border-yellow">
            <div class="card-icon bg-yellow"><i class="fas fa-user-clock"></i></div>
            <div class="card-details">
                <h3>Pending Requests</h3>
                <p>{{ $pendingRequests }}</p>
            </div>
        </div>

        <div class="card card-top-border-green">
            <div class="card-icon bg-green"><i class="fas fa-user-check"></i></div>
            <div class="card-details">
                <h3>Active Tenants</h3>
                <p>{{ $activeTenants }}</p>
            </div>
        </div>

        <div class="card card-top-border-purple">
            <div class="card-icon bg-purple"><i class="fas fa-server"></i></div>
            <div class="card-details">
                <h3>System Usage</h3>
                <p>DB: {{ $dbSize }} GB</p>
                
            </div>
        </div>
    </div>

    <!-- Chart and Side Section -->
    <div class="dashboard-upper-section">
        <!-- Line Chart -->
        <div class="dashboard-chart">
            <h3 class="section-title">Tenant Growth Overview</h3>
            <canvas id="tenantLineChart"></canvas>
        </div>

        <!-- Side Section -->
        <!-- Side Section -->
        <div class="dashboard-summary">
            <h3 class="section-title">Top Usage Tenants</h3>
            <div class="usage-circles">
                
                @foreach ($topTenants as $tenant)
                    @php
                        $percent = $dbSize > 0 ? round(($tenant['db_size_gb'] / $dbSize) * 100) : 0;
                    @endphp
                    <div class="usage-item">
                        <div class="circle" data-percent="{{ $percent }}">
                            <svg>
                                <circle cx="30" cy="30" r="28"></circle>
                                <circle cx="30" cy="30" r="28"></circle>
                            </svg>
                            <div class="percentage">{{ $tenant['db_size_gb'] }} GB</div>
                        </div>
                        <span class="tenant-label">(ID: {{ $tenant['tenant_id'] }})</span> 
                        {{--{{ $tenant['name'] }} --}}
                    </div>
                @endforeach


            </div>
        </div>

    </div>

    <!-- Tenant Request Table -->
    <div class="dashboard-table">
        <h3 class="section-title">Today's Tenant Requests</h3>
        <table>
            <thead>
                <tr>
                    <th>Tenant Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Requested At</th>
                </tr>
            </thead>
            
            <tbody>
                @forelse($recentRequests as $req)
                    <tr>
                        <td>{{ $req->name }}</td>
                        <td>{{ $req->email }}</td>
                        <td>
                            <span class="badge {{ $req->status }}">
                                {{ ucfirst($req->status) }}
                            </span>
                        </td>
                        <td>{{ $req->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">No tenant requests for today.</td>
                    </tr>
                @endforelse
            </tbody>


        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
 
    const tenantGrowth = @json($monthlyGrowth);
    const labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const growthData = Array.from({length: 12}, (_, i) => tenantGrowth[i + 1] || 0);

    const ctx = document.getElementById('tenantLineChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels.slice(-6), // show last 6 months
            datasets: [{
                label: 'New Tenants',
                data: growthData.slice(-6),
                fill: true,
                tension: 0.4,
                backgroundColor: 'rgba(0, 179, 136, 0.2)',
                borderColor: '#00B388',
                pointBackgroundColor: '#00B388'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });


</script>
@endpush
