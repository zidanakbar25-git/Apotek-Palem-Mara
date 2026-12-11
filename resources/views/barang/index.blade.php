@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    <div class="sub-tabs" role="tablist" aria-label="Submenu Data Obat dan Master">
        <a
            href="{{ route('barang.index', ['tab' => 'katalog']) }}"
            role="tab"
            aria-selected="{{ $activeTab === 'katalog' ? 'true' : 'false' }}"
            class="sub-tab {{ $activeTab === 'katalog' ? 'active' : '' }}"
        >
            <x-icon name="pill" :size="15" />
            <span>Katalog Obat</span>
        </a>

        <a
            href="{{ route('barang.index', ['tab' => 'supplier']) }}"
            role="tab"
            aria-selected="{{ $activeTab === 'supplier' ? 'true' : 'false' }}"
            class="sub-tab {{ $activeTab === 'supplier' ? 'active' : '' }}"
        >
            <x-icon name="truck" :size="15" />
            <span>Supplier</span>
        </a>

        <a
            href="{{ route('barang.index', ['tab' => 'satuan']) }}"
            role="tab"
            aria-selected="{{ $activeTab === 'satuan' ? 'true' : 'false' }}"
            class="sub-tab {{ $activeTab === 'satuan' ? 'active' : '' }}"
        >
            <x-icon name="ruler" :size="15" />
            <span>Satuan Baku</span>
        </a>

        <a
            href="{{ route('barang.index', ['tab' => 'kategori']) }}"
            role="tab"
            aria-selected="{{ $activeTab === 'kategori' ? 'true' : 'false' }}"
            class="sub-tab {{ $activeTab === 'kategori' ? 'active' : '' }}"
        >
            <x-icon name="tag" :size="15" />
            <span>Kategori &amp; Margin</span>
        </a>
    </div>

    @if ($activeTab === 'supplier')
        @include('barang.partials.tab-supplier')
    @elseif ($activeTab === 'kategori')
        @include('barang.partials.tab-kategori')
    @elseif ($activeTab === 'satuan')
        @include('barang.partials.tab-satuan')
    @else
        @include('barang.partials.tab-katalog')
    @endif
@endsection
