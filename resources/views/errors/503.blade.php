@extends('errors.layout')

@section('code', '503')
@section('icon', 'bi-cone-striped')
@section('title', __('Back in a moment'))
@section('message', __('We are doing short maintenance. Please check again in a few minutes.'))
@section('action')
    <a href="{{ url()->current() }}" class="btn btn-mdms px-4">{{ __('Try again') }}</a>
@endsection
