@extends('errors.layout')

@section('code', '403')
@section('icon', 'bi-shield-lock')
@section('title', __('You can’t open this page'))
@section('message', $exception->getMessage() ?: __('Your account does not have access to this area.'))
