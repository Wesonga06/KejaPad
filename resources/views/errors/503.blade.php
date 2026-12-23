@extends('layouts.auth')

@section('title', 'Down for maintenance — KejaPad')
@section('heading', 'Down for maintenance')
@section('subtitle', 'KejaPad will be back shortly.')

@section('content')
    <p class="kp-error-code order-first mb-4" aria-hidden="true">503</p>
    <a href="{{ url('/') }}" class="btn btn-primary btn-arrow align-self-start">Go to home <x-arrow /></a>
@endsection
