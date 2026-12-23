@extends('layouts.auth')

@section('title', 'KejaPad QR Code')
@section('heading', 'Scan to open KejaPad')
@section('subtitle', 'Point your phone camera at the code, then tap the link that appears.')

@section('content')
    <div class="bg-white text-center rounded-4 p-4 mb-3" data-bs-theme="light">{!! $qrcode !!}</div>

    <p class="text-center text-break small">{{ $url }}</p>

    @if(str_contains($url, '192.168.56.1') || str_contains($url, 'localhost') || str_contains($url, '127.0.0'))
        <div class="alert alert-warning">
            <strong>Local network only.</strong>
            Your phone must be connected to the same WiFi as this computer.
        </div>
    @endif

    <div class="d-flex gap-2">
        <a href="{{ $url }}/login" class="btn btn-outline-secondary flex-fill">Log in</a>
        <a href="{{ $url }}/register" class="btn btn-primary flex-fill">Register</a>
    </div>
@endsection
