@extends('layouts.auth')

@section('title', 'Something broke on our side — KejaPad')
@section('heading', 'Something broke on our side')
@section('subtitle', 'Please try again in a moment.')

@section('content')
    <p class="kp-error-code order-first mb-4" aria-hidden="true">500</p>
    <a href="{{ url('/') }}" class="btn btn-primary btn-arrow align-self-start">Go to home <x-arrow /></a>
@endsection
