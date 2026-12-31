@extends('errors.layout')

@section('code', '503')
@section('title', 'Back in a moment')
@section('message', 'We are doing short maintenance. Please check again in a few minutes.')
@section('action')
    <a href="{{ url()->current() }}" class="btn btn-mdms px-4">Try again</a>
@endsection
