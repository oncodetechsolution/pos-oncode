
@props(['title', 'filters' => []])

@php
    // ✅ NEW: Call our global helper function to get the profile.
    // This will work in any view, without needing controller changes.
    $shopProfile = get_current_tenant_profile();
@endphp
<style>
.print-report-header {
    text-align: center; /* Center all header content */
    margin-bottom: 15px;
}

.logo-container {
    margin-bottom: 10px;
}

.print-logo {
    max-height: 60px; /* Adjust size as needed */
    max-width: 180px;
    height: auto;
    width: auto;
    border-radius: 50%;
}

.print-report-header h1 {
    margin: 0;
    font-size: 1.2em;
}

.print-report-header p {
    margin: 2px 0;
    font-size: 0.8em;
}

 .print-report-meta {
    text-align: center;
    margin-top: 20px;
    margin-bottom: 8px;

}
.print-report-meta h2 {
    font-size: 14pt;
    font-weight: bold;
    text-transform: uppercase;
    margin-bottom:20px;
}
.print-report-meta .filter-info {
    font-size: 10pt;
    margin-bottom:5px;
    text-align:left;
    font-family: 'Consolas', 'Courier New', monospace;

}
</style>
<div class="print-header-container">
    <header class="print-report-header">
        @if($shopProfile && $shopProfile->shop_logo)
            {{-- This correctly uses the route to serve the BLOB image data --}}
            <div class="logo-container">
                <img src="{{ route('shop.logo') }}" alt="Shop Logo" class="print-logo">
            </div>
        @endif
        
        
        <div class="shop-details">
            {{-- This uses the fetched variable with a proper fallback --}}
            <h1>{{ $shopProfile->shop_name ?? config('app.name') }}</h1>
            
           <?php /* @if($shopProfile && $shopProfile->shop_address)
                <p>{{ $shopProfile->shop_address }}</p>
            @endif
        </div> */?>

    </header>

    <div class="print-report-meta">
        <h2>{{ $title }}</h2>
        @if(!empty($filters['from_date']) || !empty($filters['to_date']))
            <p class="filter-info">
                <strong>From: </strong> 
                {{ $filters['from_date'] ?? 'Start' }} <strong>  To: </strong> {{ $filters['to_date'] ?? 'End' }}
            </p>
        @endif
    </div>
</div>