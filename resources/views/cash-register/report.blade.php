@extends('platform::dashboard')

@section('title', __('Cash Register Report'))
@section('description', __('daily report of cash register') . ' #' . $register->id)

@section('navbar')
<div class="text-center">
    <span class="badge {{ $register->status == 'open' ? 'bg-success' : 'bg-secondary' }} fs-6">
        {{ $register->status == 'open' ? 'Register Open' : 'Register Closed' }}
    </span>
</div>
@stop

@section('content')
<div class="text-center mt-5 mb-5">
    {{ var_dump($register)  }}
</div>
@stop