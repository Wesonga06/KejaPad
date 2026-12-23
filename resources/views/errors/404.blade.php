@extends('layouts.auth')

@section('title', 'Page not found — KejaPad')
@section('heading', 'Page not found')
@section('subtitle', 'The link may be old, or the record may have been removed.')

@section('content')
    <p class="kp-error-code order-first mb-4" aria-hidden="true">404</p>
    <a href="{{ url('/') }}" class="btn btn-primary btn-arrow align-self-start">Go to home <x-arrow /></a>
@endsection
