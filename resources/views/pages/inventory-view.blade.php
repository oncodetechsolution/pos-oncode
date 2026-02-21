@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/inventory-view.css') }}">
@endpush

@section('content')
<div class="inventory-view-container">

    <div class="navigation">
        <div class="left-nav">
            <a href="{{ route('inventories.index') }}" class="breadcrumb">Inventory</a>
            <span class="breadcrumb-separator"><i class="fa fa-angle-right" aria-hidden="true"></i></span>
            <a href="#" class="current-item">{{ $inventory['item_code'] }}</a>
  
        </div>
        
        <a href="{{ route('inventories.index') }}" class="go-back">&laquo; Go Back</a>
    </div>

    <div class="inventory-detail">
        <div class="left">
            <div class="image-wrapper">
                <?php /*<img src="{{ asset('storage/' . $inventory->image) }}" alt="Item Image"> */?>
                {{--<img src="{{ route('inventories.image', $inventory->id) }}" alt="Image" >--}}
                @if($inventory->image)
                    <img src="{{ route('inventories.image', $inventory->id) }}" alt="{{ $inventory->name }}">
                @else
                    {{-- This is the new placeholder, it will adapt to the size of the wrapper --}}
                    <div class="image-placeholder" style="height: 100%; border-radius: 8px;">Image</div>
                @endif

            </div>
            <p class="description">{{ $inventory['description'] }}</p>
        </div>

        <div class="divider"></div>

        <div class="right">
            <p><strong>Name:</strong> {{ $inventory['name'] }}</p>
            <p><strong>Category:</strong> {{ $inventory['category'] }}</p>
            <p><strong>Supplier:</strong> {{ $inventory->supplier ? $inventory->supplier->name : 'N/A' }}</p>

            <?php /*<p><strong>Price:</strong> {{ $currencySymbol }} {{ number_format($inventory['price'] * $currencyRate, 2) }}</p> */ ?>
            <p><strong>Retail Price:</strong> {{ $currencySymbol }} {{ number_format($inventory->retail_price * $currencyRate, 2) }}</p>
            @if($inventory->retail_price_2)
                <p><strong>Retail Price 2:</strong> {{ $currencySymbol }} {{ number_format($inventory->retail_price_2 * $currencyRate, 2) }}</p>
            @endif
            @if($inventory->retail_price_3)
                <p><strong>Retail Price 3:</strong> {{ $currencySymbol }} {{ number_format($inventory->retail_price_3 * $currencyRate, 2) }}</p>
            @endif
            <p><strong>Wholesale Price:</strong> {{ $currencySymbol }} {{ number_format($inventory->wholesale_price * $currencyRate, 2) }}</p>
            @if($inventory->wholesale_price_2)
                <p><strong>Wholesale Price 2:</strong> {{ $currencySymbol }} {{ number_format($inventory->wholesale_price_2 * $currencyRate, 2) }}</p>
            @endif
            @if($inventory->wholesale_price_3)
                <p><strong>Wholesale Price 3:</strong> {{ $currencySymbol }} {{ number_format($inventory->wholesale_price_3 * $currencyRate, 2) }}</p>
            @endif
            <p><strong>Cost:</strong> {{ $inventory->cost ? $currencySymbol . ' ' . number_format($inventory->cost * $currencyRate, 2) : 'N/A' }}</p>
            @if($inventory->cost_2)
                <p><strong>Cost 2:</strong> {{ $currencySymbol }} {{ number_format($inventory->cost_2 * $currencyRate, 2) }}</p>
            @endif
            @if($inventory->cost_3)
                <p><strong>Cost 3:</strong> {{ $currencySymbol }} {{ number_format($inventory->cost_3 * $currencyRate, 2) }}</p>
            @endif
            
            <p><strong>Tax:</strong> {{ $inventory['tax'] ? $inventory['tax'].'%' : 'None' }}</p>
            <p><strong>Stock Quantity:</strong> {{ $inventory['stock_quantity'] }}</p>
            <p><strong>Item Code:</strong> {{ $inventory['item_code'] }}</p>
            <p><strong>Status:</strong> {{ $inventory['status'] }}</p>
        </div>
    </div>

</div>
@endsection
