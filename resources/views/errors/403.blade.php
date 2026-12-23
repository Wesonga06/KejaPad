@extends('layouts.auth')

@section('title', 'No access — KejaPad')
@section('heading', 'No access')
@section('subtitle', 'Your account does not have permission to open this page.')

@section('content')
    <p class="kp-error-code order-first mb-4" aria-hidden="true">403</p>
    <a href="{{ url('/') }}" class="btn btn-primary btn-arrow align-self-start">Go to home <x-arrow /></a>
@endsection
