@extends('customer.layout', ['title' => $heading])

@section('content')
    @include('customer.partials.heading', ['icon' => 'info', 'tone' => 'error', 'description' => $message])

    @if ($back)
        <a class="customer-button customer-button--secondary" href="{{ $back }}">{{ $backLabel }}</a>
    @endif
@endsection
