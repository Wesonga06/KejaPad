@extends('layouts.auth')

@section('title', 'Your session expired — KejaPad')
@section('heading', 'Your session expired')
@section('subtitle', 'Go back, refresh the page and try again.')

@section('content')
    <p class="kp-error-code order-first mb-4" aria-hidden="true">419</p>
    <a href="{{ url('/') }}" class="btn btn-primary btn-arrow align-self-start">Go to home <x-arrow /></a>
@endsection
